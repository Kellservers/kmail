<?php

namespace App\Application\Mail;

class TrustedAuthenticationResults
{
    /** @param list<string> $trustedServers */
    public function parse(string $headers, array $trustedServers): array
    {
        $unknown = ['trusted' => false, 'spf' => 'unknown', 'dkim' => 'unknown', 'dmarc' => 'unknown'];
        if ($trustedServers === []) {
            return $unknown;
        }
        $trusted = array_map(fn (string $server): string => strtolower(rtrim($server, '.')), $trustedServers);
        $unfolded = preg_replace('/\r?\n[\t ]+/', ' ', $headers);
        $lines = preg_split('/\r?\n/', $unfolded);
        $received = [];
        $results = [];
        foreach ($lines as $index => $line) {
            if (str_starts_with(strtolower($line), 'received:')) {
                $received[$index] = $line;
            }
            if (str_starts_with(strtolower($line), 'authentication-results:')) {
                $results[$index] = $line;
            }
        }
        if (! $received || ! $results) {
            return $unknown;
        }
        $firstReceived = reset($received);
        if (! preg_match('/\bby\s+([a-z0-9.-]+)/i', $firstReceived, $match) || ! in_array(strtolower(rtrim($match[1], '.')), $trusted, true)) {
            return $unknown;
        }
        $firstResultIndex = array_key_first($results);
        $receivedIndexes = array_keys($received);
        if (isset($receivedIndexes[1]) && $firstResultIndex > $receivedIndexes[1]) {
            return $unknown;
        }
        $result = reset($results);
        if (! preg_match('/^Authentication-Results:\s*([a-z0-9.-]+)(?:\s+[0-9]+)?\s*;/i', $result, $match) || ! in_array(strtolower(rtrim($match[1], '.')), $trusted, true)) {
            return $unknown;
        }
        $values = ['trusted' => true, 'spf' => 'unknown', 'dkim' => 'unknown', 'dmarc' => 'unknown'];
        foreach (['spf', 'dkim', 'dmarc'] as $method) {
            if (preg_match('/(?:;|\s)'.$method.'\s*=\s*(pass|fail|softfail|neutral|none|temperror|permerror)\b/i', $result, $match)) {
                $values[$method] = strtolower($match[1]);
            }
        }

        return $values;
    }
}
