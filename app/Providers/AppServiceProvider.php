<?php

namespace App\Providers;

use App\Services\Assignment\LeastBusyAssigner;
use App\Services\Assignment\RoundRobinAssigner;
use App\Services\Assignment\TicketAssigner;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Sentry records the path of outgoing requests, and a webhook's path is
        // its secret. Set here, before Sentry reads these while booting.
        config([
            'sentry.breadcrumbs.http_client_requests' => false,
            'sentry.tracing.http_client_requests' => false,
        ]);

        $this->app->bind(TicketAssigner::class, function (): TicketAssigner {
            $name = config()->string('helpdesk.assigner');

            return $this->app->make(match ($name) {
                'least_busy' => LeastBusyAssigner::class,
                'round_robin' => RoundRobinAssigner::class,
                default => throw new InvalidArgumentException("Unknown ticket assigner [{$name}]."),
            });
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->protectDemoAccountsFromPasskeys();
        $this->configureApiRateLimits();
    }

    /**
     * Sixty requests a minute for each API user. Asking for a token is held much
     * tighter, by account and by client, because it takes a password.
     */
    protected function configureApiRateLimits(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by((string) ($request->user()->id ?? $request->ip())));

        RateLimiter::for('api-tokens', function (Request $request): array {
            $email = $request->input('email');
            $account = Str::transliterate(Str::lower(is_string($email) ? $email : ''));

            return [
                Limit::perMinute(5)->by("account:{$account}|{$request->ip()}"),
                Limit::perMinute(20)->by("client:{$request->ip()}"),
            ];
        });
    }

    /**
     * A passkey added to a shared demo account would give one visitor a login to it.
     */
    protected function protectDemoAccountsFromPasskeys(): void
    {
        Passkeys::passkeyModel()::creating(function (Passkey $passkey): void {
            if (auth()->user()?->is_demo) {
                throw new AuthorizationException(__('Demo accounts cannot be changed.'));
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
