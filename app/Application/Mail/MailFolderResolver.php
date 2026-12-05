<?php

namespace App\Application\Mail;

use App\Models\MailFolder;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\Folder;

class MailFolderResolver
{
    /** @param array<string, array{delimiter: string, flags: array<string>}> $folders */
    public function path(array $folders, string $role): ?string
    {
        $flag = match ($role) {
            'drafts' => '\\Drafts', 'sent' => '\\Sent', 'archive' => '\\Archive', 'trash' => '\\Trash',
            'spam' => '\\Junk', 'all-mail' => '\\All', default => null,
        };
        $selectable = array_filter($folders, fn (array $folder): bool => ! in_array('\\noselect', array_map('strtolower', $folder['flags']), true));
        if ($flag !== null) {
            $matches = array_keys(array_filter($selectable, fn (array $folder): bool => in_array(strtolower($flag), array_map('strtolower', $folder['flags']), true)));
            if (count($matches) > 1) {
                throw new HttpException(409, 'Multiple folders advertise this role. Explicit folder mapping is required.');
            }
            if ($matches !== []) {
                return $matches[0];
            }
        }
        $aliases = match ($role) {
            'drafts' => ['drafts', 'draft', '[gmail]/drafts'],
            'sent' => ['sent', 'sent items', 'sent messages', 'sent mail', '[gmail]/sent mail'],
            'archive' => ['archive', 'archives', '[gmail]/all mail'],
            'trash' => ['trash', 'deleted items', 'deleted messages', '[gmail]/trash'],
            'spam' => ['junk', 'spam', 'junk email', '[gmail]/spam'],
            'all-mail' => ['all mail', '[gmail]/all mail', 'all messages'],
            'clients' => ['infrastructure'], 'clients-aws' => ['billing & alerts'],
            default => ['inbox'],
        };
        foreach ($aliases as $alias) {
            $matches = array_keys(array_filter($selectable, function (array $folder, string $path) use ($alias): bool {
                $parts = $folder['delimiter'] !== '' ? explode($folder['delimiter'], $path) : [$path];

                return strtolower($path) === $alias || strtolower(end($parts)) === $alias;
            }, ARRAY_FILTER_USE_BOTH));
            if (count($matches) > 1) {
                throw new HttpException(409, 'Multiple matching folders exist. Explicit folder mapping is required.');
            }
            if ($matches !== []) {
                return $matches[0];
            }
        }

        return null;
    }

    public function resolve(Client $client, string $role, ?string $accountId = null): ?Folder
    {
        $folders = $client->getConnection()->folders('', '*')->validatedData();
        $mapped = $accountId !== null ? MailFolder::query()->where('account_id', $accountId)->where('role', $role)->first() : null;
        $path = $mapped?->remote_path ?? $this->path($folders, $role);
        if ($mapped !== null) {
            abort_unless(isset($folders[$path]) && ! in_array('\\noselect', array_map('strtolower', $folders[$path]['flags']), true), 409, 'The selected folder no longer exists. Update your mailbox folder settings.');
        }

        return $path !== null ? new Folder($client, $path, $folders[$path]['delimiter'], $folders[$path]['flags']) : null;
    }
}
