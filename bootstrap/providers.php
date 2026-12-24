<?php

use App\Infrastructure\ServiceProviders\AppServiceProvider;
use App\Infrastructure\ServiceProviders\AuthServiceProvider;
use App\Infrastructure\ServiceProviders\HorizonServiceProvider;
use App\Infrastructure\ServiceProviders\ImportServiceProvider;
use App\Infrastructure\ServiceProviders\ProfileServiceProvider;
use App\Infrastructure\ServiceProviders\ShikimoriServiceProvider;

return [
    ShikimoriServiceProvider::class,
    ImportServiceProvider::class,
    AppServiceProvider::class,
    AuthServiceProvider::class,
    ProfileServiceProvider::class,
    HorizonServiceProvider::class,
];
