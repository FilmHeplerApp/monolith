<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Restrictions;

use App\Domain\Restrictions\DTOs\Viewer;
use App\Domain\Restrictions\Enums\DenialReason;
use App\Domain\Restrictions\Services\RestrictionEngine;
use App\Domain\Restrictions\Title\DTOs\TitleSubject;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;
use App\Domain\Restrictions\Title\Rules\AgeRatingRule;
use App\Domain\Restrictions\Title\Rules\BlockedTitleRule;
use App\Domain\Restrictions\Title\Rules\ExplicitContentRule;
use App\Domain\Restrictions\Title\Services\TitleVisibilityCriteriaBuilder;
use App\Domain\Users\Enums\User\UserRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class TitleRulesTest extends TestCase
{
    private const array VIEWER_AGES = [null, 11, 12, 17, 18, 30];
    private const array TITLE_AGES = [null, 0, 6, 12, 16, 18];


    public static function ages(): iterable
    {
        yield 'viewer unknown, title unknown' => [null, null, true];
        yield 'viewer unknown, title 0' => [null, 0, true];
        yield 'viewer unknown, title 6' => [null, 6, true];
        yield 'viewer unknown, title 12' => [null, 12, true];
        yield 'viewer unknown, title 16' => [null, 16, true];
        yield 'viewer unknown, title 18' => [null, 18, false];

        yield 'viewer 11, title unknown' => [11, null, true];
        yield 'viewer 11, title 0' => [11, 0, true];
        yield 'viewer 11, title 6' => [11, 6, true];
        yield 'viewer 11, title 12' => [11, 12, false];
        yield 'viewer 11, title 16' => [11, 16, false];
        yield 'viewer 11, title 18' => [11, 18, false];

        yield 'viewer 12, title unknown' => [12, null, true];
        yield 'viewer 12, title 0' => [12, 0, true];
        yield 'viewer 12, title 6' => [12, 6, true];
        yield 'viewer 12, title 12' => [12, 12, true];
        yield 'viewer 12, title 16' => [12, 16, false];
        yield 'viewer 12, title 18' => [12, 18, false];

        yield 'viewer 17, title unknown' => [17, null, true];
        yield 'viewer 17, title 0' => [17, 0, true];
        yield 'viewer 17, title 6' => [17, 6, true];
        yield 'viewer 17, title 12' => [17, 12, true];
        yield 'viewer 17, title 16' => [17, 16, true];
        yield 'viewer 17, title 18' => [17, 18, false];

        yield 'viewer 18, title unknown' => [18, null, true];
        yield 'viewer 18, title 0' => [18, 0, true];
        yield 'viewer 18, title 6' => [18, 6, true];
        yield 'viewer 18, title 12' => [18, 12, true];
        yield 'viewer 18, title 16' => [18, 16, true];
        yield 'viewer 18, title 18' => [18, 18, true];

        yield 'viewer 30, title unknown' => [30, null, true];
        yield 'viewer 30, title 0' => [30, 0, true];
        yield 'viewer 30, title 6' => [30, 6, true];
        yield 'viewer 30, title 12' => [30, 12, true];
        yield 'viewer 30, title 16' => [30, 16, true];
        yield 'viewer 30, title 18' => [30, 18, true];
    }

    public static function blockedTitles(): iterable
    {
        yield 'blocked, user' => [true, UserRole::USER, false];
        yield 'blocked, moderator' => [true, UserRole::MODERATOR, true];
        yield 'blocked, admin' => [true, UserRole::ADMIN, true];

        yield 'not blocked, user' => [false, UserRole::USER, true];
        yield 'not blocked, moderator' => [false, UserRole::MODERATOR, true];
        yield 'not blocked, admin' => [false, UserRole::ADMIN, true];
    }

    public static function explicitTitles(): iterable
    {
        yield 'explicit, not allowed, user' => [true, false, UserRole::USER, false];
        yield 'explicit, not allowed, moderator' => [true, false, UserRole::MODERATOR, false];
        yield 'explicit, not allowed, admin' => [true, false, UserRole::ADMIN, false];

        yield 'explicit, allowed, user' => [true, true, UserRole::USER, true];
        yield 'explicit, allowed, moderator' => [true, true, UserRole::MODERATOR, true];
        yield 'explicit, allowed, admin' => [true, true, UserRole::ADMIN, true];

        yield 'not explicit, not allowed, user' => [false, false, UserRole::USER, true];
        yield 'not explicit, not allowed, moderator' => [false, false, UserRole::MODERATOR, true];
        yield 'not explicit, not allowed, admin' => [false, false, UserRole::ADMIN, true];

        yield 'not explicit, allowed, user' => [false, true, UserRole::USER, true];
        yield 'not explicit, allowed, moderator' => [false, true, UserRole::MODERATOR, true];
        yield 'not explicit, allowed, admin' => [false, true, UserRole::ADMIN, true];
    }

    #[Test]
    #[DataProvider('ages')]
    public function the_age_rule_compares_the_viewer_with_the_title(?int $viewerAge, ?int $titleAge, bool $isAllowed): void
    {
        $decision = (new AgeRatingRule)->evaluate($this->viewer(age: $viewerAge), new TitleSubject(false, $titleAge, false));

        self::assertSame($isAllowed, $decision->isAllowed());
        self::assertSame($isAllowed ? null : DenialReason::AGE_RESTRICTED, $decision->reason);
        self::assertSame($isAllowed ? [] : ['min_age' => $titleAge], $decision->details);
    }

    #[Test]
    #[TestWith([UserRole::USER])]
    #[TestWith([UserRole::MODERATOR])]
    #[TestWith([UserRole::ADMIN])]
    public function no_role_lifts_the_age_restriction(UserRole $role): void
    {
        $viewer = $this->viewer(17, $role);

        $decision = (new AgeRatingRule)->evaluate($viewer, new TitleSubject(false, 18, false));

        self::assertSame(DenialReason::AGE_RESTRICTED, $decision->reason);
        self::assertSame(['min_age' => 18], $decision->details);
        self::assertSame(17, (new AgeRatingRule)->contributeCriteria($viewer, TitleVisibilityCriteria::permissive())->maxAgeRating);
    }

    #[Test]
    #[DataProvider('blockedTitles')]
    public function only_staff_sees_a_blocked_title(bool $isBlocked, UserRole $role, bool $isAllowed): void
    {
        $decision = (new BlockedTitleRule)->evaluate($this->viewer(role: $role), new TitleSubject($isBlocked, null, false));

        self::assertSame($isAllowed, $decision->isAllowed());
        self::assertSame($isAllowed ? null : DenialReason::TITLE_BLOCKED, $decision->reason);
        self::assertSame([], $decision->details);
    }

    #[Test]
    #[DataProvider('explicitTitles')]
    public function explicit_content_is_hidden_from_every_role_until_it_is_allowed(
        bool     $isSexuallyExplicit,
        bool     $explicitContentAllowed,
        UserRole $role,
        bool     $isAllowed,
    ): void {
        $viewer = $this->viewer(role: $role, explicitContentAllowed: $explicitContentAllowed);

        $decision = (new ExplicitContentRule)->evaluate($viewer, new TitleSubject(false, 18, $isSexuallyExplicit));

        self::assertSame($isAllowed, $decision->isAllowed());
        self::assertSame($isAllowed ? null : DenialReason::EXPLICIT_CONTENT_HIDDEN, $decision->reason);
        self::assertSame($isAllowed ? [] : ['min_age' => 18], $decision->details);
    }

    #[Test]
    public function an_administrator_viewer_sees_everything(): void
    {
        foreach (self::titles() as $title) {
            self::assertTrue($this->engine()->evaluate(Viewer::administrator(), $title)->isAllowed());
        }

        self::assertEquals(TitleVisibilityCriteria::permissive(), $this->criteria(Viewer::administrator()));
    }

    #[Test]
    public function the_evaluation_and_the_criteria_give_the_same_result(): void
    {
        $viewers = [Viewer::administrator()];

        foreach (self::VIEWER_AGES as $age) {
            foreach (UserRole::cases() as $role) {
                $viewers[] = $this->viewer($age, $role);
                $viewers[] = $this->viewer($age, $role, true);
            }
        }

        $results = [];

        foreach ($viewers as $viewer) {
            foreach (self::titles() as $title) {
                $isAllowed = $this->engine()->evaluate($viewer, $title)->isAllowed();
                $results[] = $isAllowed;

                self::assertSame($isAllowed, self::passes($title, $this->criteria($viewer)), json_encode([$viewer, $title], JSON_THROW_ON_ERROR));
            }
        }

        self::assertCount(888, $results);
        self::assertContains(true, $results);
        self::assertContains(false, $results);
    }

    #[Test]
    public function criteria_only_become_stricter(): void
    {
        $criteria = TitleVisibilityCriteria::permissive()
            ->withMaxAgeRating(12)
            ->withMaxAgeRating(16)
            ->withExcludeUnknownAgeRating()
            ->withExcludeBlocked()
            ->withExcludeSexuallyExplicitContent();

        self::assertSame(12, $criteria->maxAgeRating);
        self::assertTrue($criteria->excludeUnknownAgeRating);
        self::assertTrue($criteria->excludeBlocked);
        self::assertTrue($criteria->excludeSexuallyExplicitContent);
    }


    /**
     * @return iterable<TitleSubject>
     */
    private static function titles(): iterable
    {
        foreach (self::TITLE_AGES as $age) {
            foreach ([false, true] as $isBlocked) {
                foreach ([false, true] as $isSexuallyExplicit) {
                    yield new TitleSubject($isBlocked, $age, $isSexuallyExplicit);
                }
            }
        }
    }

    private static function passes(TitleSubject $title, TitleVisibilityCriteria $criteria): bool
    {
        return !($criteria->excludeBlocked && $title->isBlocked)
            && !($criteria->excludeSexuallyExplicitContent && $title->isSexuallyExplicit)
            && !($criteria->excludeUnknownAgeRating && $title->ageRating === null)
            && ($criteria->maxAgeRating === null || $title->ageRating === null || $title->ageRating <= $criteria->maxAgeRating);
    }

    private function viewer(
        ?int     $age = 30,
        UserRole $role = UserRole::USER,
        bool     $explicitContentAllowed = false,
    ): Viewer {
        return new Viewer(1, $age, $role, $explicitContentAllowed);
    }

    private function engine(): RestrictionEngine
    {
        return new RestrictionEngine($this->rules());
    }

    private function criteria(Viewer $viewer): TitleVisibilityCriteria
    {
        return (new TitleVisibilityCriteriaBuilder($this->rules()))->build($viewer);
    }

    private function rules(): array
    {
        return [new BlockedTitleRule, new ExplicitContentRule, new AgeRatingRule];
    }
}
