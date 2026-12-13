<?php

use App\Enums\Permission;
use Illuminate\Support\Facades\Route;

test('contract, financial record, and account routes are not registered', function () {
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
        'v1/accounts',
        'api/v1/accounts',
        'v1/account-draw-locks',
        'v1/export/registrations',
        'v1/export/cancellations',
        'v1/preview/registrations',
        'v1/preview/cancellations',
        'v1/import',
    ];

    $registered = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route) => $route->uri())
        ->filter(fn (string $uri) => $uri === 'import' || collect($hiddenPrefixes)->contains(
            fn (string $prefix) => str_starts_with($uri, $prefix),
        ));

    expect($registered->all())->toBeEmpty();
});

test('contract, financial record, and account permissions are not defined', function () {
    $hidden = array_filter(
        Permission::keys(),
        fn (string $name) => preg_match('/^(contracts|installments|payments|subscriptions|draws|financial_records|accounts|account_draw_locks)\./', $name) === 1,
    );

    expect($hidden)->toBeEmpty();
});
