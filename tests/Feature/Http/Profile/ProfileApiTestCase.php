<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use App\Domain\Users\Entities\User;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference as UserPreferenceModel;
use App\Infrastructure\Profile\RedisProfileCache;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Http\Auth\AuthApiTestCase;

abstract class ProfileApiTestCase extends AuthApiTestCase
{
    protected const string SECOND_DEVICE_ID = '6a8d1e2f-3b4c-4d5e-8f60-718293a4b5c6';


    protected function signIn(): User
    {
        $user = $this->createUser();
        $this->actingAsUser($user);

        return $user;
    }

    protected function storePreferences(User $user, string $timezone = 'Europe/Moscow'): void
    {
        UserPreferenceModel::query()->insert([
            UserPreferenceModel::FIELD_USER_ID => $user->id,
            UserPreferenceModel::FIELD_TIMEZONE => $timezone,
            UserPreferenceModel::FIELD_THEME => 'dark',
            UserPreferenceModel::FIELD_LANGUAGE => 'en',
            UserPreferenceModel::FIELD_INTERFACE_TYPE => 'list',
        ]);
    }

    protected function isProfileCached(User $user): bool
    {
        return Cache::has(RedisProfileCache::KEY_PREFIX.$user->id);
    }
}
