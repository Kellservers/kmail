<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\AttachmentScanner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\UploadDraftAttachmentRequest;
use App\Models\Draft;
use App\Models\PrivateAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DraftAttachmentController extends Controller
{
    public function store(UploadDraftAttachmentRequest $request, string $account, string $draft, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $disk = config('webmail.storage_disk');
        $path = null;
        try {
            return DB::transaction(function () use ($request, $account, $draft, $disk, &$path): JsonResponse {
                $record = Draft::query()->where('account_id', $account)->whereKey($draft)->lockForUpdate()->firstOrFail();
                abort_unless($record->status === 'editing', 409);
                $file = $request->file('file');
                if ($record->attachments()->count() >= 20 || $record->attachments()->sum('size') + $file->getSize() > config('webmail.max_attachment_bytes')) {
                    throw ValidationException::withMessages(['file' => 'The draft exceeds the attachment count or total size limit.']);
                }
                $path = $file->store('drafts/'.$account.'/'.$record->id, ['disk' => $disk, 'visibility' => 'private']);
                abort_unless(is_string($path), 503);
                $scan = app(AttachmentScanner::class)->scan($disk, $path);
                if ($scan === 'infected' || (config('security.attachments.require_scan') && $scan !== 'clean')) {
                    throw ValidationException::withMessages(['file' => $scan === 'infected' ? 'This attachment failed the security scan.' : 'Attachment scanning is unavailable. Try again later.']);
                }
                $attachment = $record->attachments()->make(['disk' => $disk, 'storage_key' => $path,
                    'filename' => mb_substr(str_replace(["\r", "\n", "\0", '/', '\\'], '', $file->getClientOriginalName()), 0, 255),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream', 'size' => $file->getSize(),
                    'checksum' => hash_file('sha256', $file->getRealPath()), 'scan_status' => $scan, 'expires_at' => now()->addDays(7)]);
                $attachment->account_id = $account;
                $attachment->save();

                return response()->json(['data' => ['id' => $attachment->id, 'filename' => $attachment->filename, 'size' => $attachment->size, 'mime_type' => $attachment->mime_type, 'scan_status' => $scan]], 201);
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk($disk)->delete($path);
            }
            throw $exception;
        }
    }

    public function preview(Request $request, string $account, string $draft, string $attachment, ResolveAccount $resolve): StreamedResponse
    {
        $resolve->handle($request->user('web'), $account);
        Draft::query()->where('account_id', $account)->whereKey($draft)->firstOrFail();
        $file = PrivateAttachment::query()->where('account_id', $account)->where('draft_id', $draft)->whereKey($attachment)->firstOrFail();
        abort_unless(in_array($file->mime_type, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true) && $file->size <= config('webmail.max_attachment_bytes') && $file->scan_status !== 'infected', 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return response()->stream(function () use ($file): void {
            $stream = Storage::disk($file->disk)->readStream($file->storage_key);
            fpassthru($stream);
            fclose($stream);
        }, 200, ['Content-Type' => $file->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store, private', 'Content-Security-Policy' => "default-src 'none'"]);
    }

    public function destroy(Request $request, string $account, string $draft, string $attachment, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $record = Draft::query()->where('account_id', $account)->whereKey($draft)->firstOrFail();
        abort_unless($record->status === 'editing', 409);
        $file = PrivateAttachment::query()->where('account_id', $account)->where('draft_id', $draft)->whereKey($attachment)->firstOrFail();
        abort_unless(Storage::disk($file->disk)->delete($file->storage_key), 503);
        $file->delete();

        return response()->json(['message' => 'Attachment removed.']);
    }
}
