<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\SecretPhraseGeneratorContract;
use App\Application\Auth\DTOs\AuthResult;
use App\Application\Auth\DTOs\RegisterUserCommand;
use App\Application\Auth\Events\UserRegistered;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Application\Users\Contracts\CredentialHasherContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Entities\UserPreference;
use App\Domain\Users\Enums\UserPreference\InterfaceType;
use App\Domain\Users\Enums\UserPreference\Theme;
use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use App\Domain\Users\Policies\BirthdayPolicy;
use App\Domain\Users\Policies\MinimumAgePolicy;
use App\Domain\Users\Policies\NicknamePolicy;
use App\Domain\Users\Policies\PasswordPolicy;
use App\Domain\Users\Policies\TimezonePolicy;
use App\Domain\Users\Repositories\UserPreferenceRepository;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use App\Domain\Users\ValueObjects\User\SecretPhraseHash;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;
use Illuminate\Support\Facades\Log;
use LogicException;

final readonly class RegisterUserHandler
{
    public function __construct(
        private UserRepository                $users,
        private UserPreferenceRepository      $preferences,
        private CredentialHasherContract      $hasher,
        private SecretPhraseGeneratorContract $phrases,
        private SecretPhraseNormalizer        $phraseNormalizer,
        private PasswordPolicy                $passwordPolicy,
        private NicknamePolicy                $nicknamePolicy,
        private BirthdayPolicy                $birthdayPolicy,
        private MinimumAgePolicy              $minimumAgePolicy,
        private TimezonePolicy                $timezonePolicy,
        private IssueSessionTokens            $sessionTokens,
        private TransactionRunnerContract     $transactions,
    ) {}


    public function handle(RegisterUserCommand $command): AuthResult
    {
        $nickname = Nickname::createFromString($command->nickname);
        $email = Email::createFromString($command->email);
        $birthday = Birthday::createFromDateTime($command->birthday);

        $this->nicknamePolicy->assertAllowed($nickname);
        $this->passwordPolicy->assertAllowed($command->password);
        $this->birthdayPolicy->assertAllowed($birthday);
        $this->minimumAgePolicy->assertAllowed($birthday);

        if ($this->users->existsByEmail($email)) {
            throw UserAlreadyExistsException::emailTaken();
        }

        if ($this->users->existsByNickname($nickname)) {
            throw UserAlreadyExistsException::nicknameTaken();
        }

        $phrase = $this->phrases->generate($command->language);
        $normalizedPhrase = $this->phraseNormalizer->normalize($phrase) ?? throw new LogicException('Generated secret phrase is not valid.');
        $user = User::register(
            nickname: $nickname,
            email: $email,
            password: PasswordHash::createFromHash($this->hasher->hash($command->password)),
            secretPhraseHash: SecretPhraseHash::createFromHash(
                $this->hasher->hash($this->phraseNormalizer->digest($normalizedPhrase)),
            ),
            birthday: $birthday,
            birthdayPolicy: $this->birthdayPolicy,
        );
        $timezone = $this->timezone($command->device->timezone);

        [$user, $session] = $this->transactions->run(function () use ($user, $timezone, $command): array {
            $user = $this->users->save($user);
            $userId = $user->id ?? throw InvalidUserValueException::nonExistentUser();
            $this->preferences->save(UserPreference::create(
                userId: $userId,
                timezone: $timezone,
                theme: Theme::SYSTEM,
                language: $command->language,
                interfaceType: InterfaceType::SWIPE,
                timezonePolicy: $this->timezonePolicy,
            ));
            $session = $this->sessionTokens->issue($user, $command->device, detectNewDevice: false);
            $this->transactions->afterCommit(static fn () => UserRegistered::dispatch($userId));

            return [$user, $session];
        });

        Log::info('User registered.', ['user_id' => $user->id, 'platform' => $command->device->platform]);

        return new AuthResult($user, $session->tokens, $phrase);
    }


    private function timezone(?string $value): Timezone
    {
        if ($value === null || $value === '') {
            return Timezone::createFromString(Timezone::DEFAULT);
        }

        try {
            $timezone = Timezone::createFromString($value);
            $this->timezonePolicy->assertAllowed($timezone);

            return $timezone;
        } catch (InvalidUserValueException) {
            Log::warning('Invalid timezone on registration, the default is used.', ['timezone' => mb_substr($value, 0, 64)]);

            return Timezone::createFromString(Timezone::DEFAULT);
        }
    }
}
