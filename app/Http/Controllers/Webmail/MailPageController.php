<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Draft;
use App\Models\Label;
use App\Models\MailAccount;
use App\Models\MailFolder;
use App\Models\MutationOperation;
use App\Models\OutboundMessage;
use App\Models\Signature;
use App\Models\SnoozedMessage;
use App\Models\UserPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MailPageController extends Controller
{
    public function __invoke(Request $request, ResolveAccount $resolve): Response|JsonResponse
    {
        $key = $request->route('page');
        $definition = config('mailpages.'.$key);
        if ($key === 'label') {
            $context = $resolve->handle($request->user('web'), $request->session()->get('webmail.account_id', ''));
            $label = Label::query()->where('account_id', $context->accountId)->whereKey($request->route('label'))->firstOrFail();
            $key = 'label:'.$label->id;
            $definition = ['title' => $label->title];
        }
        if ($key === 'folder') {
            $context = $resolve->handle($request->user('web'), $request->session()->get('webmail.account_id', ''));
            $folder = MailFolder::query()->where('account_id', $context->accountId)->whereKey($request->route('folder'))->firstOrFail();
            $key = 'folder:'.$folder->id;
            $definition = ['title' => $folder->remote_path];
        }
        abort_unless(is_array($definition), 404);
        $records = [];
        if ($key === 'drafts' && $request->session()->has('webmail.account_id')) {
            $account = $resolve->handle($request->user('web'), $request->session()->get('webmail.account_id'));
            $records = Draft::query()->where('account_id', $account->accountId)->where('status', 'editing')->latest('updated_at')->limit(50)->get()
                ->map(fn (Draft $draft): array => ['id' => $draft->id, 'subject' => $draft->content['subject'] ?? '(No subject)', 'updated' => $draft->updated_at->diffForHumans()])->all();
        }
        if ($key === 'contacts') {
            $records = Contact::query()->where('user_id', $request->user('web')->id)->with('addresses')->orderBy('display_name')->limit(100)->get()
                ->map(fn (Contact $contact): array => ['name' => $contact->display_name, 'email' => $contact->addresses->first()?->address ?? ''])->all();
        }
        if (in_array($key, ['outbox', 'scheduled', 'snoozed'], true) && $request->session()->has('webmail.account_id')) {
            $account = $resolve->handle($request->user('web'), $request->session()->get('webmail.account_id'));
            $records = $key === 'snoozed' ? [] : OutboundMessage::query()->where('account_id', $account->accountId)
                ->whereIn('state', $key === 'scheduled' ? ['scheduled'] : ['queued', 'submitting', 'failed', 'retryable', 'uncertain', 'sent_copy_pending'])
                ->latest()->limit(50)->get()->map(fn (OutboundMessage $message): array => ['id' => $message->id, 'subject' => $message->snapshot['subject'] ?? '(No subject)', 'sender' => ucfirst(str_replace('_', ' ', $message->state->value)), 'date' => $message->updated_at->diffForHumans(), 'date_iso' => $message->updated_at->toIso8601String(), 'delivery' => true, 'outbound' => true, 'state' => $message->state->value])->all();
        }
        if (in_array($key, ['scheduled', 'outbox'], true)) {
            $pending = MutationOperation::query()->where('account_id', $request->session()->get('webmail.account_id'))->where('kind', 'scheduled_send')->whereIn('state', $key === 'scheduled' ? ['pending', 'submitting'] : ['pending', 'submitting', 'failed', 'uncertain'])->latest()->limit(50)->get();
            $drafts = Draft::query()->where('account_id', $request->session()->get('webmail.account_id'))->whereIn('id', $pending->map(fn ($operation) => $operation->reconciliation['draft_id']))->get()->keyBy('id');
            foreach ($pending as $operation) {
                $records[] = ['id' => $operation->id, 'subject' => $drafts->get($operation->reconciliation['draft_id'])?->content['subject'] ?? '(No subject)', 'sender' => ucfirst($operation->state), 'date' => $operation->reconciliation['wake_at'], 'date_iso' => $operation->created_at->toIso8601String(), 'state' => $operation->state, 'queued' => true, 'delivery' => true];
            }
        }
        if ($key === 'snoozed') {
            $records = SnoozedMessage::query()->where('account_id', $request->session()->get('webmail.account_id'))->whereIn('state', ['sleeping', 'waking', 'uncertain', 'access_required'])->latest()->limit(50)->get()->map(fn ($snooze): array => ['id' => $snooze->message_reference_id, 'snooze_id' => $snooze->id, 'subject' => $snooze->recovery['subject'] ?? 'Snoozed message', 'sender' => ucfirst(str_replace('_', ' ', $snooze->state)), 'date' => $snooze->wake_at->toIso8601String(), 'snooze_state' => $snooze->state])->all();
        }
        if (in_array($key, ['outbox', 'scheduled'], true)) {
            usort($records, static fn (array $first, array $second): int => (strtotime($second['date_iso'] ?? '') ?: 0) <=> (strtotime($first['date_iso'] ?? '') ?: 0));
        }
        $page = ['key' => $key, 'title' => $definition['title'], 'url' => str_starts_with($key, 'label:') ? route('mail.label', ['label' => substr($key, 6)]) : (str_starts_with($key, 'folder:') ? route('mail.folder', ['folder' => substr($key, 7)]) : route('mail.'.$key)),
            'drafts' => $records, 'html' => ! in_array($key, ['contacts', 'settings'], true) ? '' : view('mail.pages.section', ['page' => $definition, 'key' => $key, 'records' => $records])->render()];
        $signature = Signature::query()->where('account_id', $request->session()->get('webmail.account_id'))->whereNull('identity_id')->where('is_default', true)->whereHas('account', fn ($query) => $query->where('user_id', $request->user('web')->id))->first();
        $preference = UserPreference::query()->where('user_id', $request->user('web')->id)->first();
        $page['preferences'] = $preference?->preferences['mailboxes'][$request->session()->get('webmail.account_id')] ?? ['timezone' => 'UTC', 'page_size' => 25, 'keyboard' => false, 'html' => false];
        $page['preferences'] = array_replace(['timezone' => 'UTC', 'page_size' => 25, 'keyboard' => false, 'html' => false], array_intersect_key($page['preferences'], array_flip(['timezone', 'page_size', 'keyboard', 'html'])));
        $page['search'] = $request->validate(['q' => ['nullable', 'string', 'max:500']])['q'] ?? '';
        $page['sent_from_name'] = MailAccount::query()->where('user_id', $request->user('web')->id)->find($request->session()->get('webmail.account_id'))?->display_name ?? '';
        $page['signature'] = $signature?->body_text ?? '';
        $page['signature_html'] = $signature?->body_html ?? '';
        if ($request->expectsJson()) {
            return response()->json(['page' => $page])->header('Cache-Control', 'no-store, private');
        }

        return response()->view('mail.inbox', ['pageData' => $page])->header('Cache-Control', 'no-store, private');
    }
}
