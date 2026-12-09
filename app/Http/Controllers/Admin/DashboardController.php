<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $ordersByStatus = Order::query()
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $todaySales = Order::query()
            ->where('status', OrderStatus::Entregado->value)
            ->whereDate('updated_at', today())
            ->sum('total');

        return view('dashboards.administrador', [
            'ordersByStatus' => $ordersByStatus,
            'orderStatuses' => OrderStatus::cases(),
            'todaySales' => number_format((float) $todaySales, 2, '.', ''),
        ]);
    }
}
