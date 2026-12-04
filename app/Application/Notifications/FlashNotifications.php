<?php

namespace App\Application\Notifications;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\ViewErrorBag;

final class FlashNotifications
{
    /** @return list<array{type: string, message: string}> */
    public function collect(Session $session): array
    {
        $notifications = [];
        foreach (['success', 'info', 'warning', 'error', 'status', 'database_status'] as $key) {
            $message = $session->get($key);
            if (is_string($message) && trim($message) !== '') {
                $notifications[] = ['type' => match ($key) {
                    'status', 'database_status' => 'success',
                    default => $key,
                }, 'message' => $message];
            }
        }
        $errors = $session->get('errors');
        if ($errors instanceof ViewErrorBag) {
            $messages = [];
            foreach ($errors->getBags() as $bag) {
                $messages = [...$messages, ...$bag->all()];
            }
            if ($messages !== []) {
                $notifications[] = ['type' => 'error', 'message' => implode("\n", array_unique($messages))];
            }
        }
        foreach ($session->get('connection_results', []) as $protocol => $result) {
            $type = ! ($result['tcp'] ?? false) || ($result['tls'] ?? null) === false ? 'error'
                : (($result['tls'] ?? null) === true ? 'success' : 'warning');
            $notifications[] = ['type' => $type, 'message' => strtoupper($protocol).': '.$result['message']];
        }

        return array_values(array_unique($notifications, SORT_REGULAR));
    }
}
