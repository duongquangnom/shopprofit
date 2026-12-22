<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use Carbon\CarbonInterface;

class ProfitCalculatorService
{
    /**
     * Cong thuc chuan ShopProfit:
     * - Doanh thu thuan = Tong tien ban hang - Giam gia - Hoan tien
     * - Gia von hang ban (COGS) = Tong gia von - Gia von hang hoan nhap lai kho
     * - Loi nhuan = Doanh thu thuan - Gia von hang ban - Chi phi phan bo (phi san + phi ship + chi phi van hanh)
     */
    public function calculateOrderMetrics(
        float $subtotalAmount,
        float $discountAmount,
        float $refundAmount,
        float $totalCost,
        float $returnedCost,
        float $platformFee,
        float $shippingFee
    ): array {
        $totalAmount = round(max(0, $subtotalAmount - $discountAmount), 2);
        $netRevenue = round(max(0, $subtotalAmount - $discountAmount - $refundAmount), 2);
        $netCost = round(max(0, $totalCost - $returnedCost), 2);
        $sellingFees = round($platformFee + $shippingFee, 2);
        $profit = round($netRevenue - $netCost - $sellingFees, 2);

        return [
            'total_amount' => $totalAmount,
            'net_revenue' => $netRevenue,
            'net_cost' => $netCost,
            'selling_fees' => $sellingFees,
            'total_profit' => $profit,
        ];
    }

    public function calculatePeriodSummary(int $shopId, CarbonInterface $startDate, CarbonInterface $endDate): array
    {
        // Chi tong hop truc tiep tu bang orders (moi don 1 dong) => khong bao gio tinh trung doanh thu.
        // Loai bo hoan toan don 'pending' (chua hoan thanh) va 'cancelled' (da huy).
        $row = Order::where('shop_id', $shopId)
            ->whereIn('status', Order::REPORTABLE_STATUSES)
            ->whereBetween('order_date', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as order_count,
                COALESCE(SUM(subtotal_amount), 0) as gross_sales,
                COALESCE(SUM(discount_amount), 0) as total_discount,
                COALESCE(SUM(refund_amount), 0) as total_refund,
                COALESCE(SUM(net_revenue), 0) as net_revenue,
                COALESCE(SUM(total_cost), 0) as total_cost,
                COALESCE(SUM(returned_cost), 0) as returned_cost,
                COALESCE(SUM(platform_fee + shipping_fee), 0) as order_fees,
                COALESCE(SUM(total_profit), 0) as gross_profit
            ')
            ->first();

        $allocatedExpenses = (float) Expense::where('shop_id', $shopId)
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $grossSales = round((float) ($row->gross_sales ?? 0), 2);
        $totalDiscount = round((float) ($row->total_discount ?? 0), 2);
        $totalRefund = round((float) ($row->total_refund ?? 0), 2);
        $netRevenue = round((float) ($row->net_revenue ?? 0), 2);
        $cogs = round(max(0, (float) ($row->total_cost ?? 0) - (float) ($row->returned_cost ?? 0)), 2);
        $orderFees = round((float) ($row->order_fees ?? 0), 2);
        $grossProfit = round((float) ($row->gross_profit ?? 0), 2);
        $netProfit = round($netRevenue - $cogs - $orderFees - $allocatedExpenses, 2);

        $grossMargin = $netRevenue > 0 ? ($grossProfit / $netRevenue) * 100 : 0.0;
        $netMargin = $netRevenue > 0 ? ($netProfit / $netRevenue) * 100 : 0.0;

        return [
            'order_count' => (int) ($row->order_count ?? 0),
            'gross_sales' => $grossSales,
            'total_discount' => $totalDiscount,
            'total_refund' => $totalRefund,
            'net_revenue' => $netRevenue,
            'cogs' => $cogs,
            'order_fees' => $orderFees,
            'allocated_expenses' => round($allocatedExpenses, 2),
            'total_allocated_costs' => round($orderFees + $allocatedExpenses, 2),
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'gross_margin' => $grossMargin,
            'net_margin' => $netMargin,
        ];
    }
}
