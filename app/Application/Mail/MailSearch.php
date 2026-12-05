<?php

namespace App\Application\Mail;

use DateTimeImmutable;
use Illuminate\Validation\ValidationException;
use Webklex\PHPIMAP\Query\WhereQuery;

class MailSearch
{
    /** @return list<array{field: string, value: string}> */
    public function parse(string $search): array
    {
        if (mb_strlen($search) > 500 || preg_match('/[\x00-\x1f\x7f]/', $search) || substr_count($search, '"') % 2 !== 0) {
            throw ValidationException::withMessages(['q' => 'Use a search of at most 500 characters with balanced quotes.']);
        }
        preg_match_all('/(?:[^\s"]+|"[^"]*")+/u', trim($search), $tokens);
        $criteria = [];
        foreach ($tokens[0] as $token) {
            $parts = explode(':', $token, 2);
            [$field, $value] = count($parts) === 2 ? [strtolower($parts[0]), str_replace('"', '', $parts[1])] : ['text', str_replace('"', '', $token)];
            if (! in_array($field, ['text', 'from', 'to', 'subject', 'body', 'after', 'before', 'is', 'larger'], true) || $value === '') {
                throw ValidationException::withMessages(['q' => 'Supported filters: from:, to:, subject:, body:, after:, before:, is:read, is:unread and is:starred.']);
            }
            if (in_array($field, ['before', 'after'], true)) {
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                if (! $date || $date->format('Y-m-d') !== $value) {
                    throw ValidationException::withMessages(['q' => 'Search dates must use YYYY-MM-DD.']);
                }
            }
            if ($field === 'larger' && (! ctype_digit($value) || (int) $value < 1 || (int) $value > 2147483647)) {
                throw ValidationException::withMessages(['q' => 'Message size must be a positive byte count.']);
            }
            if ($field === 'is' && ! in_array($value, ['read', 'unread', 'starred'], true)) {
                throw ValidationException::withMessages(['q' => 'Use is:read, is:unread or is:starred.']);
            }
            $criteria[] = ['field' => $field, 'value' => $value];
        }

        return $criteria;
    }

    /** @param list<array{field: string, value: string}> $criteria */
    public function apply(WhereQuery $query, array $criteria): void
    {
        foreach ($criteria as $criterion) {
            $value = $criterion['value'];
            match ($criterion['field']) {
                'from' => $query->whereFrom($value), 'to' => $query->whereTo($value),
                'subject' => $query->whereSubject($value), 'body' => $query->whereBody($value),
                'before' => $query->whereBefore($value), 'after' => $query->whereSince($value),
                'larger' => $query->where('LARGER', (int) $value),
                'is' => $query->where(match ($value) {
                    'read' => 'SEEN', 'unread' => 'UNSEEN', 'starred' => 'FLAGGED'
                }),
                default => $query->whereText($value),
            };
        }
    }
}
