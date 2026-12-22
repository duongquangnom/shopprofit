import React, { useMemo } from 'react';
import { motion } from 'framer-motion';
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
  PieChart,
  Pie,
  Cell,
  LineChart,
  Line,
} from 'recharts';
import {
  Sparkles,
  TrendingUp,
  Wallet,
  ShoppingCart,
  Receipt,
  ArrowUpRight,
  ArrowDownRight,
  Package,
  Target,
} from 'lucide-react';
import { useShopProfit } from '../context/ShopProfitContext';
import AnimatedNumber from '../components/AnimatedNumber';
import ChannelBadge from '../components/ChannelBadge';
import { calcOrderMetrics } from '../utils/calculations';
import { formatVND, formatCompactVND, formatShortDate, formatTimeAgo } from '../utils/format';

const COST_COLORS = ['#6366F1', '#F59E0B', '#F43F5E', '#64748B'];

function Sparkline({ data, color }) {
  return (
    <div className="h-10 w-24 shrink-0">
      <ResponsiveContainer width="100%" height="100%">
        <LineChart data={data}>
          <Line
            type="monotone"
            dataKey="v"
            stroke={color}
            strokeWidth={2}
            dot={false}
            isAnimationActive={true}
          />
        </LineChart>
      </ResponsiveContainer>
    </div>
  );
}

export default function DashboardPage() {
  const { filteredOrders, pnl, products, settings, orders, setActiveTab } = useShopProfit();

  // Chart data: aggregate revenue & profit by date
  const timeSeriesData = useMemo(() => {
    const map = {};
    filteredOrders.forEach((o) => {
      const key = o.date.slice(0, 10);
      if (!map[key]) map[key] = { dateKey: key, label: formatShortDate(o.date), revenue: 0, profit: 0 };
      const m = calcOrderMetrics(o);
      map[key].revenue += m.netRevenue;
      map[key].profit += m.netProfit;
    });
    return Object.values(map).sort((a, b) => a.dateKey.localeCompare(b.dateKey));
  }, [filteredOrders]);

  // Sparkline fallback series
  const sparkRev = useMemo(
    () => (timeSeriesData.length >= 2 ? timeSeriesData.map((d) => ({ v: d.revenue })) : [{ v: 1 }, { v: 2 }, { v: 1.8 }, { v: 3 }]),
    [timeSeriesData]
  );
  const sparkProf = useMemo(
    () => (timeSeriesData.length >= 2 ? timeSeriesData.map((d) => ({ v: Math.max(0, d.profit) })) : [{ v: 1 }, { v: 1.4 }, { v: 1.2 }, { v: 2.2 }]),
    [timeSeriesData]
  );
  const sparkOrders = useMemo(
    () => [{ v: 3 }, { v: 5 }, { v: 4 }, { v: 7 }, { v: 6 }, { v: 8 }],
    []
  );
  const sparkCost = useMemo(
    () => [{ v: 4 }, { v: 3.6 }, { v: 4.2 }, { v: 3.9 }, { v: 3.5 }, { v: 3.4 }],
    []
  );

  // Cost breakdown donut
  const costBreakdown = useMemo(
    () =>
      [
        { name: 'Giá vốn (COGS)', value: pnl.cogs },
        { name: 'Phí sàn & Ship', value: pnl.platformAndShipping },
        { name: 'Quảng cáo (Ads)', value: pnl.adsExpenses },
        { name: 'Vận hành', value: pnl.operatingExpenses },
      ].filter((item) => item.value > 0),
    [pnl]
  );

  // Top profitable products
  const topProducts = useMemo(() => {
    const map = {};
    filteredOrders.forEach((o) => {
      if (o.status === 'Hoàn/Hủy') return;
      if (!map[o.productId]) {
        map[o.productId] = {
          id: o.productId,
          name: o.productName,
          qty: 0,
          profit: 0,
        };
      }
      const m = calcOrderMetrics(o);
      map[o.productId].qty += o.quantity;
      map[o.productId].profit += m.netProfit;
    });
    const list = Object.values(map).sort((a, b) => b.profit - a.profit).slice(0, 5);
    const totalProfit = list.reduce((s, p) => s + Math.max(0, p.profit), 0) || 1;
    return list.map((p) => ({
      ...p,
      share: Math.max(0, Math.round((p.profit / totalProfit) * 100)),
    }));
  }, [filteredOrders]);

  // AI Insight Banner message
  const aiInsight = useMemo(() => {
    const lowStock = products.filter((p) => p.stock < 10);
    const channelProfit = {};
    filteredOrders.forEach((o) => {
      const m = calcOrderMetrics(o);
      channelProfit[o.channel] = (channelProfit[o.channel] || 0) + m.netProfit;
    });
    const bestChannel = Object.entries(channelProfit).sort((a, b) => b[1] - a[1])[0];
    if (bestChannel && lowStock.length > 0) {
      return `Kênh ${bestChannel[0]} đang dẫn đầu lợi nhuận (${formatVND(bestChannel[1])}). Cảnh báo: ${lowStock.length} sản phẩm sắp hết hàng (vd: ${lowStock[0].name} chỉ còn ${lowStock[0].stock} cái).`;
    }
    if (bestChannel) {
      return `Biên lợi nhuận ròng đạt ${pnl.netMargin.toFixed(1)}%. Kênh ${bestChannel[0]} đang mang lại lợi nhuận cao nhất kỳ này (${formatVND(bestChannel[1])}).`;
    }
    return 'Chưa có đủ dữ liệu trong kỳ này. Hãy bật Live Mode hoặc thêm đơn hàng mới để xem phân tích AI.';
  }, [filteredOrders, products, pnl.netMargin]);

  // Monthly profit goal progress
  const goal = settings.monthlyProfitGoal || 45000000;
  const goalPct = Math.min(100, Math.max(0, Math.round((pnl.netProfit / goal) * 100)));

  // Latest orders for live feed
  const liveFeed = useMemo(() => orders.slice(0, 6), [orders]);

  return (
    <div className="space-y-6">
      {/* AI Insight Banner */}
      <motion.div
        initial={{ opacity: 0, y: -8 }}
        animate={{ opacity: 1, y: 0 }}
        className="flex items-start sm:items-center gap-3 rounded-2xl bg-gradient-to-r from-indigo-50 via-white to-emerald-50 dark:from-indigo-500/10 dark:via-slate-900 dark:to-emerald-500/10 border border-indigo-100 dark:border-indigo-500/20 px-4 py-3 text-sm"
      >
        <div className="w-8 h-8 rounded-xl bg-indigo-600/10 dark:bg-indigo-500/20 flex items-center justify-center shrink-0">
          <Sparkles className="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
        </div>
        <p className="text-slate-700 dark:text-slate-200 flex-1 leading-relaxed">
          <span className="font-semibold text-indigo-700 dark:text-indigo-300">Gợi ý thông minh: </span>
          {aiInsight}
        </p>
      </motion.div>

      {/* 4 KPI Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {/* Net Revenue */}
        <motion.div
          whileHover={{ y: -2 }}
          className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs hover:shadow-md transition-shadow"
        >
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              Doanh thu thuần
            </span>
            <span className="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
              <TrendingUp className="w-4 h-4" />
            </span>
          </div>
          <div className="flex items-end justify-between gap-2">
            <div>
              <div className="text-2xl font-bold text-slate-900 dark:text-white">
                <AnimatedNumber value={pnl.netRevenue} />
              </div>
              <div className="mt-1 inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                <ArrowUpRight className="w-3.5 h-3.5" /> +14,2% so với kỳ trước
              </div>
            </div>
            <Sparkline data={sparkRev} color="#4F46E5" />
          </div>
        </motion.div>

        {/* Net Profit (highlighted) */}
        <motion.div
          whileHover={{ y: -2 }}
          className="rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-5 shadow-sm shadow-emerald-500/20 hover:shadow-lg transition-shadow"
        >
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-semibold uppercase tracking-wide text-emerald-50/90">
              Lợi nhuận ròng
            </span>
            <span className="inline-flex items-center rounded-full bg-white/20 px-2 py-0.5 text-xs font-semibold">
              Biên {pnl.netMargin.toFixed(1)}%
            </span>
          </div>
          <div className="flex items-end justify-between gap-2">
            <div>
              <div className="text-2xl font-bold">
                <AnimatedNumber value={pnl.netProfit} />
              </div>
              <div className="mt-1 inline-flex items-center gap-1 text-xs font-medium text-emerald-50">
                <Wallet className="w-3.5 h-3.5" /> Đã trừ mọi chi phí & phí sàn
              </div>
            </div>
            <Sparkline data={sparkProf} color="#FFFFFF" />
          </div>
        </motion.div>

        {/* Total Orders */}
        <motion.div
          whileHover={{ y: -2 }}
          className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs hover:shadow-md transition-shadow"
        >
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              Tổng đơn hàng
            </span>
            <span className="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-500/15 flex items-center justify-center text-amber-600 dark:text-amber-400">
              <ShoppingCart className="w-4 h-4" />
            </span>
          </div>
          <div className="flex items-end justify-between gap-2">
            <div>
              <div className="text-2xl font-bold text-slate-900 dark:text-white">
                <AnimatedNumber value={pnl.orderCounts.total} format="number" />
              </div>
              <div className="mt-1 flex items-center gap-2 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                <span className="text-emerald-600 dark:text-emerald-400">{pnl.orderCounts.success} xong</span>
                <span>•</span>
                <span className="text-amber-600 dark:text-amber-400">{pnl.orderCounts.shipping} giao</span>
                <span>•</span>
                <span className="text-rose-500">{pnl.orderCounts.returned} hoàn</span>
              </div>
            </div>
            <Sparkline data={sparkOrders} color="#F59E0B" />
          </div>
        </motion.div>

        {/* Total Costs */}
        <motion.div
          whileHover={{ y: -2 }}
          className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs hover:shadow-md transition-shadow"
        >
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
              Tổng chi phí
            </span>
            <span className="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-500/15 flex items-center justify-center text-rose-600 dark:text-rose-400">
              <Receipt className="w-4 h-4" />
            </span>
          </div>
          <div className="flex items-end justify-between gap-2">
            <div>
              <div className="text-2xl font-bold text-slate-900 dark:text-white">
                <AnimatedNumber value={pnl.totalCosts} />
              </div>
              <div className="mt-1 inline-flex items-center gap-1 text-xs font-medium text-rose-600 dark:text-rose-400">
                <ArrowDownRight className="w-3.5 h-3.5" /> Giá vốn + Sàn + Ads + VH
              </div>
            </div>
            <Sparkline data={sparkCost} color="#F43F5E" />
          </div>
        </motion.div>
      </div>

      {/* Monthly Profit Goal Progress */}
      <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs">
        <div className="flex flex-wrap items-center justify-between gap-2 mb-2.5">
          <div className="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white">
            <Target className="w-4 h-4 text-emerald-500" />
            Tiến độ mục tiêu lợi nhuận tháng
          </div>
          <div className="text-sm tabular-nums">
            <span className="font-bold text-emerald-600 dark:text-emerald-400">
              {formatVND(pnl.netProfit)}
            </span>
            <span className="text-slate-400"> / {formatVND(goal)}</span>
            <span className="ml-2 inline-flex items-center rounded-full bg-emerald-50 dark:bg-emerald-500/15 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
              {goalPct}%
            </span>
          </div>
        </div>
        <div className="h-2.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
          <motion.div
            initial={{ width: 0 }}
            animate={{ width: `${goalPct}%` }}
            transition={{ duration: 0.7, ease: 'easeOut' }}
            className="h-full rounded-full bg-gradient-to-r from-indigo-500 via-emerald-500 to-teal-400"
          />
        </div>
      </div>

      {/* Charts Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {/* Area Chart */}
        <div className="lg:col-span-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-4">
            <div>
              <h2 className="text-base font-bold text-slate-900 dark:text-white">
                Doanh thu thuần vs Lợi nhuận ròng
              </h2>
              <p className="text-xs text-slate-500 dark:text-slate-400">
                Biến động theo thời gian thực
              </p>
            </div>
            <div className="flex items-center gap-3 text-xs">
              <span className="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <span className="w-2.5 h-2.5 rounded-full bg-indigo-500" /> Doanh thu
              </span>
              <span className="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" /> Lợi nhuận
              </span>
            </div>
          </div>
          <div className="h-72 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={timeSeriesData} margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
                <defs>
                  <linearGradient id="revGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#4F46E5" stopOpacity={0.25} />
                    <stop offset="95%" stopColor="#4F46E5" stopOpacity={0} />
                  </linearGradient>
                  <linearGradient id="profGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#10B981" stopOpacity={0.28} />
                    <stop offset="95%" stopColor="#10B981" stopOpacity={0} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.2)" />
                <XAxis dataKey="label" tick={{ fontSize: 11, fill: '#94A3B8' }} axisLine={false} tickLine={false} />
                <YAxis tickFormatter={formatCompactVND} tick={{ fontSize: 11, fill: '#94A3B8' }} axisLine={false} tickLine={false} width={52} />
                <Tooltip
                  formatter={(value, name) => [formatVND(value), name === 'revenue' ? 'Doanh thu thuần' : 'Lợi nhuận ròng']}
                  contentStyle={{
                    borderRadius: '12px',
                    border: '1px solid rgba(148,163,184,0.25)',
                    backgroundColor: 'rgba(15,23,42,0.92)',
                    color: '#fff',
                    fontSize: '12px',
                  }}
                />
                <Area type="monotone" dataKey="revenue" stroke="#4F46E5" strokeWidth={2.5} fill="url(#revGrad)" />
                <Area type="monotone" dataKey="profit" stroke="#10B981" strokeWidth={2.5} fill="url(#profGrad)" />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </div>

        {/* Donut Chart */}
        <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs flex flex-col">
          <h2 className="text-base font-bold text-slate-900 dark:text-white mb-1">
            Cơ cấu chi phí
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400 mb-3">
            Phân bổ theo từng nhóm chi phí
          </p>
          <div className="h-52 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <PieChart>
                <Pie
                  data={costBreakdown}
                  dataKey="value"
                  nameKey="name"
                  cx="50%"
                  cy="50%"
                  innerRadius={56}
                  outerRadius={82}
                  paddingAngle={3}
                >
                  {costBreakdown.map((_, idx) => (
                    <Cell key={idx} fill={COST_COLORS[idx % COST_COLORS.length]} />
                  ))}
                </Pie>
                <Tooltip
                  formatter={(value) => formatVND(value)}
                  contentStyle={{
                    borderRadius: '12px',
                    border: 'none',
                    backgroundColor: 'rgba(15,23,42,0.92)',
                    color: '#fff',
                    fontSize: '12px',
                  }}
                />
              </PieChart>
            </ResponsiveContainer>
          </div>
          <div className="mt-auto space-y-2 pt-2">
            {costBreakdown.map((item, idx) => {
              const pct = pnl.totalCosts > 0 ? Math.round((item.value / pnl.totalCosts) * 100) : 0;
              return (
                <div key={item.name} className="flex items-center justify-between text-xs">
                  <span className="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                    <span className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: COST_COLORS[idx % COST_COLORS.length] }} />
                    {item.name}
                  </span>
                  <span className="font-semibold text-slate-900 dark:text-white tabular-nums">
                    {pct}% · {formatCompactVND(item.value)}
                  </span>
                </div>
              );
            })}
          </div>
        </div>
      </div>

      {/* Bottom 2 columns */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {/* Top profitable products */}
        <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-4">
            <h2 className="text-base font-bold text-slate-900 dark:text-white">
              Top sản phẩm sinh lời cao nhất
            </h2>
            <button
              onClick={() => setActiveTab('products')}
              className="text-xs font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400"
            >
              Xem kho →
            </button>
          </div>
          <div className="space-y-4">
            {topProducts.length === 0 ? (
              <p className="text-sm text-slate-400">Chưa có dữ liệu sản phẩm trong kỳ này.</p>
            ) : (
              topProducts.map((item) => (
                <div key={item.id} className="space-y-1.5">
                  <div className="flex items-center justify-between gap-2 text-sm">
                    <div className="flex items-center gap-2.5 min-w-0">
                      <div className="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <Package className="w-4 h-4" />
                      </div>
                      <div className="min-w-0">
                        <div className="font-medium text-slate-900 dark:text-white truncate">
                          {item.name}
                        </div>
                        <div className="text-xs text-slate-500 dark:text-slate-400">
                          Đã bán {item.qty} sp
                        </div>
                      </div>
                    </div>
                    <div className="text-right shrink-0">
                      <div className="font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">
                        {formatVND(item.profit, true)}
                      </div>
                      <div className="text-[11px] text-slate-400">{item.share}% tỷ trọng</div>
                    </div>
                  </div>
                  <div className="h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div
                      className="h-full rounded-full bg-emerald-500 transition-all duration-500"
                      style={{ width: `${item.share}%` }}
                    />
                  </div>
                </div>
              ))
            )}
          </div>
        </div>

        {/* Live Order Feed */}
        <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-4">
            <h2 className="text-base font-bold text-slate-900 dark:text-white">
              Dòng hoạt động trực tiếp
            </h2>
            <button
              onClick={() => setActiveTab('orders')}
              className="text-xs font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400"
            >
              Tất cả đơn →
            </button>
          </div>
          <div className="space-y-3">
            {liveFeed.map((order) => {
              const m = calcOrderMetrics(order);
              return (
                <div
                  key={order.id}
                  className="flex items-center justify-between gap-3 rounded-xl p-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors"
                >
                  <div className="min-w-0 flex-1">
                    <div className="text-sm text-slate-800 dark:text-slate-100 truncate">
                      <span className="font-semibold">{order.customer}</span> đặt{' '}
                      <span className="font-medium">{order.quantity}x</span>{' '}
                      {order.productName}
                    </div>
                    <div className="flex items-center gap-2 mt-1">
                      <ChannelBadge channel={order.channel} />
                      <span className="text-[11px] text-slate-400">
                        {formatTimeAgo(order.date)}
                      </span>
                    </div>
                  </div>
                  <div
                    className={`text-sm font-semibold tabular-nums shrink-0 ${
                      m.netProfit >= 0
                        ? 'text-emerald-600 dark:text-emerald-400'
                        : 'text-rose-600 dark:text-rose-400'
                    }`}
                  >
                    {m.netProfit >= 0 ? 'Lãi ' : 'Lỗ '}
                    {formatVND(m.netProfit, m.netProfit > 0)}
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </div>
    </div>
  );
}
