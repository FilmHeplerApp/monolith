<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class TitleBlocked
{
    use Dispatchable;


    public function __construct(public int $titleId) {}
}
