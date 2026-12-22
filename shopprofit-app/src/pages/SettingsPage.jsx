import React, { useState } from 'react';
import { Save, RotateCcw, Trash2 } from 'lucide-react';
import { useShopProfit } from '../context/ShopProfitContext';
import { CHANNELS } from '../data/mockData';

export default function SettingsPage() {
  const { settings, updateSettings, resetDemoData, clearAllData } = useShopProfit();

  const [channelFees, setChannelFees] = useState(settings.channelFees);
  const [monthlyProfitGoal, setMonthlyProfitGoal] = useState(settings.monthlyProfitGoal);

  const handleSave = (e) => {
    e.preventDefault();
    updateSettings({
      channelFees: Object.fromEntries(
        CHANNELS.map((c) => [c, Math.max(0, Number(channelFees[c]) || 0)])
      ),
      monthlyProfitGoal: Math.max(0, Number(monthlyProfitGoal) || 0),
    });
  };

  return (
    <div className="space-y-6 max-w-3xl">
      <div>
        <h1 className="text-xl font-bold text-slate-900 dark:text-white">Cài đặt hệ thống</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Cấu hình % phí sàn mặc định và mục tiêu lợi nhuận tháng của cửa hàng
        </p>
      </div>

      <form
        onSubmit={handleSave}
        className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-6 shadow-xs space-y-5"
      >
        <div>
          <h2 className="text-base font-bold text-slate-900 dark:text-white mb-3">
            % Phí sàn mặc định theo kênh bán
          </h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {CHANNELS.map((channel) => (
              <div key={channel}>
                <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                  {channel} (%)
                </label>
                <input
                  type="number"
                  step="0.1"
                  min="0"
                  max="100"
                  value={channelFees[channel] ?? 0}
                  onChange={(e) =>
                    setChannelFees({ ...channelFees, [channel]: e.target.value })
                  }
                  className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm tabular-nums"
                />
              </div>
            ))}
          </div>
        </div>

        <div className="border-t border-slate-100 dark:border-slate-800 pt-5">
          <h2 className="text-base font-bold text-slate-900 dark:text-white mb-2">
            Mục tiêu lợi nhuận tháng (VNĐ)
          </h2>
          <input
            type="number"
            min="0"
            step="500000"
            value={monthlyProfitGoal}
            onChange={(e) => setMonthlyProfitGoal(e.target.value)}
            className="w-full sm:w-80 h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm tabular-nums"
          />
        </div>

        <div className="pt-2">
          <button
            type="submit"
            className="inline-flex items-center gap-2 h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm shadow-indigo-500/20"
          >
            <Save className="w-4 h-4" /> Lưu cài đặt
          </button>
        </div>
      </form>

      {/* Data actions */}
      <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-6 shadow-xs space-y-3">
        <h2 className="text-base font-bold text-slate-900 dark:text-white">Quản lý dữ liệu</h2>
        <p className="text-xs text-slate-500 dark:text-slate-400">
          Dữ liệu đang được lưu trực tiếp trong trình duyệt (`localStorage`).
        </p>
        <div className="flex flex-wrap gap-3 pt-1">
          <button
            type="button"
            onClick={resetDemoData}
            className="inline-flex items-center gap-2 h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-sm font-medium"
          >
            <RotateCcw className="w-4 h-4" /> Khôi phục dữ liệu mẫu
          </button>
          <button
            type="button"
            onClick={() => {
              if (window.confirm('Bạn có chắc chắn muốn xóa toàn bộ đơn hàng, sản phẩm và chi phí?')) {
                clearAllData();
              }
            }}
            className="inline-flex items-center gap-2 h-10 px-4 rounded-xl border border-rose-200 dark:border-rose-500/30 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 text-sm font-medium"
          >
            <Trash2 className="w-4 h-4" /> Xóa toàn bộ dữ liệu
          </button>
        </div>
      </div>
    </div>
  );
}
