<?php

namespace App\Enums;

enum ProjectionItemStatus: string
{
    case Pending = 'pending';
    case Executed = 'executed';
    case Skipped = 'skipped';
}
