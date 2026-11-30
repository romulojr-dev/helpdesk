<?php

namespace App\Providers;

use App\Services\Assignment\LeastBusyAssigner;
use App\Services\Assignment\RoundRobinAssigner;
use App\Services\Assignment\TicketAssigner;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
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
