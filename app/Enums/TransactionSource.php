<?php

namespace App\Enums;

enum TransactionSource: string
{
    case Manual = 'manual';
    case Projection = 'projection';
    case Ocr = 'ocr';
    case Import = 'import';
}
