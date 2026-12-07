<?php

namespace App\Providers;

use App\Services\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        UploadedFile::macro('optimize', function (string $format = 'webp', ?int $quality = null, ?int $maxWidth = null) {
            /** @var UploadedFile $this */

            // not an image? give the file back untouched
            if (! str_starts_with((string) $this->getMimeType(), 'image/')) {
                return $this;
            }

            $result = app(ImageProcessor::class)->optimize(
                file_get_contents($this->getRealPath()),
                $format,
                $quality,
                $maxWidth
            );

            if (! $result) {
                return $this; // skipped type (svg, gif) or unreadable
            }

            [$bytes, $ext] = $result;

            $tmp = tempnam(sys_get_temp_dir(), 'img');
            file_put_contents($tmp, $bytes);
            register_shutdown_function(fn() => @unlink($tmp));

            $name = pathinfo($this->getClientOriginalName(), PATHINFO_FILENAME) . '.' . $ext;

            return new UploadedFile($tmp, $name, null, null, true);
        });
    }
}
