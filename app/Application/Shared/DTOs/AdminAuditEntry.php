<?php

declare(strict_types=1);

namespace App\Application\Shared\DTOs;

use App\Application\Shared\Enums\AdminAuditTargetType;
use InvalidArgumentException;

final readonly class AdminAuditEntry
{
    public const int ACTION_MAX_LENGTH = 64;
    public const int TARGET_ID_MAX_LENGTH = 64;
    public const int IP_ADDRESS_MAX_LENGTH = 45;
    public const int REQUEST_ID_MAX_LENGTH = 64;


    private const string ACTION_FIELD = 'Action';
    private const string TARGET_ID_FIELD = 'Target id';
    private const string IP_ADDRESS_FIELD = 'IP address';
    private const string REQUEST_ID_FIELD = 'Request id';
    private const string INVALID_LENGTH_MESSAGE = '%s must contain from 1 to %d characters.';


    public function __construct(
        public ?int                 $actorUserId,
        public string               $action,
        public AdminAuditTargetType $targetType,
        public string               $targetId,
        public array                $payload,
        public ?string              $ipAddress = null,
        public ?string              $requestId = null,
    ) {
        self::assertLength(self::ACTION_FIELD, $action, self::ACTION_MAX_LENGTH);
        self::assertLength(self::TARGET_ID_FIELD, $targetId, self::TARGET_ID_MAX_LENGTH);

        if ($ipAddress !== null) {
            self::assertLength(self::IP_ADDRESS_FIELD, $ipAddress, self::IP_ADDRESS_MAX_LENGTH);
        }

        if ($requestId !== null) {
            self::assertLength(self::REQUEST_ID_FIELD, $requestId, self::REQUEST_ID_MAX_LENGTH);
        }
    }


    private static function assertLength(
        string $name,
        string $value,
        int    $maxLength,
    ): void {
        if ($value === '' || mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException(sprintf(self::INVALID_LENGTH_MESSAGE, $name, $maxLength));
        }
    }
}
