<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Middleware;

use App\Application\Auth\Contracts\TokenIssuerContract;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\Exceptions\AccountBlockedException;
use App\Application\Auth\Exceptions\AuthTokenException;
use App\Domain\Users\Enums\User\UserStatus;
use App\Domain\Users\Repositories\UserRepository;
use App\Interfaces\Http\Support\RequestLocale;
use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class AuthenticateWithJwt
{
    public const string ALIAS = 'auth.jwt';


    public function __construct(
        private TokenIssuerContract $tokens,
        private UserRepository      $users,
        private RequestLocale       $locale,
    ) {}


    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            throw AuthTokenException::missing();
        }

        $payload = $this->tokens->validateAccess($token);
        $user = $this->users->findById($payload->userId) ?? throw AuthTokenException::sessionRevoked();

        if ($user->status === UserStatus::BLOCKED) {
            throw new AccountBlockedException;
        }

        $request->attributes->set(AuthenticatedUser::class, new AuthenticatedUser(
            userId: $payload->userId,
            role: $user->role,
            sessionId: $payload->sessionId,
            birthday: $user->birthday,
        ));
        $userId = $payload->userId;
        $request->setUserResolver(static fn (): GenericUser => new GenericUser(['id' => $userId]));
        $this->locale->apply($request);

        return $next($request);
    }
}
