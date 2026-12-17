<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

interface SecretPhraseGeneratorContract
{
    public function generate(): string;
}
