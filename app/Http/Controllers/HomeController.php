<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopId();
        $range = $request->string('range', 'this_month')->toString();

        switch ($range) {
            case 'today':
                $startDate = now()->startOfDay();
                $endDate = now()->endOfDay();
                break;
            case '7days':
                $startDate = now()->subDays(6)->startOfDay();
                $endDate = now()->endOfDay();
                break;
            case 'last_month':
                $startDate = now()->subMonthNoOverflow()->startOfMonth();
                $endDate = now()->subMonthNoOverflow()->endOfMonth();
                break;
            case 'custom':
                $startDate = $this->parseDateSafely($request->string('date_from')->toString())?->startOfDay()
                    ?? now()->startOfMonth();
                $endDate = $this->parseDateSafely($request->string('date_to')->toString())?->endOfDay()
                    ?? now()->endOfDay();
                break;
            case 'this_month':
            default:
                $range = 'this_month';
                $startDate = now()->startOfMonth();
                $endDate = now()->endOfMonth();
                break;
        }

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        // KPI tong quan (chi tinh don hang completed)
        $completedOrdersQuery = Order::where('shop_id', $shopId)
            ->where('status', 'completed')
            ->whereBetween('order_date', [$startDate, $endDate]);

        $orderCount = (int) (clone $completedOrdersQuery)->count();
        $revenue = (float) (clone $completedOrdersQuery)->sum('total_amount');
        $grossProfit = (float) (clone $completedOrdersQuery)->sum('total_profit');

        $totalExpenses = (float) Expense::where('shop_id', $shopId)
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $netProfit = $grossProfit - $totalExpenses;
        $grossMargin = $revenue > 0 ? ($grossProfit / $revenue) * 100 : 0;
        $profitMargin = $revenue > 0 ? ($netProfit / $revenue) * 100 : 0;

        // Du lieu bieu do theo ngay
        $orderDaily = Order::where('shop_id', $shopId)
            ->where('status', 'completed')
            ->whereBetween('order_date', [$startDate, $endDate])
            ->select(
                DB::raw('DATE(order_date) as day'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('SUM(total_profit) as gross_profit')
            )
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $expenseDaily = Expense::where('shop_id', $shopId)
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select(
                DB::raw('DATE(expense_date) as day'),
                DB::raw('SUM(amount) as total_expense')
            )
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $chartLabels = [];
        $chartRevenue = [];
        $chartGrossProfit = [];
        $chartNetProfit = [];

        $chartEnd = $endDate->copy();
        $chartTruncated = false;
        if ($startDate->diffInDays($chartEnd) > 61) {
            $chartStart = $chartEnd->copy()->subDays(30)->startOfDay();
            $chartTruncated = true;
        } else {
            $chartStart = $startDate->copy()->startOfDay();
        }

        foreach (CarbonPeriod::create($chartStart, $chartEnd) as $date) {
            $key = $date->toDateString();
            $rev = (float) ($orderDaily[$key]->revenue ?? 0);
            $gp = (float) ($orderDaily[$key]->gross_profit ?? 0);
            $exp = (float) ($expenseDaily[$key]->total_expense ?? 0);

            $chartLabels[] = $date->format('d/m');
            $chartRevenue[] = round($rev, 2);
            $chartGrossProfit[] = round($gp, 2);
            $chartNetProfit[] = round($gp - $exp, 2);
        }

        // Top 5 san pham ban chay trong ky (nhom theo product_id de khong tach dong khi doi ten SP)
        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.shop_id', $shopId)
            ->where('orders.status', 'completed')
            ->whereBetween('orders.order_date', [$startDate, $endDate])
            ->select(
                'order_items.product_id',
                DB::raw("MAX(COALESCE(order_items.product_name_snapshot, 'Sản phẩm đã xóa')) as product_name"),
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.subtotal_amount) as total_sales'),
                DB::raw('SUM(order_items.subtotal_profit) as total_profit')
            )
            ->groupBy('order_items.product_id')
            ->orderByDesc('total_profit')
            ->limit(5)
            ->get();

        // Don hang gan day
        $recentOrders = Order::where('shop_id', $shopId)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        // San pham sap het hang
        $lowStockProducts = Product::where('shop_id', $shopId)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->limit(6)
            ->get();

        return view('home', compact(
            'range',
            'startDate',
            'endDate',
            'orderCount',
            'revenue',
            'grossProfit',
            'grossMargin',
            'totalExpenses',
            'netProfit',
            'profitMargin',
            'chartTruncated',
            'chartLabels',
            'chartRevenue',
            'chartGrossProfit',
            'chartNetProfit',
            'topProducts',
            'recentOrders',
            'lowStockProducts'
        ));
    }

    private function parseDateSafely(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
