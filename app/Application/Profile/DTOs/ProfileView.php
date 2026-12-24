<?php

declare(strict_types=1);

namespace App\Application\Profile\DTOs;

use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\ValueObjects\User\Birthday;
use DateTimeImmutable;

final readonly class ProfileView
{
    public function __construct(
        public int                $userId,
        public string             $nickname,
        public string             $email,
        public ?Birthday          $birthday,
        public UserRole           $role,
        public ?string            $avatarUrl,
        public ?DateTimeImmutable $registeredAt,
        public PreferencesView    $preferences,
        public LibraryStats       $library,
        public ?int               $age = null,
    ) {}

    public function withAgeAt(DateTimeImmutable $moment): self
    {
        return new self(...[
            ...get_object_vars($this),
            'age' => $this->birthday?->ageAt($moment, $this->preferences->timezone),
        ]);
    }
}
