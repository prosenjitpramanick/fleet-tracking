<?php

namespace App\Providers;

use Aws\S3\S3Client;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(S3Client::class, function () {
            $s3Config = config('filesystems.disks.s3', []);

            $clientConfig = [
                'version' => 'latest',
                'region' => ($s3Config['region'] ?? null) ?: 'us-east-1',
                'credentials' => [
                    'key' => (string) ($s3Config['key'] ?? ''),
                    'secret' => (string) ($s3Config['secret'] ?? ''),
                ],
                'use_path_style_endpoint' => (bool) ($s3Config['use_path_style_endpoint'] ?? false),
            ];

            if (! empty($s3Config['endpoint'])) {
                $clientConfig['endpoint'] = $s3Config['endpoint'];
            }

            return new S3Client($clientConfig);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
