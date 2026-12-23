<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Concerns;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use Closure;

trait ValidatesWithDomain
{
    protected function domainRule(Closure $check): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($check): void {
            if (!is_string($value)) {
                return;
            }

            try {
                $check($value);
            } catch (InvalidUserValueException $exception) {
                $fail($exception->getMessage());
            }
        };
    }
}
