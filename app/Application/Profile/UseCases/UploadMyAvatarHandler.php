<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Media\Contracts\ImageInspectorContract;
use App\Application\Media\DTOs\ImageDimensions;
use App\Application\Media\Enums\ImageVariant;
use App\Application\Media\Exceptions\ImageProcessingException;
use App\Application\Media\Exceptions\UnsupportedImageException;
use App\Application\Media\UseCases\StoreRemoteImageHandler;
use App\Application\Profile\DTOs\AvatarLimits;
use App\Application\Profile\DTOs\ProfileView;
use App\Application\Profile\DTOs\UserUpdate;
use App\Application\Profile\Events\UserProfileChanged;
use App\Application\Profile\Exceptions\InvalidAvatarDimensionsException;
use App\Application\Profile\Exceptions\UnprocessableAvatarException;
use App\Application\Profile\Services\AvatarRemover;
use App\Application\Profile\Services\ProfileUserUpdater;
use App\Application\Shared\Contracts\TransactionRunnerContract;
use App\Domain\Users\Entities\User;
use Illuminate\Support\Str;
use Throwable;

final readonly class UploadMyAvatarHandler
{
    public function __construct(
        private AvatarLimits              $limits,
        private ImageInspectorContract    $inspector,
        private StoreRemoteImageHandler   $images,
        private ProfileUserUpdater        $updater,
        private AvatarRemover             $avatars,
        private TransactionRunnerContract $transactions,
        private GetMyProfileHandler       $profile,
    ) {}

    public function handle(int $userId, string $contents): ProfileView
    {
        $this->assertAllowed($this->dimensions($contents));

        $avatarKey = $this->store($contents);
        $previousKey = $this->attach($userId, $avatarKey)->before->avatarKey;

        $this->transactions->afterCommit(static fn () => UserProfileChanged::dispatch($userId));

        if ($previousKey !== null) {
            $this->transactions->afterCommit(fn () => $this->avatars->remove($userId, $previousKey));
        }

        return $this->profile->refresh($userId);
    }


    private function dimensions(string $contents): ImageDimensions
    {
        try {
            return $this->inspector->dimensions($contents);
        } catch (UnsupportedImageException $exception) {
            throw new UnprocessableAvatarException($exception);
        }
    }

    private function assertAllowed(ImageDimensions $dimensions): void
    {
        if (!$this->limits->allows($dimensions->width, $dimensions->height)) {
            throw new InvalidAvatarDimensionsException($dimensions->width, $dimensions->height, $this->limits);
        }
    }

    private function store(string $contents): string
    {
        try {
            return $this->images->handle($contents, ImageVariant::Avatar, (string) Str::uuid7())->key;
        } catch (UnsupportedImageException|ImageProcessingException $exception) {
            throw new UnprocessableAvatarException($exception);
        }
    }

    private function attach(int $userId, string $avatarKey): UserUpdate
    {
        try {
            return $this->updater->update($userId, static fn (User $user): User => $user->changeAvatar($avatarKey));
        } catch (Throwable $exception) {
            $this->avatars->remove($userId, $avatarKey);

            throw $exception;
        }
    }
}
