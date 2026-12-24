<?php

declare(strict_types=1);

namespace App\Application\Profile\Events;

use Illuminate\Foundation\Events\Dispatchable;

final readonly class UserPreferencesChanged
{
    use Dispatchable;


    public const string FIELD_TIMEZONE = 'timezone';
    public const string FIELD_THEME = 'theme';
    public const string FIELD_LANGUAGE = 'language';
    public const string FIELD_INTERFACE_TYPE = 'interface_type';


    public function __construct(
        public int   $userId,
        public array $changedFields,
    ) {}
}
