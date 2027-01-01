<?php

declare(strict_types=1);

namespace App\Application\Restrictions\Contracts;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Catalog\Exceptions\TitleNotFoundException;
use App\Application\Restrictions\Exceptions\TitleAccessDeniedException;
use App\Domain\Restrictions\Title\DTOs\TitleVisibilityCriteria;

interface TitleAccessCheckerContract
{
    /**
     * @throws TitleNotFoundException
     * @throws TitleAccessDeniedException
     */
    public function assertCanView(AuthenticatedUser $user, int $titleId): void;

    public function criteriaFor(AuthenticatedUser $user): TitleVisibilityCriteria;
}
