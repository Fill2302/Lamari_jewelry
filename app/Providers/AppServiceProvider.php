<?php

namespace App\Providers;

use App\Services\DiscountService;
use App\Services\MediaOptimizer;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(DiscountService::class, fn () => new DiscountService);
        $this->app->singleton(MediaOptimizer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('virtual-try-on-submissions', function (Request $request) {
            if (! config('services.virtual_try_on.rate_limit_enabled')) {
                return Limit::none();
            }

            $limit = max(1, (int) config('services.virtual_try_on.rate_limit_per_hour', 3));

            return Limit::perHour($limit)
                ->by($request->ip())
                ->response(fn () => response()->json([
                    'message' => "Ви вже використали {$limit} примірки за останню годину. Спробуйте знову трохи пізніше.",
                ], 429));
        });

        FileUpload::configureUsing(function (FileUpload $upload): void {
            $upload->saveUploadedFileUsing(function (BaseFileUpload $component, TemporaryUploadedFile $file): ?string {
                $optimizer = app(MediaOptimizer::class);

                if (! $optimizer->supports($file)) {
                    return $component->saveUploadedFile($file);
                }

                try {
                    return $optimizer->optimizeAndStore(
                        $file,
                        $component->getDiskName(),
                        $component->getDirectory(),
                        $component->getVisibility(),
                    );
                } catch (Throwable $exception) {
                    report($exception);

                    throw ValidationException::withMessages([
                        $component->getStatePath() => $exception->getMessage(),
                    ]);
                } finally {
                    $file->delete();
                }
            });
        });
    }
}
