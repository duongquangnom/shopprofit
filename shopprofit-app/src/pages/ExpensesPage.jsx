import React, { useMemo, useState } from 'react';
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, Tooltip, CartesianGrid } from 'recharts';
import { Plus, Trash2, Megaphone, Building2 } from 'lucide-react';
import { useShopProfit } from '../context/ShopProfitContext';
import { formatVND, formatCompactVND, formatDateVN } from '../utils/format';

const CATEGORIES = {
  'Quảng cáo': ['Meta Ads', 'TikTok Ads', 'Shopee Ads'],
  'Vận hành': ['Đóng gói', 'Nhân sự', 'Mặt bằng', 'Khác'],
};

export default function ExpensesPage() {
  const { expenses, addExpense, deleteExpense } = useShopProfit();

  const [group, setGroup] = useState('Quảng cáo');
  const [category, setCategory] = useState('TikTok Ads');
  const [amount, setAmount] = useState('');
  const [date, setDate] = useState(() => new Date().toISOString().slice(0, 10));
  const [note, setNote] = useState('');

  const handleGroupChange = (nextGroup) => {
    setGroup(nextGroup);
    setCategory(CATEGORIES[nextGroup][0]);
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    const num = Number(amount);
    if (!num || num <= 0) return;
    addExpense({
      date: new Date(date).toISOString(),
      group,
      category,
      amount: num,
      note: note.trim(),
    });
    setAmount('');
    setNote('');
  };

  const adsTotal = useMemo(
    () => expenses.filter((e) => e.group === 'Quảng cáo').reduce((s, e) => s + Number(e.amount || 0), 0),
    [expenses]
  );
  const opsTotal = useMemo(
    () => expenses.filter((e) => e.group === 'Vận hành').reduce((s, e) => s + Number(e.amount || 0), 0),
    [expenses]
  );

  // Weekly comparison chart (last 4 weeks)
  const weeklyData = useMemo(() => {
    const now = new Date();
    const buckets = [
      { label: 'Tuần 4', ads: 0, ops: 0 },
      { label: 'Tuần 3', ads: 0, ops: 0 },
      { label: 'Tuần 2', ads: 0, ops: 0 },
      { label: 'Tuần này', ads: 0, ops: 0 },
    ];
    expenses.forEach((e) => {
      const diffDays = Math.floor((now - new Date(e.date)) / (1000 * 60 * 60 * 24));
      let idx = 3;
      if (diffDays >= 21) idx = 0;
      else if (diffDays >= 14) idx = 1;
      else if (diffDays >= 7) idx = 2;
      if (e.group === 'Quảng cáo') buckets[idx].ads += Number(e.amount) || 0;
      else buckets[idx].ops += Number(e.amount) || 0;
    });
    return buckets;
  }, [expenses]);

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-xl font-bold text-slate-900 dark:text-white">Quản lý Chi phí</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Tách biệt rõ chi phí Quảng cáo (Ads) và chi phí Vận hành để tối ưu biên lợi nhuận
        </p>
      </div>

      {/* Summary Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs flex items-center justify-between">
          <div>
            <div className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              Chi phí Quảng cáo
            </div>
            <div className="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">
              {formatVND(adsTotal)}
            </div>
            <div className="text-xs text-slate-400 mt-0.5">Meta Ads · TikTok Ads · Shopee Ads</div>
          </div>
          <div className="w-11 h-11 rounded-2xl bg-rose-50 dark:bg-rose-500/15 flex items-center justify-center text-rose-600 dark:text-rose-400">
            <Megaphone className="w-5 h-5" />
          </div>
        </div>

        <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs flex items-center justify-between">
          <div>
            <div className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              Chi phí Vận hành
            </div>
            <div className="text-2xl font-bold text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">
              {formatVND(opsTotal)}
            </div>
            <div className="text-xs text-slate-400 mt-0.5">Đóng gói · Nhân sự · Mặt bằng · Khác</div>
          </div>
          <div className="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
            <Building2 className="w-5 h-5" />
          </div>
        </div>
      </div>

      {/* Form + Chart */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <form
          onSubmit={handleSubmit}
          className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs space-y-3.5"
        >
          <h2 className="text-base font-bold text-slate-900 dark:text-white">Thêm khoản chi nhanh</h2>
          <div className="grid grid-cols-2 gap-2">
            {['Quảng cáo', 'Vận hành'].map((g) => (
              <button
                key={g}
                type="button"
                onClick={() => handleGroupChange(g)}
                className={`h-9 rounded-xl text-xs font-semibold border transition-all ${
                  group === g
                    ? 'bg-indigo-600 text-white border-indigo-600'
                    : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'
                }`}
              >
                {g}
              </button>
            ))}
          </div>
          <div>
            <label className="block text-xs font-medium text-slate-500 mb-1">Hạng mục</label>
            <select
              value={category}
              onChange={(e) => setCategory(e.target.value)}
              className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
            >
              {CATEGORIES[group].map((c) => (
                <option key={c} value={c}>
                  {c}
                </option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-medium text-slate-500 mb-1">Số tiền (VNĐ)</label>
              <input
                type="number"
                required
                min="1000"
                step="1000"
                value={amount}
                onChange={(e) => setAmount(e.target.value)}
                placeholder="300000"
                className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-medium text-slate-500 mb-1">Ngày chi</label>
              <input
                type="date"
                value={date}
                onChange={(e) => setDate(e.target.value)}
                className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
              />
            </div>
          </div>
          <div>
            <label className="block text-xs font-medium text-slate-500 mb-1">Ghi chú</label>
            <input
              type="text"
              value={note}
              onChange={(e) => setNote(e.target.value)}
              placeholder="Chi tiết khoản chi..."
              className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
            />
          </div>
          <button
            type="submit"
            className="w-full h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold inline-flex items-center justify-center gap-2"
          >
            <Plus className="w-4 h-4" /> Ghi nhận chi phí
          </button>
        </form>

        {/* Weekly Bar Chart */}
        <div className="lg:col-span-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-4">
            <h2 className="text-base font-bold text-slate-900 dark:text-white">
              So sánh chi phí theo tuần
            </h2>
            <div className="flex items-center gap-3 text-xs">
              <span className="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <span className="w-2.5 h-2.5 rounded-sm bg-rose-500" /> Quảng cáo
              </span>
              <span className="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <span className="w-2.5 h-2.5 rounded-sm bg-indigo-500" /> Vận hành
              </span>
            </div>
          </div>
          <div className="h-64 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={weeklyData}>
                <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.2)" />
                <XAxis dataKey="label" tick={{ fontSize: 12, fill: '#94A3B8' }} axisLine={false} tickLine={false} />
                <YAxis tickFormatter={formatCompactVND} tick={{ fontSize: 11, fill: '#94A3B8' }} axisLine={false} tickLine={false} width={52} />
                <Tooltip
                  formatter={(val, name) => [formatVND(val), name === 'ads' ? 'Quảng cáo' : 'Vận hành']}
                  contentStyle={{
                    borderRadius: '12px',
                    border: 'none',
                    backgroundColor: 'rgba(15,23,42,0.92)',
                    color: '#fff',
                    fontSize: '12px',
                  }}
                />
                <Bar dataKey="ads" fill="#F43F5E" radius={[6, 6, 0, 0]} />
                <Bar dataKey="ops" fill="#4F46E5" radius={[6, 6, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>
      </div>

      {/* Expense History */}
      <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 shadow-xs overflow-hidden">
        <div className="px-5 py-4 border-b border-slate-100 dark:border-slate-800 font-bold text-slate-900 dark:text-white">
          Lịch sử chi phí ({expenses.length})
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm text-left">
            <thead className="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
              <tr>
                <th className="px-4 py-3 font-semibold">Ngày</th>
                <th className="px-4 py-3 font-semibold">Nhóm</th>
                <th className="px-4 py-3 font-semibold">Hạng mục</th>
                <th className="px-4 py-3 font-semibold">Ghi chú</th>
                <th className="px-4 py-3 font-semibold text-right">Số tiền</th>
                <th className="px-4 py-3 text-right"></th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
              {expenses.map((e) => (
                <tr key={e.id} className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                  <td className="px-4 py-3 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    {formatDateVN(e.date)}
                  </td>
                  <td className="px-4 py-3">
                    <span
                      className={`inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ${
                        e.group === 'Quảng cáo'
                          ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                          : 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300'
                      }`}
                    >
                      {e.group}
                    </span>
                  </td>
                  <td className="px-4 py-3 font-medium text-slate-900 dark:text-white">{e.category}</td>
                  <td className="px-4 py-3 text-slate-500 dark:text-slate-400">{e.note || '—'}</td>
                  <td className="px-4 py-3 text-right font-semibold text-rose-600 dark:text-rose-400 tabular-nums">
                    -{formatVND(e.amount)}
                  </td>
                  <td className="px-4 py-3 text-right">
                    <button
                      onClick={() => deleteExpense(e.id)}
                      className="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/15"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
