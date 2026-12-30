<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Enums\Title;

enum AgeRating: int
{
    case ZERO = 0;
    case SIX = 6;
    case TWELVE = 12;
    case SIXTEEN = 16;
    case EIGHTEEN = 18;
}
