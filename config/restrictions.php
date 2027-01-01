<?php

use App\Domain\Restrictions\Title\Rules\AgeRatingRule;
use App\Domain\Restrictions\Title\Rules\BlockedTitleRule;
use App\Domain\Restrictions\Title\Rules\ExplicitContentRule;

return [
    'rules' => [
        BlockedTitleRule::CODE => BlockedTitleRule::class,
        ExplicitContentRule::CODE => ExplicitContentRule::class,
        AgeRatingRule::CODE => AgeRatingRule::class,
    ],
    'rule_states_cache_ttl' => (int) env('RESTRICTION_RULES_CACHE_TTL', 300),
];
