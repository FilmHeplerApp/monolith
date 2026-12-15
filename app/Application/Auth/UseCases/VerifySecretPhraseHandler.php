<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\PasswordResetTokenStoreContract;
use App\Application\Auth\DTOs\PasswordResetToken;
use App\Application\Auth\Enums\ThrottleScope;
use App\Application\Auth\Exceptions\InvalidSecretPhraseException;
use App\Application\Auth\Services\ThrottleGuard;
use App\Application\Auth\Services\UserByLoginFinder;
use App\Application\Users\Contracts\PasswordHasherContract;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Services\SecretPhraseNormalizer;
use App\Domain\Users\ValueObjects\User\PasswordHash;
use SensitiveParameter;

final readonly class VerifySecretPhraseHandler
{
    public function __construct(
        private UserByLoginFinder               $finder,
        private PasswordHasherContract          $hasher,
        private SecretPhraseNormalizer          $normalizer,
        private ThrottleGuard                   $throttle,
        private PasswordResetTokenStoreContract $resetTokens,
    ) {}


    public function handle(
        string                       $login,
        #[SensitiveParameter] string $secretPhrase,
        ?string                      $ipAddress = null,
    ): PasswordResetToken {
        $login = trim($login);
        $this->throttle->assertNotLocked(ThrottleScope::PASSWORD_RESET, $login);

        $user = $this->finder->find($login);

        if (!$this->phraseMatches($user, $secretPhrase)) {
            $this->throttle->registerFailure(ThrottleScope::PASSWORD_RESET, $login, $ipAddress);

            throw new InvalidSecretPhraseException;
        }

        assert($user instanceof User && $user->id !== null);

        $this->throttle->clear(ThrottleScope::PASSWORD_RESET, $login);

        return $this->resetTokens->issue($user->id);
    }


    private function phraseMatches(?User $user, #[SensitiveParameter] string $secretPhrase): bool
    {
        $normalized = $this->normalizer->normalize($secretPhrase);

        if ($normalized === null) {
            return false;
        }

        $digest = $this->normalizer->digest($normalized);

        if ($user?->secretPhraseHash === null) {
            $this->hasher->verify($digest, PasswordHash::createFromHash(LoginHandler::DUMMY_PASSWORD_HASH));

            return false;
        }

        return $this->hasher->verify($digest, PasswordHash::createFromHash($user->secretPhraseHash->getValue()));
    }
}
