<?php
namespace App\Providers;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void {
        Paginator::useBootstrapFour();
        // Test ortamı yalnız *_test veritabanına bağlanabilir. 2026-10-16 olayında test temizliği canlı veritabanına gitti
        // (docs/OLAY-2026-10-16.md).
        if ($this->app->environment('testing') && !str_ends_with((string) config('database.connections.mysql.database'), '_test')) {
            throw new \RuntimeException('APP_ENV=testing iken DB_DATABASE *_test ile bitmeli (üretim veritabanı korunuyor).');
        }
    }
}
