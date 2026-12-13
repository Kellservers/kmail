<?php

namespace App\Console\Commands;

use App\Application\Mobile\MobileTokens;
use App\Models\MobileGrant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneMobileGrants extends Command
{
    protected $signature = 'mobile:prune';

    protected $description = 'Revoke abandoned mobile authorizations and remove expired authorization codes';

    public function handle(MobileTokens $tokens): int
    {
        MobileGrant::query()->whereNull('revoked_at')->where('authorized_at', '<', now()->subMinutes(10))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('oauth_access_tokens')->whereColumn('mobile_grant_id', 'mobile_grants.id'))
            ->chunkById(100, function ($grants) use ($tokens): void {
                foreach ($grants as $grant) {
                    DB::transaction(function () use ($grant, $tokens): void {
                        $locked = MobileGrant::query()->whereKey($grant->id)->lockForUpdate()->first();
                        if ($locked && ! DB::table('oauth_access_tokens')->where('mobile_grant_id', $locked->id)->exists()) {
                            $tokens->revoke($locked);
                        }
                    });
                }
            });
        DB::table('oauth_auth_codes')->where('expires_at', '<', now()->subDay())->delete();
        $this->info('Expired codes pruned and abandoned grants revoked. Refresh replay records retained.');

        return self::SUCCESS;
    }
}
