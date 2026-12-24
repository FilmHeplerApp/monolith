<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use App\Application\Profile\Events\UserProfileChanged;
use App\Domain\Users\Repositories\UserRepository;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\ConflictingUserRepository;

final class UpdateMyProfileTest extends ProfileApiTestCase
{
    public static function invalidBodies(): iterable
    {
        yield 'empty body' => [[], ['nickname']];
        yield 'unknown field only' => [['role' => 'admin'], ['nickname']];
        yield 'forbidden character' => [['nickname' => 'a@b'], ['nickname']];
        yield 'null nickname' => [['nickname' => null], ['nickname']];
        yield 'nickname is not a string' => [['nickname' => ['anton']], ['nickname']];
    }

    #[Test]
    public function it_changes_the_profile_and_returns_fresh_data(): void
    {
        $this->signIn();
        $this->getJson(route('profile.show'))->assertOk();

        $this->patchJson(route('profile.update'), ['nickname' => 'miranda'])
            ->assertOk()
            ->assertJsonPath('data.nickname', 'miranda');

        $this->getJson(route('profile.show'))->assertOk()->assertJsonPath('data.nickname', 'miranda');
    }

    #[Test]
    #[DataProvider('invalidBodies')]
    public function it_rejects_an_invalid_body(array $body, array $fields): void
    {
        $this->signIn();

        $response = $this->assertApiError($this->patchJson(route('profile.update'), $body), 422, 'VALIDATION_FAILED');

        self::assertSame($fields, array_keys($response->json('error.details.fields')));
    }

    #[Test]
    public function it_rejects_a_taken_nickname(): void
    {
        $this->createUser('miranda', 'miranda@example.com');
        $this->signIn();

        $this->assertApiError($this->patchJson(route('profile.update'), ['nickname' => 'miranda']), 409, 'PROFILE_NICKNAME_TAKEN');
    }

    #[Test]
    public function the_birthday_cannot_be_changed(): void
    {
        $this->signIn();

        $this->assertApiError($this->patchJson(route('profile.update'), ['birthday' => '1990-01-01']), 422, 'VALIDATION_FAILED');
        $this->patchJson(route('profile.update'), ['nickname' => 'miranda', 'birthday' => '1990-01-01'])
            ->assertOk()
            ->assertJsonPath('data.nickname', 'miranda')
            ->assertJsonPath('data.birthday', '1994-03-12');
    }

    #[Test]
    public function an_unchanged_nickname_outside_the_current_policy_is_accepted(): void
    {
        $user = $this->signIn();
        UserModel::query()->whereKey($user->id)->update(['nickname' => 'mira']);

        $this->patchJson(route('profile.update'), ['nickname' => 'mira'])->assertOk()->assertJsonPath('data.nickname', 'mira');
    }

    #[Test]
    public function events_describe_only_real_changes(): void
    {
        Event::fake([UserProfileChanged::class]);
        $user = $this->signIn();

        $this->patchJson(route('profile.update'), ['nickname' => 'anton'])->assertOk();
        Event::assertNothingDispatched();
        self::assertSame($user->version, $this->app->make(UserRepository::class)->findById((int) $user->id)?->version);

        $this->patchJson(route('profile.update'), ['nickname' => 'miranda'])->assertOk();
        Event::assertDispatchedTimes(UserProfileChanged::class, 1);
    }

    #[Test]
    public function one_concurrent_change_is_retried_and_the_second_is_a_conflict(): void
    {
        $this->signIn();
        $users = $this->app->make(UserRepository::class);

        $this->app->instance(UserRepository::class, new ConflictingUserRepository($users, 1));
        $this->patchJson(route('profile.update'), ['nickname' => 'miranda'])->assertOk();

        $this->app->instance(UserRepository::class, new ConflictingUserRepository($users, 2));
        $this->assertApiError($this->patchJson(route('profile.update'), ['nickname' => 'another']), 409, 'CONFLICT');
    }
}
