<?php

declare(strict_types=1);

namespace Tests\Feature\Restrictions;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Catalog\Exceptions\TitleNotFoundException;
use App\Application\Restrictions\Contracts\TitleAccessCheckerContract;
use App\Application\Restrictions\Exceptions\TitleAccessDeniedException;
use App\Domain\Restrictions\Enums\DenialReason;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Enums\User\UserRole;
use App\Domain\Users\ValueObjects\User\Birthday;
use App\Infrastructure\Persistence\Eloquent\Models\Catalog\Title;
use App\Infrastructure\Persistence\Eloquent\Models\Restrictions\RestrictionRule;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference;
use App\Interfaces\Http\Auth\CurrentUser;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('pgsql')]
final class TitleAccessCheckerTest extends RestrictionsTestCase
{
    #[Test]
    public function a_visible_title_is_allowed(): void
    {
        $this->actingAsUser();

        $this->openTitle($this->createTitle([Title::FIELD_AGE_RATING => 18]))->assertOk();
    }

    #[Test]
    public function a_blocked_title_looks_missing_to_a_user_but_not_to_a_moderator(): void
    {
        $title = $this->createTitle([Title::FIELD_IS_BLOCKED => true]);
        $this->actingAsUser();
        $this->assertApiError($this->openTitle($title), 404, 'TITLE_NOT_FOUND');

        $this->actingAsUser($this->createUser('moderator', 'moderator@example.com', role: UserRole::MODERATOR));
        $this->openTitle($title)->assertOk();
    }

    #[Test]
    public function a_blocked_title_looks_missing_even_without_the_row_of_the_block_rule(): void
    {
        RestrictionRule::query()->whereKey('blocked_title')->delete();
        $child = $this->authenticated($this->createUser(), '2014-01-01');
        $title = $this->createTitle([Title::FIELD_AGE_RATING => 18, Title::FIELD_IS_BLOCKED => true]);

        $this->expectException(TitleNotFoundException::class);

        $this->app->make(TitleAccessCheckerContract::class)->assertCanView($child, $title->id);
    }

    #[Test]
    public function a_blocked_title_looks_missing_even_when_the_age_rule_has_a_lower_priority(): void
    {
        RestrictionRule::query()->whereKey('age_rating')->update([RestrictionRule::FIELD_PRIORITY => 5]);
        $child = $this->authenticated($this->createUser(), '2014-01-01');
        $title = $this->createTitle([Title::FIELD_AGE_RATING => 18, Title::FIELD_IS_BLOCKED => true]);

        $this->expectException(TitleNotFoundException::class);

        $this->app->make(TitleAccessCheckerContract::class)->assertCanView($child, $title->id);
    }

    #[Test]
    public function a_missing_title_is_not_found(): void
    {
        $this->actingAsUser();

        $this->assertApiError($this->getJson('/api/v1/testing/titles/999'), 404, 'TITLE_NOT_FOUND');
    }

    #[Test]
    public function an_explicit_title_is_hidden_even_from_a_grown_up(): void
    {
        $this->actingAsUser();

        $this->assertApiError($this->openTitle($this->createTitle([Title::FIELD_AGE_RATING => 18, Title::FIELD_IS_SEXUALLY_EXPLICIT => true])), 403, 'TITLE_AGE_RESTRICTED')
            ->assertJsonPath('error.details.min_age', 18)
            ->assertJsonPath('error.message', 'Тайтл имеет возрастное ограничение 18+.');
    }

    #[Test]
    public function the_admin_age_wins_over_the_provider_age(): void
    {
        $checker = $this->app->make(TitleAccessCheckerContract::class);
        $child = $this->authenticated($this->createUser(), '2014-01-01');

        $checker->assertCanView($child, $this->createTitle([Title::FIELD_AGE_RATING => 18, Title::FIELD_ADMIN_AGE_RATING => 0])->id);

        $this->expectExceptionMessage('age_restricted');
        $checker->assertCanView($child, $this->createTitle([Title::FIELD_AGE_RATING => 0, Title::FIELD_ADMIN_AGE_RATING => 18])->id);
    }

    #[Test]
    public function a_user_without_a_birthday_sees_titles_up_to_17(): void
    {
        $user = $this->authenticated($this->createUser(), null);
        $checker = $this->app->make(TitleAccessCheckerContract::class);

        self::assertSame(17, $checker->criteriaFor($user)->maxAgeRating);
        $checker->assertCanView($user, $this->createTitle([Title::FIELD_AGE_RATING => 16])->id);

        try {
            $checker->assertCanView($user, $this->createTitle([Title::FIELD_AGE_RATING => 18])->id);
            self::fail('The title must be hidden.');
        } catch (TitleAccessDeniedException $exception) {
            self::assertSame(DenialReason::AGE_RESTRICTED, $exception->reason);
            self::assertSame(['min_age' => 18], $exception->details);
        }
    }

    #[Test]
    public function the_age_is_counted_in_the_timezone_of_the_user(): void
    {
        $user = $this->createUser();
        $checker = $this->app->make(TitleAccessCheckerContract::class);
        $birthday = '2008-11-20';

        self::assertSame(17, $checker->criteriaFor($this->authenticated($user, $birthday))->maxAgeRating);

        UserPreference::query()->insert([
            UserPreference::FIELD_USER_ID => $user->id,
            UserPreference::FIELD_TIMEZONE => 'Pacific/Kiritimati',
            UserPreference::FIELD_THEME => 'dark',
            UserPreference::FIELD_LANGUAGE => 'ru',
            UserPreference::FIELD_INTERFACE_TYPE => 'list',
        ]);

        self::assertSame(18, $checker->criteriaFor($this->authenticated($user, $birthday))->maxAgeRating);
    }

    #[Test]
    public function a_disabled_rule_is_not_applied_to_a_title_or_to_the_criteria(): void
    {
        RestrictionRule::query()->whereKey('explicit_content')->update([RestrictionRule::FIELD_IS_ACTIVE => false]);
        $user = $this->authenticated($this->createUser(), '1994-03-12');
        $checker = $this->app->make(TitleAccessCheckerContract::class);

        $checker->assertCanView($user, $this->createTitle([Title::FIELD_AGE_RATING => 18, Title::FIELD_IS_SEXUALLY_EXPLICIT => true])->id);

        self::assertFalse($checker->criteriaFor($user)->excludeSexuallyExplicitContent);
        self::assertTrue($checker->criteriaFor($user)->excludeBlocked);
    }


    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'user'])->get('/api/v1/testing/titles/{id}', static function (Request $request, int $id, TitleAccessCheckerContract $checker): array {
            $checker->assertCanView(CurrentUser::from($request), $id);

            return ['data' => 'ok'];
        });
    }


    private function openTitle(Title $title): TestResponse
    {
        return $this->getJson('/api/v1/testing/titles/'.$title->id);
    }

    private function authenticated(User $user, ?string $birthday): AuthenticatedUser
    {
        return new AuthenticatedUser(
            userId: (int) $user->id,
            role: $user->role,
            sessionId: 'session',
            birthday: $birthday === null ? null : Birthday::createFromDateTime(new DateTimeImmutable($birthday)),
        );
    }
}
