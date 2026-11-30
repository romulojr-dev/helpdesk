<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// The host ends TLS at its proxy and forwards plain HTTP to the app.
it('builds secure addresses behind a proxy that ends TLS', function () {
    $this->get('/', ['X-Forwarded-Proto' => 'https'])->assertOk();

    expect(request()->isSecure())->toBeTrue()
        ->and(route('login'))->toStartWith('https://');
});
