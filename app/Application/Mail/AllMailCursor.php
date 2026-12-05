<?php

namespace App\Application\Mail;

use App\Application\Identity\ServerIdentity;
use App\Domain\Identity\AccountContext;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\Client;

class AllMailCursor
{
    public function page(Client $client, AccountContext $account, array $criteria, int $page, int $pageSize, ?string $cursor, Closure $metadata): array
    {
        if (! $cursor) {
            abort_unless($page === 1, 409, 'Refresh All Mail from its first page.');
            $snapshot = app(FolderSearch::class)->snapshot($client, $account, 'all-mail', $criteria, $metadata);
            $seen = [];
            $messages = [];
            foreach ($snapshot['messages'] as $message) {
                $key = $message['message_id'] !== '' ? 'message:'.$message['message_id'] : 'reference:'.$message['id'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $messages[] = $message;
            }
            $cursor = (string) Str::uuid();
            Cache::put('kmail.all-mail.'.$cursor, ['user' => $account->userId, 'account' => $account->accountId, 'policy' => ServerIdentity::policyFingerprint(), 'criteria' => $criteria, 'size' => $pageSize, 'messages' => $messages, 'notice' => str_replace('Copies in separate folders are separate messages.', 'Deduplicated by Message-ID.', $snapshot['notice'])], 1200);
        }
        $state = Cache::get('kmail.all-mail.'.$cursor);
        abort_unless(is_array($state) && isset($state['messages']) && $state['user'] === $account->userId && $state['account'] === $account->accountId && $state['policy'] === ServerIdentity::policyFingerprint() && $state['criteria'] === $criteria && $state['size'] === $pageSize, 409, 'This All Mail view expired. Refresh it.');
        $total = count($state['messages']);

        return ['messages' => array_slice($state['messages'], ($page - 1) * $pageSize, $pageSize), 'page' => $page, 'page_size' => $pageSize, 'total' => $total, 'total_is_exact' => true, 'has_more' => $total > $page * $pageSize, 'cursor' => $cursor, 'notice' => $state['notice']];
    }
}
