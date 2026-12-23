<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Domain\Users\Entities\User;
use App\Domain\Users\Repositories\UserRepository;
use App\Domain\Users\ValueObjects\User\Email;
use App\Domain\Users\ValueObjects\User\Nickname;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

final class TouchLastActiveAtTest extends AuthApiTestCase
{
    #[Test]
    public function two_requests_in_a_row_update_activity_once(): void
    {
        $spy = $this->spyRepository();
        $this->actingAsUser();

        $this->getJson(route('auth.sessions.index'))->assertOk();
        $this->getJson(route('auth.sessions.index'))->assertOk();

        self::assertSame(1, $spy->touches);
        self::assertSame('2026-11-19 12:00:00', (string) UserModel::query()->value(UserModel::FIELD_LAST_ACTIVE_AT));

        $this->advanceTime('+6 minutes');
        $this->getJson(route('auth.sessions.index'))->assertOk();

        self::assertSame(2, $spy->touches);
    }

    #[Test]
    public function a_failed_update_does_not_break_the_request(): void
    {
        $spy = $this->spyRepository();
        $spy->fail = true;

        $this->actingAsUser()->getJson(route('auth.sessions.index'))->assertOk();
    }


    private function spyRepository(): object
    {
        $repository = $this->app->make(UserRepository::class);
        $spy = new class($repository) implements UserRepository
        {
            public int $touches = 0;
            public bool $fail = false;


            public function __construct(private readonly UserRepository $inner) {}


            public function save(User $user): User
            {
                return $this->inner->save($user);
            }

            public function touchLastActiveAt(int $id, DateTimeImmutable $lastActiveAt): void
            {
                $this->touches++;

                if ($this->fail) {
                    throw new RuntimeException('Database is unavailable.');
                }

                $this->inner->touchLastActiveAt($id, $lastActiveAt);
            }

            public function findById(int $id): ?User
            {
                return $this->inner->findById($id);
            }

            public function findByIdForShare(int $id): ?User
            {
                return $this->inner->findByIdForShare($id);
            }

            public function findByEmail(Email $email): ?User
            {
                return $this->inner->findByEmail($email);
            }

            public function findByNickname(Nickname $nickname): ?User
            {
                return $this->inner->findByNickname($nickname);
            }

            public function existsByEmail(Email $email): bool
            {
                return $this->inner->existsByEmail($email);
            }

            public function existsByNickname(Nickname $nickname): bool
            {
                return $this->inner->existsByNickname($nickname);
            }

            public function delete(User $user): void
            {
                $this->inner->delete($user);
            }

            public function forceDelete(User $user): void
            {
                $this->inner->forceDelete($user);
            }
        };
        $this->app->instance(UserRepository::class, $spy);

        return $spy;
    }
}
