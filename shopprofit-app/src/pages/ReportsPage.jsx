import React from 'react';
import { Download } from 'lucide-react';
import { useShopProfit } from '../context/ShopProfitContext';
import { formatVND } from '../utils/format';

export default function ReportsPage() {
  const { pnl, dateRange, addToast } = useShopProfit();

  const rows = [
    { label: '1. Doanh thu gộp', value: pnl.grossRevenue, type: 'normal' },
    { label: '2. (-) Giảm trừ / Đơn hoàn hủy', value: -pnl.returnsAndDiscounts, type: 'expense' },
    { label: '3. (=) Doanh thu thuần', value: pnl.netRevenue, type: 'subtotal' },
    { label: '4. (-) Giá vốn hàng bán (COGS)', value: -pnl.cogs, type: 'expense' },
    { label: '5. (=) Lợi nhuận gộp', value: pnl.grossProfit, type: 'subtotal' },
    { label: '6. (-) Phí sàn TMĐT & Vận chuyển', value: -pnl.platformAndShipping, type: 'expense' },
    { label: '7. (-) Chi phí quảng cáo & Vận hành', value: -pnl.totalAdsAndOps, type: 'expense' },
    {
      label: '8. (=) Lợi nhuận ròng cuối cùng',
      value: pnl.netProfit,
      type: 'total',
      note: `Biên lợi nhuận ròng: ${pnl.netMargin.toFixed(1)}%`,
    },
  ];

  const handleExportCSV = () => {
    const header = 'Hạng mục,Số tiền (VNĐ),Ghi chú\n';
    const body = rows
      .map((r) => `"${r.label}",${Math.round(r.value)},"${r.note || ''}"`)
      .join('\n');
    const blob = new Blob(['\uFEFF' + header + body], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `ShopProfit-PnL-${dateRange}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    addToast('Đã xuất file báo cáo P&L (.csv) thành công!');
  };

  return (
    <div className="space-y-5 max-w-4xl">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-xl font-bold text-slate-900 dark:text-white">
            Báo cáo Lãi / Lỗ (P&L)
          </h1>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            Kết quả hoạt động kinh doanh tự động tổng hợp theo bộ lọc thời gian trên Header
          </p>
        </div>
        <button
          onClick={handleExportCSV}
          className="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm shadow-emerald-500/20"
        >
          <Download className="w-4 h-4" /> Xuất CSV
        </button>
      </div>

      <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 shadow-xs overflow-hidden">
        <div className="divide-y divide-slate-100 dark:divide-slate-800">
          {rows.map((row) => {
            const isTotal = row.type === 'total';
            const isSubtotal = row.type === 'subtotal';
            return (
              <div
                key={row.label}
                className={`flex items-center justify-between px-6 py-4 ${
                  isTotal
                    ? 'bg-emerald-50/80 dark:bg-emerald-500/10'
                    : isSubtotal
                      ? 'bg-slate-50/80 dark:bg-slate-800/40'
                      : ''
                }`}
              >
                <div>
                  <div
                    className={`text-sm ${
                      isTotal
                        ? 'font-bold text-emerald-800 dark:text-emerald-300 text-base'
                        : isSubtotal
                          ? 'font-semibold text-slate-900 dark:text-white'
                          : 'text-slate-600 dark:text-slate-300'
                    }`}
                  >
                    {row.label}
                  </div>
                  {row.note && (
                    <div className="text-xs font-medium text-emerald-600 dark:text-emerald-400 mt-0.5">
                      {row.note}
                    </div>
                  )}
                </div>
                <div
                  className={`tabular-nums ${
                    isTotal
                      ? 'text-xl font-extrabold text-emerald-700 dark:text-emerald-300'
                      : isSubtotal
                        ? 'text-base font-bold text-slate-900 dark:text-white'
                        : row.type === 'expense'
                          ? 'text-sm font-medium text-rose-600 dark:text-rose-400'
                          : 'text-sm font-semibold text-slate-900 dark:text-white'
                  }`}
                >
                  {formatVND(row.value)}
                </div>
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
}
