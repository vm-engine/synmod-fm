<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::group([], function () {
    Route::livewire('/', 'fm::file-manager')->name('index')
        ->middleware('can-access:fm.manage');

    // Central's view of tenant files; the component answers 404 inside a tenant.
    Route::livewire('/tenants', 'fm::tenant-files')->name('tenants')
        ->middleware('can-access:fm.tenant.read');
});
