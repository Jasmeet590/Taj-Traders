<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Usage: @rupee($amount)  ->  ₹1,299.00
        Blade::directive('rupee', fn ($expr) => "<?php echo '₹' . number_format((float) ($expr), 2); ?>");
    }
}
