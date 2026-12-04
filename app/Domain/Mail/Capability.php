<?php

namespace App\Domain\Mail;

enum Capability: string
{
    case Move = 'move';
    case UidPlus = 'uidplus';
    case Condstore = 'condstore';
    case Qresync = 'qresync';
    case SpecialUse = 'special_use';
    case Idle = 'idle';
    case Keywords = 'keywords';
    case Quota = 'quota';
    case Threading = 'threading';
    case Sieve = 'sieve';
    case Vacation = 'vacation';
}
