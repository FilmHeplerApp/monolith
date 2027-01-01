<?php

declare(strict_types=1);

namespace App\Infrastructure\ServiceProviders;

use App\Application\Restrictions\Contracts\RestrictionCheckerContract;
use App\Application\Restrictions\Contracts\RestrictionRuleRepositoryContract;
use App\Application\Restrictions\Contracts\RestrictionRuleStateRepositoryContract;
use App\Application\Restrictions\Contracts\TitleAccessCheckerContract;
use App\Application\Restrictions\Contracts\TitleRestrictionRepositoryContract;
use App\Application\Restrictions\DTOs\ActiveRestrictionRules;
use App\Application\Restrictions\Services\ActiveRestrictionRulesFactory;
use App\Application\Restrictions\Services\RestrictionChecker;
use App\Application\Restrictions\Services\RestrictionRuleRegistry;
use App\Application\Restrictions\Services\TitleAccessChecker;
use App\Domain\Restrictions\Contracts\RestrictionRuleContract;
use App\Domain\Restrictions\Services\RestrictionEngine;
use App\Domain\Restrictions\Title\Services\TitleVisibilityCriteriaBuilder;
use App\Infrastructure\Persistence\Eloquent\Repositories\Restrictions\EloquentRestrictionRuleRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\Restrictions\EloquentTitleRestrictionRepository;
use App\Infrastructure\Restrictions\CachedRestrictionRuleStateRepository;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Mappings\RestrictionExceptionMapping;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class RestrictionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerRules();

        $this->app->bind(TitleRestrictionRepositoryContract::class, EloquentTitleRestrictionRepository::class);
        $this->app->bind(RestrictionCheckerContract::class, RestrictionChecker::class);
        $this->app->bind(TitleAccessCheckerContract::class, TitleAccessChecker::class);
        $this->app->tag([RestrictionExceptionMapping::class], ApiExceptionMapping::TAG);
    }


    private function registerRules(): void
    {
        $this->app->bind(RestrictionRuleRepositoryContract::class, EloquentRestrictionRuleRepository::class);
        $this->app->bind(RestrictionRuleStateRepositoryContract::class, static fn (Application $app): CachedRestrictionRuleStateRepository => new CachedRestrictionRuleStateRepository(
            $app->make(Repository::class),
            $app->make(RestrictionRuleRepositoryContract::class),
            (int) config('restrictions.rule_states_cache_ttl'),
        ));
        $this->app->singleton(RestrictionRuleRegistry::class, static fn (Application $app): RestrictionRuleRegistry => new RestrictionRuleRegistry(
            array_map(static fn (string $rule): RestrictionRuleContract => $app->make($rule), (array) config('restrictions.rules')),
        ));
        $this->app->scoped(ActiveRestrictionRules::class, static fn (Application $app): ActiveRestrictionRules => $app->make(ActiveRestrictionRulesFactory::class)->create());
        $this->app->scoped(RestrictionEngine::class, static fn (Application $app): RestrictionEngine => new RestrictionEngine(
            $app->make(ActiveRestrictionRules::class)->rules,
        ));
        $this->app->scoped(TitleVisibilityCriteriaBuilder::class, static fn (Application $app): TitleVisibilityCriteriaBuilder => new TitleVisibilityCriteriaBuilder(
            $app->make(ActiveRestrictionRules::class)->rules,
        ));
    }
}
