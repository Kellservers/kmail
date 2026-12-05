<?php

return [
    'background' => env('WEBMAIL_BACKGROUND_ENABLED', false),
    'scheduled_send' => true,
    'undo_send' => true,
    'snooze' => true,
    'filters' => false,
    'vacation' => false,
    'multi_account' => true,
    'oauth' => false,
];
