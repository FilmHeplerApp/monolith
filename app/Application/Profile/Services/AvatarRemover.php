<?php

declare(strict_types=1);

namespace App\Application\Profile\Services;

use App\Application\Media\Contracts\ImageStorageContract;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class AvatarRemover
{
    public function __construct(private ImageStorageContract $storage) {}

    public function remove(int $userId, string $avatarKey): void
    {
        try {
            $this->storage->delete($avatarKey);
        } catch (Throwable $exception) {
            Log::warning('Failed to delete an avatar object.', [
                'user_id' => $userId,
                'avatar_key' => $avatarKey,
                'exception' => $exception::class,
            ]);
        }
    }
}
