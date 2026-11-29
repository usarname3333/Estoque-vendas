<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): View
    {
        $today = $reports->summary(now()->startOfDay(), now()->endOfDay());
        $month = $reports->summary(now()->startOfMonth(), now()->endOfMonth());

        $series7 = $reports->salesSeries(now()->subDays(6)->startOfDay(), now()->endOfDay());
        $series30 = $reports->salesSeries(now()->subDays(29)->startOfDay(), now()->endOfDay());

        $salesQuery = Sale::query()->with('user')->latest('sold_at')->latest('id');

        if (! $request->user()->isAdmin()) {
            $salesQuery->where('user_id', $request->user()->id);
        }

        return view('dashboard', [
            'activeProducts' => Product::active()->count(),
            'lowCount' => Product::active()->lowStock()->count(),
            'outCount' => Product::active()->outOfStock()->count(),
            'stockValue' => $reports->stockValue(),
            'today' => $today,
            'month' => $month,
            'chart7' => ['labels' => $series7->pluck('label'), 'values' => $series7->pluck('total')->map(fn ($v) => (float) $v)],
            'chart30' => ['labels' => $series30->pluck('label'), 'values' => $series30->pluck('total')->map(fn ($v) => (float) $v)],
            'topProducts' => $reports->productRanking(now()->startOfMonth(), now()->endOfMonth(), 'qty', 'desc', 5),
            'critical' => Product::active()->critical()->orderBy('stock_quantity')->limit(6)->get(),
            'latestSales' => $salesQuery->limit(6)->get(),
            'latestMovements' => StockMovement::with(['product', 'user'])->latest('created_at')->latest('id')->limit(6)->get(),
        ]);
    }
}
