<?php

declare(strict_types=1);

namespace App\Setting\Domain\Enum;

enum SettingSectionKey: string
{
    case CONTACTS = 'contacts';
    case CONTENT = 'content';
    case METRICS = 'metrics';
    case PROMO = 'promo';
}
