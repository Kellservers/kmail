<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Models\Label;
use App\Models\MessageReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LabelController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);

        return response()->json(['data' => Label::query()->where('account_id', $account)->orderBy('title')->get(['id', 'title', 'color'])]);
    }

    public function store(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        return $this->save($request, $account, null, $resolve);
    }

    public function update(Request $request, string $account, string $label, ResolveAccount $resolve): JsonResponse
    {
        return $this->save($request, $account, $label, $resolve);
    }

    private function save(Request $request, string $account, ?string $id, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $label = $id ? Label::query()->where('account_id', $account)->whereKey($id)->firstOrFail() : new Label;
        $data = $request->validate(['title' => ['required', 'string', 'max:128', Rule::unique('labels', 'title')->where('account_id', $account)->ignore($label->id)], 'color' => ['required', 'regex:/^#[a-fA-F0-9]{6}$/']]);
        $label->account_id = $account;
        $label->fill($data)->save();

        return response()->json(['data' => $label->only('id', 'title', 'color')]);
    }

    public function destroy(Request $request, string $account, string $label, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $request->validate(['confirmed' => ['required', 'accepted']]);
        Label::query()->where('account_id', $account)->whereKey($label)->firstOrFail()->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function apply(Request $request, string $account, string $label, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $ownedLabel = Label::query()->where('account_id', $account)->whereKey($label)->firstOrFail();
        $data = $request->validate(['messages' => ['required', 'array', 'min:1', 'max:100'], 'messages.*' => ['required', 'uuid', 'distinct'], 'apply' => ['required', 'boolean']]);
        DB::transaction(function () use ($account, $ownedLabel, $data): void {
            $references = MessageReference::query()->where('account_id', $account)->whereIn('id', $data['messages'])->where('resolution_state', 'resolved')->lockForUpdate()->get();
            abort_unless($references->count() === count($data['messages']), 422, 'Refresh and select messages belonging to this mailbox.');
            foreach ($references as $reference) {
                if ($data['apply']) {
                    $reference->labels()->syncWithoutDetaching([$ownedLabel->id => ['account_id' => $account, 'sync_status' => 'local']]);
                } else {
                    $reference->labels()->detach($ownedLabel->id);
                }
            }
        });

        return response()->json(['data' => ['updated' => count($data['messages'])]]);
    }
}
