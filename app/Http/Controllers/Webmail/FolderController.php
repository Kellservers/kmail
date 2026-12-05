<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Exceptions\CredentialUnavailable;
use App\Http\Controllers\Controller;
use App\Models\MailAccount;
use App\Models\MailFolder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class FolderController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            return response()->json(['data' => $mailbox->folders($context)]);
        } catch (CredentialUnavailable|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not load server folders. Try refreshing folders.');
        }
    }

    public function manage(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['action' => ['required', 'in:create,rename,delete,subscribe,unsubscribe'], 'folder' => ['nullable', 'required_unless:action,create', 'uuid'], 'parent' => ['nullable', 'uuid'], 'name' => ['nullable', 'required_if:action,create,rename', 'string', 'max:128'], 'confirmed' => ['exclude_unless:action,delete', 'required', 'accepted']]);
        try {
            return response()->json(['data' => $mailbox->manageFolder($context, $data['action'], $data['folder'] ?? null, $data['name'] ?? null, $data['parent'] ?? null)]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Folder action could not be confirmed. Refresh folders before trying again.');
        }
    }

    public function update(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['mapping' => ['required', 'array:sent,archive,spam,trash,all-mail,drafts'], 'mapping.*' => ['nullable', 'uuid']]);
        $ids = array_values(array_filter($data['mapping']));
        abort_unless(count($ids) === count(array_unique($ids)), 422, 'Choose a different folder for each role.');
        abort_unless(MailFolder::query()->where('account_id', $account)->whereIn('id', $ids)->count() === count($ids), 422, 'Choose folders belonging to this mailbox.');
        $live = $this->index($request, $account, $resolve, $mailbox)->getData(true)['data'];
        abort_unless(count(array_intersect($ids, array_column($live, 'id'))) === count($ids), 409, 'A selected folder no longer exists. Refresh folders.');
        foreach ($live as $folder) {
            abort_if(in_array($folder['id'], $ids, true) && strtolower($folder['path']) === 'inbox', 422, 'Inbox cannot be assigned another folder role.');
        }
        DB::transaction(function () use ($account, $data): void {
            MailAccount::query()->whereKey($account)->lockForUpdate()->firstOrFail();
            MailFolder::query()->where('account_id', $account)->whereIn('role', ['sent', 'archive', 'spam', 'trash', 'all-mail', 'drafts'])->update(['role' => null]);
            foreach ($data['mapping'] as $role => $id) {
                if ($id !== null && $id !== '') {
                    MailFolder::query()->where('account_id', $account)->whereKey($id)->update(['role' => $role]);
                }
            }
        });

        return response()->json(['data' => ['saved' => true]]);
    }
}
