<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\SaveDraftRequest;
use App\Models\Draft;
use App\Models\MailAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DraftController extends Controller
{
    public function show(Request $request, string $account, string $draft, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $record = Draft::query()->where('account_id', $account)->whereKey($draft)->firstOrFail();
        abort_unless($record->status === 'editing', 409);

        return response()->json(['data' => ['id' => $record->id, 'revision' => $record->revision, 'content' => $record->content,
            'attachments' => $record->attachments()->get(['id', 'filename', 'size'])->toArray()]]);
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
