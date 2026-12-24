<?php

declare(strict_types=1);

namespace App\Infrastructure\Profile;

use App\Application\Profile\Contracts\ProfileCacheContract;
use App\Application\Profile\DTOs\LibraryStats;
use App\Application\Profile\DTOs\PreferencesView;
use App\Application\Profile\DTOs\ProfileView;
use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Language;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final readonly class RedisProfileCache implements ProfileCacheContract
{
    public const string KEY_PREFIX = 'profile:user:';
    public const string VERSION_KEY_PREFIX = 'profile:version:';


    private const string INITIAL_VERSION = '0';
    private const int VERSION_TTL_FACTOR = 10;
    private const string VERSION = 'version';
    private const string PROFILE = 'profile';


    public function __construct(
        private Repository $cache,
        private int        $ttlSeconds,
    ) {}

    public function get(int $userId): ?ProfileView
    {
        try {
            $entry = $this->cache->get(self::KEY_PREFIX.$userId);

            if (!is_array($entry) || ($entry[self::VERSION] ?? null) !== $this->readVersion($userId)) {
                return null;
            }

            return self::fromPayload($entry[self::PROFILE]);
        } catch (Throwable $exception) {
            $this->warn('read', $userId, $exception);

            return null;
        }
    }

    public function currentVersion(int $userId): ?string
    {
        try {
            return $this->readVersion($userId);
        } catch (Throwable $exception) {
            $this->warn('read', $userId, $exception);

            return null;
        }
    }

    public function put(ProfileView $profile, string $version): void
    {
        try {
            $this->cache->put(
                self::KEY_PREFIX.$profile->userId,
                [self::VERSION => $version, self::PROFILE => self::toPayload($profile)],
                $this->ttlSeconds,
            );
        } catch (Throwable $exception) {
            $this->warn('write', $profile->userId, $exception);
        }
    }

    public function forget(int $userId): void
    {
        try {
            $this->cache->put(
                self::VERSION_KEY_PREFIX.$userId,
                (string) Str::ulid(),
                $this->ttlSeconds * self::VERSION_TTL_FACTOR,
            );
            $this->cache->forget(self::KEY_PREFIX.$userId);
        } catch (Throwable $exception) {
            $this->warn('delete', $userId, $exception);
        }
    }


    private function readVersion(int $userId): string
    {
        return (string) $this->cache->get(self::VERSION_KEY_PREFIX.$userId, self::INITIAL_VERSION);
    }

    private function warn(
        string    $operation,
        int       $userId,
        Throwable $exception,
    ): void {
        Log::warning('Profile cache is unavailable, the database is used.', [
            'operation' => $operation,
            'user_id' => $userId,
            'exception' => $exception::class,
        ]);
    }

    private static function toPayload(ProfileView $profile): array
    {
        return [
            'user_id' => $profile->userId,
            'nickname' => $profile->nickname,
            'email' => $profile->email,
            'birthday' => $profile->birthday?->getValue()->format('Y-m-d'),
            'role' => $profile->role->value,
            'avatar_url' => $profile->avatarUrl,
            'registered_at' => $profile->registeredAt?->format(DateTimeInterface::ATOM),
            'preferences' => [
                'timezone' => $profile->preferences->timezone->getValue(),
                'theme' => $profile->preferences->theme->value,
                'language' => $profile->preferences->language->value,
                'interface_type' => $profile->preferences->interfaceType->value,
            ],
            'library' => get_object_vars($profile->library),
        ];
    }

    private static function fromPayload(array $payload): ProfileView
    {
        return new ProfileView(
            userId: $payload['user_id'],
            nickname: $payload['nickname'],
            email: $payload['email'],
            birthday: $payload['birthday'] === null ? null : Birthday::createFromDateTime(new DateTimeImmutable($payload['birthday'])),
            role: UserRole::from($payload['role']),
            avatarUrl: $payload['avatar_url'],
            registeredAt: $payload['registered_at'] === null ? null : new DateTimeImmutable($payload['registered_at']),
            preferences: new PreferencesView(
                timezone: Timezone::createFromString($payload['preferences']['timezone']),
                theme: Theme::from($payload['preferences']['theme']),
                language: Language::from($payload['preferences']['language']),
                interfaceType: InterfaceType::from($payload['preferences']['interface_type']),
            ),
            library: new LibraryStats(...$payload['library']),
        );
    }
}
