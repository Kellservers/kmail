<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\SafeEmailHtml;
use App\Http\Controllers\Controller;
use App\Models\MailAccount;
use App\Models\MailIdentity;
use App\Models\Signature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SignatureController extends Controller
{
    public function show(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);

        $signature = Signature::query()->where('account_id', $account)->whereNull('identity_id')->where('is_default', true)->first();

        return response()->json(['data' => ['text' => $signature?->body_text ?? '', 'html' => $signature?->body_html ?? '', 'sent_from_name' => MailAccount::query()->findOrFail($account)->display_name ?? '']]);
    }

    public function update(Request $request, string $account, ResolveAccount $resolve, SafeEmailHtml $sanitizer): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['text' => ['nullable', 'string', 'max:10000'], 'html' => ['nullable', 'string', 'max:50000'], 'identity_id' => ['nullable', 'uuid'], 'sent_from_name' => ['sometimes', 'nullable', 'string', 'max:255', 'not_regex:/[\r\n]/']]);
        $identityId = $data['identity_id'] ?? null;
        if ($identityId) {
            abort_unless(MailIdentity::query()->where('account_id', $account)->whereKey($identityId)->whereNotNull('verified_at')->exists(), 404);
        }
        $html = $sanitizer->sanitize($data['html'] ?? '');
        $text = array_key_exists('html', $data) ? html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>', '<br />'], "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8') : ($data['text'] ?? '');
        if (trim($text) === '') {
            $html = '';
            $text = '';
        }
        DB::transaction(function () use ($account, $text, $html, $identityId, $data): void {
            $mailbox = MailAccount::query()->whereKey($account)->lockForUpdate()->firstOrFail();
            if (! $identityId && array_key_exists('sent_from_name', $data)) {
                $mailbox->update(['display_name' => trim($data['sent_from_name'] ?? '') ?: null]);
            }
            $signature = Signature::query()->where('account_id', $account)->where('identity_id', $identityId)->where('is_default', true)->first() ?? new Signature;
            $signature->account_id = $account;
            $signature->identity_id = $identityId;
            $signature->fill(['title' => 'Default signature', 'body_text' => $text, 'body_html' => $html, 'is_default' => true])->save();
        });

        return response()->json(['data' => ['text' => $text, 'html' => $html, 'identity_id' => $identityId, 'sent_from_name' => MailAccount::query()->findOrFail($account)->display_name ?? '']]);
    }
}
