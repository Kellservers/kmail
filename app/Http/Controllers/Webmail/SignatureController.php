<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\SafeEmailHtml;
use App\Http\Controllers\Controller;
use App\Models\MailAccount;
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

        return response()->json(['data' => ['text' => $signature?->body_text ?? '', 'html' => $signature?->body_html ?? '']]);
    }

    public function update(Request $request, string $account, ResolveAccount $resolve, SafeEmailHtml $sanitizer): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['text' => ['nullable', 'string', 'max:10000'], 'html' => ['nullable', 'string', 'max:50000']]);
        $html = $sanitizer->sanitize($data['html'] ?? '');
        $text = array_key_exists('html', $data) ? html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>', '<br />'], "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8') : ($data['text'] ?? '');
        if (trim($text) === '') {
            $html = '';
            $text = '';
        }
        DB::transaction(function () use ($account, $text, $html): void {
            MailAccount::query()->whereKey($account)->lockForUpdate()->firstOrFail();
            $signature = Signature::query()->where('account_id', $account)->whereNull('identity_id')->where('is_default', true)->first() ?? new Signature;
            $signature->account_id = $account;
            $signature->fill(['title' => 'Default signature', 'body_text' => $text, 'body_html' => $html, 'is_default' => true])->save();
        });

        return response()->json(['data' => ['text' => $text, 'html' => $html]]);
    }
}
