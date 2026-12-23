<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\DeviceInfo;
use App\Application\Auth\DTOs\IssuedTokens;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\Enums\User\UserStatus;
use App\Domain\Users\Policies\BirthdayPolicy;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use App\Domain\Users\ValueObjects\User\SecretPhraseHash;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use DateTimeImmutable;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Http\ApiTestCase;
use Tests\Support\CreatesAuthSchema;
use Tests\Support\UsesIsolatedPostgresSchema;

abstract class AuthApiTestCase extends ApiTestCase
{
    use CreatesAuthSchema;
    use UsesIsolatedPostgresSchema;


    protected const string PASSWORD = 'Secret-password1';
    protected const string DEVICE_ID = '0b5f6c3e-7d0a-4a56-9a3f-0c1f5b7e9a11';


    protected ?IssuedTokens $tokens = null;


    protected function setUp(): void
    {
        parent::setUp();

        $this->createAuthSchema();
    }

    protected function createUser(
        string     $nickname = 'anton',
        string     $email = 'anton@example.com',
        string     $password = self::PASSWORD,
        UserRole   $role = UserRole::USER,
        UserStatus $status = UserStatus::VALID,
    ): User {
        $user = $this->app->make(UserRepository::class)->save(User::register(
            nickname: Nickname::createFromString($nickname),
            email: Email::createFromString($email),
            password: PasswordHash::createFromHash(Hash::make($password)),
            secretPhraseHash: SecretPhraseHash::createFromHash(Hash::make('phrase')),
            birthday: Birthday::createFromDateTime(new DateTimeImmutable('1994-03-12')),
            birthdayPolicy: new BirthdayPolicy,
        ));

        if ($role !== UserRole::USER || $status !== UserStatus::VALID) {
            UserModel::query()->whereKey($user->id)->update([
                UserModel::FIELD_ROLE => $role->value,
                UserModel::FIELD_STATUS => $status->value,
            ]);
            $user = $this->app->make(UserRepository::class)->findById((int) $user->id);
        }

        return $user;
    }

    protected function issueTokens(User $user, string $deviceId = self::DEVICE_ID): IssuedTokens
    {
        return $this->app->make(TokenIssuerContract::class)->issue($user, $this->device($deviceId));
    }

    protected function actingAsUser(?User $user = null, UserRole $role = UserRole::USER): static
    {
        $user ??= $this->createUser(role: $role);
        $this->tokens = $this->issueTokens($user);

        return $this->withToken($this->tokens->accessToken);
    }

    protected function device(string $deviceId = self::DEVICE_ID): DeviceInfo
    {
        return new DeviceInfo(deviceId: $deviceId, platform: 'ios', deviceName: 'iPhone 15', appVersion: '1.0.0');
    }

    protected function devicePayload(string $deviceId = self::DEVICE_ID): array
    {
        return ['device_id' => $deviceId, 'device_name' => 'iPhone 15', 'platform' => 'ios', 'app_version' => '1.0.0'];
    }
}
