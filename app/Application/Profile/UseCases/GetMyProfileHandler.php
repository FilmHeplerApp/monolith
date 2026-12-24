<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Media\Contracts\ImageUrlGeneratorContract;
use App\Application\Profile\Contracts\LibraryStatsProviderContract;
use App\Application\Profile\Contracts\ProfileCacheContract;
use App\Application\Profile\DTOs\ProfileView;
use App\Domain\Shared\Contracts\ClockContract;
use App\Domain\Users\Exceptions\UserNotFoundException;
use App\Domain\Users\Repositories\UserRepository;

final readonly class GetMyProfileHandler
{
    public function __construct(
        private ProfileCacheContract         $cache,
        private UserRepository               $users,
        private GetMyPreferencesHandler      $preferences,
        private LibraryStatsProviderContract $libraryStats,
        private ImageUrlGeneratorContract    $imageUrls,
        private ClockContract                $clock,
    ) {}

    public function handle(int $userId): ProfileView
    {
        $profile = $this->cache->get($userId);

        return $profile === null ? $this->refresh($userId) : $profile->withAgeAt($this->clock->now());
    }

    public function refresh(int $userId): ProfileView
    {
        $version = $this->cache->currentVersion($userId);
        $profile = $this->load($userId);

        if ($version !== null) {
            $this->cache->put($profile, $version);
        }

        return $profile->withAgeAt($this->clock->now());
    }


    private function load(int $userId): ProfileView
    {
        $user = $this->users->findById($userId) ?? throw UserNotFoundException::byId($userId);

        return new ProfileView(
            userId: $userId,
            nickname: $user->nickname->getValue(),
            email: $user->email->getValue(),
            birthday: $user->birthday,
            role: $user->role,
            avatarUrl: $this->imageUrls->url($user->avatarKey),
            registeredAt: $user->createdAt,
            preferences: $this->preferences->handle($userId),
            library: $this->libraryStats->forUser($userId),
        );
    }
}
