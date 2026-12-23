<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth\UseCases;

use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Exceptions\InvalidSecretPhraseException;
use App\Application\Auth\Services\ThrottleGuard;
use App\Application\Auth\Services\UserByLoginFinder;
use App\Application\Auth\UseCases\LoginHandler;
use App\Application\Auth\UseCases\VerifySecretPhraseHandler;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Policies\BirthdayPolicy;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use App\Domain\Users\ValueObjects\User\SecretPhraseHash;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\InMemoryLoginThrottle;
use Tests\Support\Auth\InMemoryUserRepository;
use Tests\Support\Auth\RecordingPasswordResetTokenStore;
use Tests\Support\Auth\SpyCredentialHasher;
use Tests\Support\FrozenClock;
use Tests\TestCase;
use Throwable;

final class VerifySecretPhraseHandlerTest extends TestCase
{
    private const string PHRASE = 'елка дом кот лес мир сад сыр чай нос рот лук мох';


    private InMemoryUserRepository $users;
    private SpyCredentialHasher $hasher;
    private InMemoryLoginThrottle $throttle;
    private RecordingPasswordResetTokenStore $resetTokens;
    private VerifySecretPhraseHandler $handler;


    #[Test]
    public function an_unknown_login_spends_time_on_a_dummy_hash_and_counts_a_failure(): void
    {
        $exception = $this->failVerify('nobody', self::PHRASE);

        self::assertInstanceOf(InvalidSecretPhraseException::class, $exception);
        self::assertSame([LoginHandler::DUMMY_PASSWORD_HASH], $this->hasher->verifiedAgainst);
        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::PASSWORD_RESET, 'nobody'));
        self::assertSame([], $this->resetTokens->issuedFor);
    }

    #[Test]
    public function a_user_without_a_phrase_spends_time_on_a_dummy_hash_and_counts_a_failure(): void
    {
        $this->createUser(withPhrase: false);

        $exception = $this->failVerify('anton', self::PHRASE);

        self::assertInstanceOf(InvalidSecretPhraseException::class, $exception);
        self::assertSame([LoginHandler::DUMMY_PASSWORD_HASH], $this->hasher->verifiedAgainst);
        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::PASSWORD_RESET, 'anton'));
    }

    #[Test]
    public function a_phrase_with_a_wrong_number_of_words_counts_a_failure(): void
    {
        $this->createUser();

        $exception = $this->failVerify('anton', 'елка дом кот');

        self::assertInstanceOf(InvalidSecretPhraseException::class, $exception);
        self::assertSame(1, $this->throttle->attemptsOf(ThrottleScope::PASSWORD_RESET, 'anton'));
        self::assertSame([], $this->resetTokens->issuedFor);
    }

    #[Test]
    public function a_correct_phrase_issues_a_reset_token_and_clears_failures(): void
    {
        $user = $this->createUser();
        $this->failVerify('anton', 'wrong');

        $token = $this->handler->handle(' anton ', 'Ёлка, ДОМ кот лес мир сад сыр чай нос рот лук мох');

        self::assertSame(RecordingPasswordResetTokenStore::TOKEN, $token->token);
        self::assertSame([$user->id], $this->resetTokens->issuedFor);
        self::assertSame(0, $this->throttle->attemptsOf(ThrottleScope::PASSWORD_RESET, 'anton'));
    }


    protected function setUp(): void
    {
        parent::setUp();

        $clock = FrozenClock::at('2026-11-19T12:00:00Z');
        $this->users = new InMemoryUserRepository;
        $this->hasher = new SpyCredentialHasher;
        $this->throttle = new InMemoryLoginThrottle($clock);
        $this->resetTokens = new RecordingPasswordResetTokenStore($clock);
        $this->handler = new VerifySecretPhraseHandler(
            finder: new UserByLoginFinder($this->users),
            hasher: $this->hasher,
            normalizer: new SecretPhraseNormalizer,
            throttle: new ThrottleGuard($this->throttle, $clock),
            resetTokens: $this->resetTokens,
        );
    }


    private function createUser(bool $withPhrase = true): User
    {
        $normalizer = new SecretPhraseNormalizer;
        $phraseHash = $this->hasher->hash($normalizer->digest((string) $normalizer->normalize(self::PHRASE)));
        $user = $this->users->save(User::register(
            nickname: Nickname::createFromString('anton'),
            email: Email::createFromString('anton@example.com'),
            password: PasswordHash::createFromHash($this->hasher->hash('Secret-password1')),
            secretPhraseHash: SecretPhraseHash::createFromHash($phraseHash),
            birthday: Birthday::createFromDateTime(new DateTimeImmutable('1994-03-12')),
            birthdayPolicy: new BirthdayPolicy,
        ));

        if ($withPhrase) {
            return $user;
        }

        return $this->users->save(User::reconstitute(
            id: $user->id,
            version: $user->version,
            nickname: $user->nickname,
            email: $user->email,
            password: $user->password,
            avatarKey: $user->avatarKey,
            embedding: $user->embedding,
            status: $user->status,
            isActive: $user->isActive,
            role: $user->role,
            lastActiveAt: $user->lastActiveAt,
            birthday: $user->birthday,
            secretPhraseHash: null,
        ));
    }

    private function failVerify(string $login, string $phrase): Throwable
    {
        try {
            $this->handler->handle($login, $phrase);
        } catch (Throwable $exception) {
            return $exception;
        }

        self::fail('The phrase must be rejected.');
    }
}
