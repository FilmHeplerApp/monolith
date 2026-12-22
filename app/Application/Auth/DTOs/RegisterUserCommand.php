<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use App\Domain\Users\Enums\UserPreference\Language;
use DateTimeImmutable;
use SensitiveParameter;

final readonly class RegisterUserCommand
{
    public function __construct(
        public string            $nickname,
        public string            $email,
        #[SensitiveParameter]
        public string            $password,
        public DateTimeImmutable $birthday,
        public DeviceInfo        $device,
        public Language          $language,
    ) {}


    public function __debugInfo(): array
    {
        return ['device' => $this->device, 'language' => $this->language];
    }
}
