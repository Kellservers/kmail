<?php

namespace App\Console\Commands;

use App\Models\PrivateAttachment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('kmail:clean-attachments')]
#[Description('Remove expired orphan, sent and discarded draft attachments; preserve editable drafts')]
class CleanPrivateAttachments extends Command
{
    public function handle(): int
    {
        $files = PrivateAttachment::query()->where('expires_at', '<=', now())->whereNull('outbound_message_id')->where(fn ($query) => $query->whereNull('draft_id')->orWhereHas('draft', fn ($drafts) => $drafts->whereIn('status', ['sent', 'discarded'])))->limit(500)->get();
        foreach ($files as $file) {
            if (Storage::disk($file->disk)->delete($file->storage_key)) {
                $file->delete();
            }
        }

        return self::SUCCESS;
    }
}
