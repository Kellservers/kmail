<?php

namespace Tests\Feature\Application\Sync;

use App\Application\Accounts\ResolveAccount;
use App\Application\Sync\InvalidateFolderCache;
use App\Models\CachedMessage;
use App\Models\Draft;
use App\Models\Label;
use App\Models\MailFolder;
use App\Models\MessageReference;
use App\Models\SnoozedMessage;
use App\Models\SyncState;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvalidateFolderCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_uidvalidity_change_preserves_labels_and_drafts_while_invalidating_cached_metadata(): void
    {
        $reference = MessageReference::factory()->create();
        $cached = CachedMessage::factory()->for($reference, 'reference')->create();
        $label = Label::factory()->for($reference->account, 'account')->create();
        $reference->labels()->attach($label, ['account_id' => $reference->account_id]);
        $draft = Draft::factory()->for($reference->account, 'account')->for($reference, 'remoteReference')->create();
        $snooze = SnoozedMessage::factory()->for($reference, 'reference')->create();
        $sync = SyncState::factory()->for($reference->folder, 'folder')->create();
        $context = $this->app->make(ResolveAccount::class)->handle($reference->account->user, $reference->account->id);

        $this->app->make(InvalidateFolderCache::class)->handle($context, $reference->folder_id, 2);

        $this->assertModelMissing($cached);
        $this->assertModelMissing($sync);
        $this->assertDatabaseHas('message_references', ['id' => $reference->id, 'resolution_state' => 'stale']);
        $this->assertDatabaseHas('message_labels', ['message_reference_id' => $reference->id, 'label_id' => $label->id]);
        $this->assertModelExists($draft);
        $this->assertModelExists($snooze);
        $this->assertDatabaseHas('mail_folders', ['id' => $reference->folder_id, 'uidvalidity' => 2]);
    }

    public function test_unchanged_uidvalidity_preserves_cached_metadata(): void
    {
        $cached = CachedMessage::factory()->create();
        $reference = $cached->reference;
        $context = $this->app->make(ResolveAccount::class)->handle($reference->account->user, $reference->account->id);

        $this->app->make(InvalidateFolderCache::class)->handle($context, $reference->folder_id, 1);

        $this->assertModelExists($cached);
    }

    public function test_cannot_invalidate_another_accounts_folder(): void
    {
        $first = MailFolder::factory()->create();
        $second = MailFolder::factory()->create();
        $context = $this->app->make(ResolveAccount::class)->handle($first->account->user, $first->account->id);

        $this->expectException(ModelNotFoundException::class);
        $this->app->make(InvalidateFolderCache::class)->handle($context, $second->id, 2);
    }
}
