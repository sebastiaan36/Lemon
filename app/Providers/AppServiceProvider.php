<?php

namespace App\Providers;

use App\Livewire\CuratorPanel;
use App\Models\User;
use App\Services\BunnyStream;
use App\Support\FriendlyAdminErrors;
use App\Support\MediaResolver;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Awcodes\Curator\Facades\Curator;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(MediaResolver::class);
        $this->app->bind(BunnyStream::class, fn (): BunnyStream => BunnyStream::fromConfig());
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMediaUploads();
        $this->configureAuthorization();
        FriendlyAdminErrors::register();
    }

    /**
     * Only users who may enter the admin panel can preview concept (unpublished) content.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('view-concepts', fn (User $user): bool => $user->canAccessPanel(Filament::getPanel('admin')));
    }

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

    protected function configureMediaUploads(): void
    {
        // In kilobytes. Keep this at or below what the web server accepts, so FilePond
        // rejects an oversized file up front instead of a failed upload request.
        $maxSize = (int) config('app.media_max_upload_mb') * 1024;

        // Keep the original file name (slugged) for SEO; Media::creating makes it unique.
        Curator::maxSize($maxSize);
        Curator::preserveFilenames();

        CuratorPicker::configureUsing(
            fn (CuratorPicker $picker): CuratorPicker => $picker->maxSize($maxSize)->preserveFilenames(),
        );

        // Media browser modal with an image/video filter (overrides Curator's registration).
        Livewire::component('curator-panel', CuratorPanel::class);
    }
}
