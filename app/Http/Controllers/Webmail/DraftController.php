<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\SaveDraftRequest;
use App\Models\Draft;
use App\Models\MailAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DraftController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:500'], 'page' => ['nullable', 'integer', 'min:1', 'max:400']]);
        $needle = mb_strtolower($data['q'] ?? '');
        $page = (int) ($data['page'] ?? 1);
        $messages = [];
        $total = 0;
        $scanned = 0;
        foreach (Draft::query()->where('account_id', $account)->where('status', 'editing')->orderByDesc('updated_at')->orderByDesc('id')->lazy(25) as $draft) {
            if (++$scanned > 10000) {
                break;
            }
            $content = $draft->content;
            if ($needle !== '' && ! str_contains(mb_strtolower(($content['subject'] ?? '').' '.($content['to'] ?? '')), $needle)) {
                continue;
            }
            if ($total >= ($page - 1) * 25 && $total < $page * 25) {
                $messages[] = ['id' => $draft->id, 'revision' => $draft->revision, 'subject' => $content['subject'] ?? '(No subject)', 'sender' => 'Draft', 'address' => $content['to'] ?? '', 'date' => $draft->updated_at->diffForHumans()];
            }
            $total++;
        }

        return response()->json(['data' => ['messages' => $messages, 'page' => $page, 'page_size' => 25, 'total' => $total, 'has_more' => $total > $page * 25, 'notice' => $scanned > 10000 ? 'Showing the first 10,000 drafts. Search covers subject and recipients.' : 'Draft search covers subject and recipients.']]);
    }

    public function destroy(Request $request, string $account, string $draft, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['revision' => ['required', 'integer', 'min:1'], 'confirmed' => ['required', 'accepted']]);
        $lock = Cache::lock('kmail.remote-draft.'.$account.'.'.$draft, 180);
        abort_unless($lock->get(), 409, 'This draft is syncing. Wait before discarding it.');
        try {
            $attachments = DB::transaction(function () use ($account, $draft, $data) {
                $record = Draft::query()->where('account_id', $account)->whereKey($draft)->lockForUpdate()->firstOrFail();
                if ($record->status === 'discarded') {
                    return collect();
                }
                abort_unless($record->status === 'editing' && $record->revision === $data['revision'], 409);
                $attachments = $record->attachments()->get();
                $record->attachments()->delete();
                $record->update(['status' => 'discarded', 'content' => [], 'revision' => $record->revision + 1]);

                return $attachments;
            });
            foreach ($attachments as $attachment) {
                Storage::disk($attachment->disk)->delete($attachment->storage_key);
            }

        } finally {
            $lock->release();
        }

        return response()->json(['data' => ['discarded' => true]]);
    }

    public function show(Request $request, string $account, string $draft, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $record = Draft::query()->where('account_id', $account)->whereKey($draft)->firstOrFail();
        abort_unless($record->status === 'editing', 409);

        return response()->json(['data' => ['id' => $record->id, 'revision' => $record->revision, 'content' => $record->content,
            'attachments' => $record->attachments()->get(['id', 'filename', 'size', 'mime_type', 'scan_status'])->toArray()]]);
    }

    public function store(SaveDraftRequest $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $draft = MailAccount::query()->findOrFail($account)->drafts()->create([
            'revision' => 1, 'content' => $request->safe()->except('revision'), 'status' => 'editing',
        ]);

        return response()->json(['data' => ['id' => $draft->id, 'revision' => $draft->revision]], 201);
    }

    public function update(SaveDraftRequest $request, string $account, string $draft, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);

        return DB::transaction(function () use ($request, $account, $draft): JsonResponse {
            $record = Draft::query()->where('account_id', $account)->whereKey($draft)->lockForUpdate()->firstOrFail();
            abort_unless($record->status === 'editing' && $record->revision === $request->integer('revision'), 409);
            $record->update(['revision' => $record->revision + 1, 'content' => $request->safe()->except('revision')]);

            return response()->json(['data' => ['id' => $record->id, 'revision' => $record->revision]]);
        });
    }
}
