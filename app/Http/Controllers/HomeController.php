<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\ProfitCalculatorService;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __construct(private readonly ProfitCalculatorService $profitService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopId();
        $range = $this->queryString($request, 'range', 'this_month');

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
                $startDate = $this->parseStrictDate($this->queryString($request, 'date_from'))?->startOfDay()
                    ?? now()->startOfMonth();
                $endDate = $this->parseStrictDate($this->queryString($request, 'date_to'))?->endOfDay()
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

        $summary = $this->profitService->calculatePeriodSummary($shopId, $startDate, $endDate);

        $orderCount = $summary['order_count'];
        $grossSales = $summary['gross_sales'];
        $totalDiscount = $summary['total_discount'];
        $totalRefund = $summary['total_refund'];
        $revenue = $summary['net_revenue'];
        $cogs = $summary['cogs'];
        $orderFees = $summary['order_fees'];
        $grossProfit = $summary['gross_profit'];
        $totalExpenses = $summary['allocated_expenses'];
        $netProfit = $summary['net_profit'];
        $grossMargin = $summary['gross_margin'];
        $profitMargin = $summary['net_margin'];

        // Du lieu bieu do theo ngay (dung doanh thu thuan & chi tinh trang thai REPORTABLE_STATUSES)
        $orderDaily = Order::where('shop_id', $shopId)
            ->whereIn('status', Order::REPORTABLE_STATUSES)
            ->whereBetween('order_date', [$startDate, $endDate])
            ->select(
                DB::raw('DATE(order_date) as day'),
                DB::raw('SUM(net_revenue) as revenue'),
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

        // Top 5 san pham ban chay trong ky (tinh tren so luong thuc ban = quantity - returned_quantity)
        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.shop_id', $shopId)
            ->whereIn('orders.status', Order::REPORTABLE_STATUSES)
            ->whereBetween('orders.order_date', [$startDate, $endDate])
            ->select(
                'order_items.product_id',
                DB::raw("MAX(COALESCE(order_items.product_name_snapshot, 'Sản phẩm đã xóa')) as product_name"),
                DB::raw('SUM(order_items.quantity - order_items.returned_quantity) as total_qty'),
                DB::raw('SUM((order_items.quantity - order_items.returned_quantity) * order_items.unit_selling_price) as total_sales'),
                DB::raw('SUM((order_items.quantity - order_items.returned_quantity) * (order_items.unit_selling_price - order_items.unit_cost_price)) as total_profit')
            )
            ->groupBy('order_items.product_id')
            ->havingRaw('SUM(order_items.quantity - order_items.returned_quantity) > 0')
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
            'grossSales',
            'totalDiscount',
            'totalRefund',
            'revenue',
            'cogs',
            'orderFees',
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
}
