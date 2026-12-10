<?php

namespace App\Providers;

use App\Models\StaffInvitation;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentStudio::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Bind {studio} on every route, not only where the controller asks for it,
        // so SetCurrentStudio always receives a model.
        Route::model('studio', Studio::class);

        // Invitees aren't in the studio yet, so there's no current studio to scope by.
        // The signed link is what grants access to the invitation.
        Route::bind('invitation', fn (string $id): StaffInvitation => StaffInvitation::withoutGlobalScopes()->findOrFail($id));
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
