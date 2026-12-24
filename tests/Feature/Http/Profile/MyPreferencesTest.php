<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use App\Application\Profile\Events\UserPreferencesChanged;
use App\Domain\Users\Entities\UserPreference;
use App\Domain\Users\Repositories\UserPreferenceRepository;
use App\Infrastructure\Persistence\Eloquent\Models\UserPreference as UserPreferenceModel;
use Illuminate\Support\Facades\Event;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class MyPreferencesTest extends ProfileApiTestCase
{
    public static function changedPreferences(): iterable
    {
        yield 'theme' => [['theme' => 'light']];
        yield 'language' => [['language' => 'ru']];
        yield 'interface type' => [['interface_type' => 'swipe']];
        yield 'all fields' => [['timezone' => 'Europe/Kyiv', 'theme' => 'light', 'language' => 'ru', 'interface_type' => 'swipe']];
    }

    public static function invalidBodies(): iterable
    {
        yield 'empty body' => [[], ['timezone', 'theme', 'language', 'interface_type']];
        yield 'outdated timezone' => [['timezone' => 'Europe/Kiev'], ['timezone']];
        yield 'unknown timezone' => [['timezone' => '+03:00'], ['timezone']];
        yield 'unknown theme' => [['theme' => 'blue'], ['theme']];
        yield 'unknown language' => [['language' => 'de'], ['language']];
        yield 'unknown interface type' => [['interface_type' => 'grid'], ['interface_type']];
        yield 'null value' => [['theme' => null, 'language' => 'en'], ['theme']];
    }

    #[Test]
    public function a_user_without_stored_preferences_gets_the_defaults(): void
    {
        $this->signIn();

        $this->getJson(route('profile.preferences.show'))->assertOk()->assertExactJson(['data' => [
            'timezone' => 'Europe/Moscow',
            'theme' => 'system',
            'language' => 'ru',
            'interface_type' => 'swipe',
        ]]);

        self::assertSame(0, UserPreferenceModel::query()->count());
    }

    #[Test]
    public function the_first_change_creates_preferences_from_the_defaults(): void
    {
        $this->signIn();

        $this->patchJson(route('profile.preferences.update'), ['timezone' => 'Europe/Kyiv'])->assertOk()->assertExactJson(['data' => [
            'timezone' => 'Europe/Kyiv',
            'theme' => 'system',
            'language' => 'ru',
            'interface_type' => 'swipe',
        ]]);

        self::assertSame(1, UserPreferenceModel::query()->count());
    }

    #[Test]
    public function it_changes_only_the_given_fields_and_refreshes_the_profile(): void
    {
        $user = $this->signIn();
        $this->storePreferences($user);
        $this->getJson(route('profile.show'))->assertOk()->assertJsonPath('data.preferences.theme', 'dark');

        $this->patchJson(route('profile.preferences.update'), ['theme' => 'light', 'interface_type' => 'swipe'])
            ->assertOk()
            ->assertJsonPath('data', ['timezone' => 'Europe/Moscow', 'theme' => 'light', 'language' => 'en', 'interface_type' => 'swipe']);

        $this->getJson(route('profile.show'))->assertOk()->assertJsonPath('data.preferences.theme', 'light');
    }

    #[Test]
    public function an_unchanged_outdated_timezone_does_not_block_other_changes(): void
    {
        $user = $this->signIn();
        $this->storePreferences($user, 'Europe/Kiev');

        $this->patchJson(route('profile.preferences.update'), ['timezone' => 'Europe/Kiev', 'theme' => 'light'])
            ->assertOk()
            ->assertJsonPath('data.timezone', 'Europe/Kiev')
            ->assertJsonPath('data.theme', 'light');
    }

    #[Test]
    public function two_first_changes_at_once_keep_both_values(): void
    {
        $user = $this->signIn();
        $inner = $this->app->make(UserPreferenceRepository::class);
        $repository = Mockery::mock(UserPreferenceRepository::class);
        $repository->shouldReceive('findByUserId')->andReturnUsing($inner->findByUserId(...));
        $repository->shouldReceive('findByUserIdForUpdate')->andReturnUsing($inner->findByUserIdForUpdate(...));
        $repository->shouldReceive('save')->andReturnUsing($inner->save(...));
        $repository->shouldReceive('createIfMissing')->once()->andReturnUsing(function (UserPreference $preference) use ($inner, $user): void {
            $this->storePreferences($user);
            $inner->createIfMissing($preference);
        });
        $this->app->instance(UserPreferenceRepository::class, $repository);

        $this->patchJson(route('profile.preferences.update'), ['timezone' => 'Europe/Kyiv'])
            ->assertOk()
            ->assertJsonPath('data', ['timezone' => 'Europe/Kyiv', 'theme' => 'dark', 'language' => 'en', 'interface_type' => 'list']);
    }

    #[Test]
    public function the_event_lists_only_changed_fields(): void
    {
        Event::fake([UserPreferencesChanged::class]);
        $user = $this->signIn();
        $this->storePreferences($user);

        $this->patchJson(route('profile.preferences.update'), ['theme' => 'dark'])->assertOk();
        Event::assertNotDispatched(UserPreferencesChanged::class);

        $this->patchJson(route('profile.preferences.update'), ['theme' => 'dark', 'timezone' => 'Europe/Kyiv'])->assertOk();
        Event::assertDispatched(
            UserPreferencesChanged::class,
            static fn (UserPreferencesChanged $event): bool => $event->userId === $user->id && $event->changedFields === ['timezone'],
        );
    }

    #[Test]
    #[DataProvider('changedPreferences')]
    public function the_event_names_every_changed_field(array $changes): void
    {
        Event::fake([UserPreferencesChanged::class]);
        $this->storePreferences($this->signIn());

        $this->patchJson(route('profile.preferences.update'), $changes)->assertOk();

        Event::assertDispatchedTimes(UserPreferencesChanged::class, 1);
        Event::assertDispatched(
            UserPreferencesChanged::class,
            static fn (UserPreferencesChanged $event): bool => $event->changedFields === array_keys($changes),
        );
    }

    #[Test]
    #[DataProvider('invalidBodies')]
    public function it_rejects_an_invalid_body(array $body, array $fields): void
    {
        $this->signIn();

        $response = $this->assertApiError($this->patchJson(route('profile.preferences.update'), $body), 422, 'VALIDATION_FAILED');

        self::assertSame($fields, array_keys($response->json('error.details.fields')));
    }
}
