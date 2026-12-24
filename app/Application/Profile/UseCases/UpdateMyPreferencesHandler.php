<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Profile\DTOs\PreferencesView;
use App\Application\Profile\DTOs\UpdatePreferencesCommand;
use App\Application\Profile\Events\UserPreferencesChanged;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Users\Entities\UserPreference;
use App\Domain\Users\Exceptions\UserNotFoundException;
use App\Domain\Users\Policies\TimezonePolicy;
use App\Domain\Users\Repositories\UserPreferenceRepository;
use App\Domain\Users\ValueObjects\UserPreference\Timezone;

final readonly class UpdateMyPreferencesHandler
{
    public function __construct(
        private UserPreferenceRepository  $preferences,
        private TimezonePolicy            $timezonePolicy,
        private TransactionRunnerContract $transactions,
    ) {}

    public function handle(UpdatePreferencesCommand $command): PreferencesView
    {
        return $this->transactions->run(function () use ($command): PreferencesView {
            $userId = $command->userId;
            $before = $this->preferences->findByUserIdForUpdate($userId) ?? $this->createDefault($userId);
            $after = $this->apply($before, $command);
            $changedFields = self::changedFields($before, $after);

            if ($changedFields !== []) {
                $after = $this->preferences->save($after);
                $this->transactions->afterCommit(static fn () => UserPreferencesChanged::dispatch($userId, $changedFields));
            }

            return PreferencesView::fromPreference($after);
        });
    }


    private function createDefault(int $userId): UserPreference
    {
        $this->preferences->createIfMissing(UserPreference::createDefault($userId, $this->timezonePolicy));

        return $this->preferences->findByUserIdForUpdate($userId) ?? throw UserNotFoundException::byId($userId);
    }

    private function apply(UserPreference $preference, UpdatePreferencesCommand $command): UserPreference
    {
        if ($command->timezone !== null && $command->timezone !== $preference->timezone->getValue()) {
            $preference = $preference->changeTimezone(Timezone::createFromString($command->timezone), $this->timezonePolicy);
        }

        if ($command->theme !== null) {
            $preference = $preference->changeTheme($command->theme);
        }

        if ($command->language !== null) {
            $preference = $preference->changeLanguage($command->language);
        }

        if ($command->interfaceType !== null) {
            $preference = $preference->changeInterfaceType($command->interfaceType);
        }

        return $preference;
    }

    private static function changedFields(UserPreference $before, UserPreference $after): array
    {
        return array_keys(array_filter([
            UserPreferencesChanged::FIELD_TIMEZONE => $before->timezone->getValue() !== $after->timezone->getValue(),
            UserPreferencesChanged::FIELD_THEME => $before->theme !== $after->theme,
            UserPreferencesChanged::FIELD_LANGUAGE => $before->language !== $after->language,
            UserPreferencesChanged::FIELD_INTERFACE_TYPE => $before->interfaceType !== $after->interfaceType,
        ]));
    }
}
