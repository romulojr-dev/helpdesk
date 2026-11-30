<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;

uses(RefreshDatabase::class);

/**
 * "GET /api/v1/tickets/{}", so parameter names do not matter.
 */
function operation(string $method, string $path): string
{
    return strtoupper($method).' /'.preg_replace('/\{[^}]+\}/', '{}', ltrim($path, '/'));
}

// The pages are generated and committed, so this fails when a route changes without them.
it('documents every API route and nothing else', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/'))
        ->map(fn ($route) => operation($route->methods()[0], $route->uri()));

    $documented = collect(Yaml::parseFile(public_path('docs/openapi.yaml'))['paths'])
        ->flatMap(fn (array $operations, string $path) => collect(array_keys($operations))
            // Parameters shared by a path's operations are listed beside them.
            ->reject(fn (string $key) => $key === 'parameters')
            ->map(fn (string $method) => operation($method, $path)));

    expect($documented->sort()->values()->all())->toBe($routes->sort()->values()->all());
});

it('links to the documentation from the front page', function () {
    $this->get('/')->assertOk()->assertSee('href="'.url('docs').'"', false);
});

it('links to the documentation from the signed-in header', function () {
    $this->actingAs(User::factory()->agent()->create())->get(route('inbox'))
        ->assertSee('href="'.url('docs').'"', false);
});
