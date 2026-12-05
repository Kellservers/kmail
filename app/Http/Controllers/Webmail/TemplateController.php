<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\SafeEmailHtml;
use App\Http\Controllers\Controller;
use App\Models\MailTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);

        return response()->json(['data' => MailTemplate::query()->where('user_id', $context->userId)->where('account_id', $account)->orderBy('title')->limit(100)->get(['id', 'title'])]);
    }

    public function show(Request $request, string $account, string $template, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $record = MailTemplate::query()->where('user_id', $context->userId)->where('account_id', $account)->whereKey($template)->firstOrFail();

        return response()->json(['data' => ['id' => $record->id, 'title' => $record->title, 'html' => $record->body_html ?? '', 'text' => $record->body_text ?? '']]);
    }

    public function store(Request $request, string $account, ResolveAccount $resolve, SafeEmailHtml $sanitizer): JsonResponse
    {
        return $this->save($request, $account, null, $resolve, $sanitizer);
    }

    public function update(Request $request, string $account, string $template, ResolveAccount $resolve, SafeEmailHtml $sanitizer): JsonResponse
    {
        return $this->save($request, $account, $template, $resolve, $sanitizer);
    }

    private function save(Request $request, string $account, ?string $id, ResolveAccount $resolve, SafeEmailHtml $sanitizer): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $record = $id ? MailTemplate::query()->where('user_id', $context->userId)->where('account_id', $account)->whereKey($id)->firstOrFail() : new MailTemplate;
        $data = $request->validate(['title' => ['required', 'string', 'max:128'], 'html' => ['nullable', 'string', 'max:50000'], 'text' => ['nullable', 'string', 'max:10000']]);
        $html = $sanitizer->sanitize($data['html'] ?? '');
        $text = html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>', '<br />'], "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $record->user_id = $context->userId;
        $record->account_id = $account;
        $record->fill(['title' => $data['title'], 'body_html' => $html, 'body_text' => $text])->save();

        return response()->json(['data' => ['id' => $record->id, 'title' => $record->title, 'html' => $html, 'text' => $text]]);
    }

    public function destroy(Request $request, string $account, string $template, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $request->validate(['confirmed' => ['required', 'accepted']]);
        MailTemplate::query()->where('user_id', $context->userId)->where('account_id', $account)->whereKey($template)->firstOrFail()->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }
}
