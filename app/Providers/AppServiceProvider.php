<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Autorização no servidor (aplicada nas rotas com o middleware "can:" e nos controllers).
        // Administrador: tudo. Operador: consulta, entradas e vendas.
        foreach ([
            'manage-catalog',   // criar/editar produtos, categorias e fornecedores
            'manage-users',
            'manage-settings',
            'adjust-stock',     // ajustes manuais de estoque
            'cancel-sale',
            'cancel-purchase',
            'view-reports',
            'view-audit',
        ] as $ability) {
            Gate::define($ability, fn (User $user) => $user->active && $user->isAdmin());
        }

        Gate::define('sell', fn (User $user) => $user->active);
        Gate::define('receive-stock', fn (User $user) => $user->active);

        Blade::directive('brl', fn (string $expr) => "<?php echo e(\\" . Money::class . "::brl({$expr})); ?>");
        Blade::directive('qty', fn (string $expr) => "<?php echo e(\\" . Money::class . "::qty({$expr})); ?>");

        // Contador de alertas na barra superior.
        View::composer('layouts.panel', function ($view) {
            $count = Schema::hasTable('products')
                ? Product::query()->active()->critical()->count()
                : 0;

            $view->with('alertCount', $count);
        });
    }
}
