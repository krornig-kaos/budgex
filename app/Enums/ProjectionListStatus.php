<?php

namespace App\Enums;

enum ProjectionListStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';
}
