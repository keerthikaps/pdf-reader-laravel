<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected $namespace = 'App\Http\Controllers';

    public function boot()
    {
        $this->routes(function () {
            Route::prefix('api')
                 ->namespace($this->namespace)
                 ->group(base_path('routes/api.php'));

            Route::namespace($this->namespace)
                 ->group(base_path('routes/web.php'));
        });
    }
}
