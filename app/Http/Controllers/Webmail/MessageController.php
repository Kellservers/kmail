<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Application\Mail\MailSearch;
use App\Exceptions\CredentialUnavailable;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class MessageController extends Controller
{
    public function unread(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            return response()->json(['data' => ['unread' => $mailbox->unreadCount($context)]]);
        } catch (CredentialUnavailable $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not retrieve the unread count.');
        }
    }

    public function index(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['section' => ['required', 'regex:/^(inbox|sent|archive|trash|spam|starred|important|clients|clients-aws|all-mail|folder:[a-f0-9-]{36}|label:[a-f0-9-]{36})$/'], 'page' => ['nullable', 'integer', 'min:1', 'max:10000'], 'q' => ['nullable', 'string', 'max:500'], 'cursor' => ['nullable', 'uuid']]);
        app(MailSearch::class)->parse($data['q'] ?? '');
        try {
            return response()->json(['data' => (! empty($data['cursor']) ? $mailbox->listing($context, $data['section'], (int) ($data['page'] ?? 1), $data['q'] ?? '', $data['cursor']) : (($data['q'] ?? '') !== '' ? $mailbox->listing($context, $data['section'], (int) ($data['page'] ?? 1), $data['q']) : $mailbox->listing($context, $data['section'], (int) ($data['page'] ?? 1))))]);
        } catch (CredentialUnavailable $exception) {
            throw $exception;
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not load messages from the mail server.');
        }
    }

    public function markRead(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            return response()->json(['data' => $mailbox->markRead($context, $message)]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not mark this message as read.');
        }
    }

    public function important(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['important' => ['required', 'boolean']]);
        try {
            return response()->json(['data' => $mailbox->setImportant($context, $message, $data['important'])]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'The server could not update the Important flag.');
        }
    }

    public function markUnread(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            return response()->json(['data' => $mailbox->markRead($context, $message, false)]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'The server could not mark this message as unread.');
        }
    }

    public function star(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['starred' => ['required', 'boolean']]);
        try {
            return response()->json(['data' => $mailbox->setStarred($context, $message, (bool) $data['starred'])]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not update the message star.');
        }
    }

    public function move(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['destination' => ['required', 'regex:/^(archive|spam|trash|inbox|folder:[a-f0-9-]{36})$/']]);
        try {
            return response()->json(['data' => $mailbox->move($context, $message, $data['destination'])]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Move could not be confirmed. Refresh the folder before trying again.');
        }
    }

    public function destroy(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $request->validate(['confirmed' => ['required', 'accepted']]);
        try {
            return response()->json(['data' => $mailbox->permanentlyDelete($context, $message)]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Deletion could not be confirmed. Refresh Trash before trying again.');
        }
    }

    public function draftFromMessage(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['mode' => ['required', 'in:forward,remote-draft']]);
        try {
            return response()->json(['data' => $mailbox->draftFromMessage($context, $message, $data['mode'])]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not prepare the draft and original attachments.');
        }
    }

    public function conversation(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            return response()->json(['data' => $mailbox->conversation($context, $message)]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not load this conversation.');
        }
    }

    public function download(Request $request, string $account, string $message, string $part, ResolveAccount $resolve, LiveMailbox $mailbox): StreamedResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            $file = $mailbox->attachment($context, $message, $part);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not download this message part.');
        }

        return response()->streamDownload(function () use ($file): void {
            echo $file['content'];
        }, $file['name'], ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private']);
    }

    public function print(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): Response
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            $data = $mailbox->read($context, $message);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not prepare this message for printing.');
        }

        return response()->view('mail.pages.print', ['message' => $data])->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, string $account, string $message, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        try {
            return response()->json(['data' => ($request->boolean('images') ? $mailbox->read($context, $message, true) : $mailbox->read($context, $message))]);
        } catch (CredentialUnavailable $exception) {
            throw $exception;
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not read this message from the mail server.');
        }
    }
}
