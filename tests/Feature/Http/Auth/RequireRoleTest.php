<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use App\Domain\Users\Enums\User\UserRole;
use App\Infrastructure\Persistence\Eloquent\Models\User as UserModel;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;

final class RequireRoleTest extends AuthApiTestCase
{
    #[Test]
    public function a_user_is_forbidden(): void
    {
        $this->assertApiError($this->actingAsUser(role: UserRole::USER)->getJson('/api/v1/testing/admin-only'), 403, 'FORBIDDEN');
    }

    #[Test]
    public function an_admin_is_allowed(): void
    {
        $this->actingAsUser(role: UserRole::ADMIN)->getJson('/api/v1/testing/admin-only')->assertOk();
    }

    #[Test]
    public function a_role_change_applies_to_the_same_token_at_once(): void
    {
        $user = $this->createUser(role: UserRole::ADMIN);
        $this->actingAsUser($user)->getJson('/api/v1/testing/admin-only')->assertOk();

        UserModel::query()->whereKey($user->id)->update([UserModel::FIELD_ROLE => UserRole::USER->value]);

        $this->assertApiError($this->getJson('/api/v1/testing/admin-only'), 403, 'FORBIDDEN');
    }

    #[Test]
    public function the_admin_group_allows_moderators(): void
    {
        $this->actingAsUser(role: UserRole::MODERATOR)->getJson('/api/v1/admin/testing/ping')->assertOk();
    }

    #[Test]
    public function a_role_check_without_authentication_is_unauthenticated(): void
    {
        Route::middleware(['api', 'role:admin'])->get('/api/v1/testing/role-only', static fn () => ['data' => 'ok']);

        $this->assertApiError($this->getJson('/api/v1/testing/role-only'), 401, 'UNAUTHENTICATED');
    }


    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth.jwt', 'role:admin'])
            ->get('/api/v1/testing/admin-only', static fn () => ['data' => 'ok']);
        Route::middleware(['api', 'admin'])
            ->get('/api/v1/admin/testing/ping', static fn () => ['data' => 'ok']);
    }
}
