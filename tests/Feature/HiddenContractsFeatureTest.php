<?php

use App\Enums\Permission;
use Illuminate\Support\Facades\Route;

test('contract and financial record routes are not registered', function () {
    $hiddenPrefixes = [
        'v1/contracts',
        'api/v1/contracts',
        'v1/installments',
        'api/v1/installments',
        'v1/subscriptions',
        'api/v1/subscriptions',
        'v1/draws',
        'api/v1/draws',
        'v1/stats/contracts',
        'v1/contracts/{contract}/payments',
        'v1/financial-records',
        'api/v1/financial-records',
    ];

    $registered = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route) => $route->uri())
        ->filter(fn (string $uri) => collect($hiddenPrefixes)->contains(
            fn (string $prefix) => str_starts_with($uri, $prefix),
        ));

    expect($registered->all())->toBeEmpty();
});

test('contract and financial record permissions are not defined', function () {
    $hidden = array_filter(
        Permission::keys(),
        fn (string $name) => preg_match('/^(contracts|installments|payments|subscriptions|draws|financial_records)\./', $name) === 1,
    );

    expect($hidden)->toBeEmpty();
});
