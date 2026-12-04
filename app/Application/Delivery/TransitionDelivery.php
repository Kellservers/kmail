<?php

namespace App\Application\Delivery;

use App\Domain\Delivery\DeliveryState;
use App\Domain\Identity\AccountContext;
use App\Domain\Identity\AccountStatus;
use App\Models\OutboundMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class TransitionDelivery
{
    public function handle(AccountContext $account, string $outboundId, int $expectedRevision, DeliveryState $next): OutboundMessage
    {
        return DB::transaction(function () use ($account, $outboundId, $expectedRevision, $next): OutboundMessage {
            $outbound = OutboundMessage::query()->where('account_id', $account->accountId)->whereHas('account', fn (Builder $query): Builder => $query->where('user_id', $account->userId)->where('status', AccountStatus::Connected->value))->whereKey($outboundId)->lockForUpdate()->firstOrFail();
            if ($outbound->revision !== $expectedRevision) {
                throw new ConflictHttpException('The delivery record changed. Refresh before trying again.');
            }
            $state = $outbound->state->transitionTo($next);
            $changes = ['state' => $state->value, 'revision' => $expectedRevision + 1];
            if ($next === DeliveryState::Accepted) {
                $changes['accepted_at'] = now();
            }
            $updated = OutboundMessage::query()->whereKey($outboundId)->where('revision', $expectedRevision)->update($changes);
            if ($updated !== 1) {
                throw new ConflictHttpException('The delivery record changed. Refresh before trying again.');
            }

            return $outbound->refresh();
        });
    }
}
