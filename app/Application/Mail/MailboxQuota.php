<?php

namespace App\Application\Mail;

class MailboxQuota
{
    /** @param array<array<mixed>> $response */
    public function parse(array $response): array
    {
        $roots = [];
        foreach ($response as $line) {
            if (strtoupper((string) ($line[0] ?? '')) === 'QUOTAROOT') {
                $roots = array_map('strval', array_slice($line, 2));
            }
        }
        $quotas = [];
        foreach ($response as $line) {
            if (strtoupper((string) ($line[0] ?? '')) !== 'QUOTA' || ! in_array((string) ($line[1] ?? ''), $roots, true) || ! is_array($line[2] ?? null)) {
                continue;
            }
            $resources = $line[2];
            for ($index = 0; $index + 2 < count($resources); $index += 3) {
                if (strtoupper((string) $resources[$index]) !== 'STORAGE') {
                    continue;
                }
                $used = filter_var($resources[$index + 1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => intdiv(PHP_INT_MAX, 1024)]]);
                $limit = filter_var($resources[$index + 2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => intdiv(PHP_INT_MAX, 1024)]]);
                if ($used === false || $limit === false) {
                    continue;
                }
                $quotas[] = ['supported' => true, 'used_bytes' => $used * 1024, 'limit_bytes' => $limit * 1024, 'percent' => $limit > 0 ? round($used / $limit * 100, 1) : ($used > 0 ? 100.0 : 0.0)];
            }
        }
        usort($quotas, fn (array $first, array $second): int => ($second['limit_bytes'] === 0 ? PHP_FLOAT_MAX : $second['percent']) <=> ($first['limit_bytes'] === 0 ? PHP_FLOAT_MAX : $first['percent']));

        return $quotas[0] ?? ['supported' => false, 'reason' => 'No storage quota is exposed for this mailbox.'];
    }
}
