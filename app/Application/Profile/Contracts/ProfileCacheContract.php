<?php

declare(strict_types=1);

namespace App\Application\Profile\Contracts;

use App\Application\Profile\DTOs\ProfileView;

interface ProfileCacheContract
{
    public function get(int $userId): ?ProfileView;

    public function currentVersion(int $userId): ?string;

    public function put(ProfileView $profile, string $version): void;

    public function forget(int $userId): void;
}
