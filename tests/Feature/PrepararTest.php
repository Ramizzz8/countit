<?php

use App\Models\Regla;

it('deja la base lista y se puede repetir', function () {
    $this->artisan('countit:preparar')->assertSuccessful();
    $this->artisan('countit:preparar')->assertSuccessful();

    expect(Regla::whereNull('user_id')->count())->toBeGreaterThan(100);
});
