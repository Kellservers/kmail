<?php

namespace App\Domain\Identity;

enum AccountStatus: string
{
    case Connected = 'connected';
    case ReconnectRequired = 'reconnect_required';
    case Disconnected = 'disconnected';
}
