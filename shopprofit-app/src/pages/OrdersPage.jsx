import React, { useMemo, useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { Plus, Trash2, X } from 'lucide-react';
import { useShopProfit } from '../context/ShopProfitContext';
import ChannelBadge from '../components/ChannelBadge';
import { CHANNELS, ORDER_STATUSES } from '../data/mockData';
import { calcOrderMetrics } from '../utils/calculations';
import { formatVND, formatDateVN } from '../utils/format';

const STATUS_STYLES = {
  'Thành công': 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
  'Đang giao': 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300',
  'Đang xử lý': 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
  'Hoàn/Hủy': 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
};

export default function OrdersPage() {
  const { orders, products, settings, searchQuery, addOrder, updateOrderStatus, deleteOrder } =
    useShopProfit();

  const [statusFilter, setStatusFilter] = useState('Tất cả');
  const [channelFilter, setChannelFilter] = useState('Tất cả');
  const [showModal, setShowModal] = useState(false);

  // Form state
  const [customer, setCustomer] = useState('');
  const [productId, setProductId] = useState(products[0]?.id || '');
  const [quantity, setQuantity] = useState(1);
  const [channel, setChannel] = useState('Shopee');
  const [discount, setDiscount] = useState(0);
  const [shippingFee, setShippingFee] = useState(22000);
  const [status, setStatus] = useState('Đang xử lý');

  const selectedProduct = products.find((p) => p.id === productId) || products[0];

  const previewMetrics = useMemo(() => {
    if (!selectedProduct) return { netProfit: 0, platformFee: 0, netRevenue: 0 };
    const feePct = settings.channelFees[channel] ?? 9;
    const gross = selectedProduct.salePrice * Math.max(1, Number(quantity) || 1);
    const platformFee = Math.round((gross * feePct) / 100);
    return {
      ...calcOrderMetrics({
        unitPrice: selectedProduct.salePrice,
        unitCost: selectedProduct.costPrice,
        quantity: Math.max(1, Number(quantity) || 1),
        discount: Number(discount) || 0,
        platformFee,
        shippingFee: Number(shippingFee) || 0,
        status,
      }),
      platformFee,
    };
  }, [selectedProduct, quantity, channel, discount, shippingFee, status, settings.channelFees]);

  const filtered = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return orders.filter((o) => {
      if (statusFilter !== 'Tất cả' && o.status !== statusFilter) return false;
      if (channelFilter !== 'Tất cả' && o.channel !== channelFilter) return false;
      if (
        q &&
        !`${o.id} ${o.customer} ${o.productName} ${o.channel}`.toLowerCase().includes(q)
      ) {
        return false;
      }
      return true;
    });
  }, [orders, statusFilter, channelFilter, searchQuery]);

  const handleSubmit = (e) => {
    e.preventDefault();
    if (!selectedProduct) return;
    addOrder({
      customer: customer.trim() || 'Khách lẻ',
      productId: selectedProduct.id,
      productName: selectedProduct.name,
      quantity: Math.max(1, Number(quantity) || 1),
      channel,
      unitPrice: selectedProduct.salePrice,
      unitCost: selectedProduct.costPrice,
      discount: Number(discount) || 0,
      platformFee: previewMetrics.platformFee,
      shippingFee: Number(shippingFee) || 0,
      status,
    });
    setCustomer('');
    setQuantity(1);
    setDiscount(0);
    setShowModal(false);
  };

  return (
    <div className="space-y-5">
      {/* Header row */}
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-xl font-bold text-slate-900 dark:text-white">Quản lý Đơn hàng</h1>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            Theo dõi doanh thu, tổng phí và lợi nhuận ròng trên từng đơn hàng
          </p>
        </div>
        <button
          onClick={() => {
            setProductId(products[0]?.id || '');
            setShowModal(true);
          }}
          className="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm shadow-indigo-500/20 transition-all"
        >
          <Plus className="w-4 h-4" /> Thêm đơn hàng
        </button>
      </div>

      {/* Filters */}
      <div className="flex flex-wrap items-center gap-2">
        {['Tất cả', ...ORDER_STATUSES].map((st) => (
          <button
            key={st}
            onClick={() => setStatusFilter(st)}
            className={`px-3 py-1.5 rounded-xl text-xs font-medium border transition-all ${
              statusFilter === st
                ? 'bg-indigo-600 text-white border-indigo-600'
                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800'
            }`}
          >
            {st}
          </button>
        ))}

        <select
          value={channelFilter}
          onChange={(e) => setChannelFilter(e.target.value)}
          className="ml-auto h-8 px-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-700 dark:text-slate-200"
        >
          <option value="Tất cả">Tất cả kênh bán</option>
          {CHANNELS.map((c) => (
            <option key={c} value={c}>
              {c}
            </option>
          ))}
        </select>
      </div>

      {/* Table */}
      <div className="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 shadow-xs overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-sm text-left">
            <thead className="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
              <tr>
                <th className="px-4 py-3 font-semibold">Mã đơn</th>
                <th className="px-4 py-3 font-semibold">Ngày</th>
                <th className="px-4 py-3 font-semibold">Khách hàng</th>
                <th className="px-4 py-3 font-semibold">Sản phẩm</th>
                <th className="px-4 py-3 font-semibold">Kênh</th>
                <th className="px-4 py-3 font-semibold text-right">Doanh thu</th>
                <th className="px-4 py-3 font-semibold text-right">Tổng phí</th>
                <th className="px-4 py-3 font-semibold text-right">Lãi ròng</th>
                <th className="px-4 py-3 font-semibold">Trạng thái</th>
                <th className="px-4 py-3 text-right"></th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
              {filtered.map((o) => {
                const m = calcOrderMetrics(o);
                return (
                  <tr
                    key={o.id}
                    className="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors"
                  >
                    <td className="px-4 py-3 font-mono text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                      {o.id}
                    </td>
                    <td className="px-4 py-3 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                      {formatDateVN(o.date)}
                    </td>
                    <td className="px-4 py-3 font-medium text-slate-900 dark:text-white whitespace-nowrap">
                      {o.customer}
                    </td>
                    <td className="px-4 py-3 text-slate-700 dark:text-slate-300 max-w-[200px] truncate">
                      {o.quantity}x {o.productName}
                    </td>
                    <td className="px-4 py-3">
                      <ChannelBadge channel={o.channel} />
                    </td>
                    <td className="px-4 py-3 text-right tabular-nums font-medium text-slate-900 dark:text-white">
                      {formatVND(m.netRevenue)}
                    </td>
                    <td className="px-4 py-3 text-right tabular-nums text-rose-500">
                      -{formatVND(m.totalFees)}
                    </td>
                    <td
                      className={`px-4 py-3 text-right tabular-nums font-semibold ${
                        m.netProfit >= 0
                          ? 'text-emerald-600 dark:text-emerald-400'
                          : 'text-rose-600 dark:text-rose-400'
                      }`}
                    >
                      {formatVND(m.netProfit, true)}
                    </td>
                    <td className="px-4 py-3">
                      <select
                        value={o.status}
                        onChange={(e) => updateOrderStatus(o.id, e.target.value)}
                        className={`rounded-full px-2.5 py-1 text-xs font-semibold border-0 cursor-pointer focus:outline-none ${STATUS_STYLES[o.status]}`}
                      >
                        {ORDER_STATUSES.map((st) => (
                          <option key={st} value={st} className="bg-white text-slate-900">
                            {st}
                          </option>
                        ))}
                      </select>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <button
                        onClick={() => deleteOrder(o.id)}
                        className="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition-colors"
                        title="Xóa đơn"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
                    </td>
                  </tr>
                );
              })}
              {filtered.length === 0 && (
                <tr>
                  <td colSpan={10} className="px-4 py-10 text-center text-slate-400">
                    Không tìm thấy đơn hàng nào phù hợp.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Add Order Modal */}
      <AnimatePresence>
        {showModal && (
          <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <motion.div
              initial={{ opacity: 0, scale: 0.96, y: 12 }}
              animate={{ opacity: 1, scale: 1, y: 0 }}
              exit={{ opacity: 0, scale: 0.96, y: 12 }}
              className="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl p-6"
            >
              <div className="flex items-center justify-between mb-4">
                <h2 className="text-lg font-bold text-slate-900 dark:text-white">Thêm đơn hàng mới</h2>
                <button
                  onClick={() => setShowModal(false)}
                  className="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                >
                  <X className="w-5 h-5" />
                </button>
              </div>
              <form onSubmit={handleSubmit} className="space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                      Khách hàng
                    </label>
                    <input
                      type="text"
                      value={customer}
                      onChange={(e) => setCustomer(e.target.value)}
                      placeholder="vd: Nguyễn Văn A"
                      className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                      Kênh bán (tự tính phí %)
                    </label>
                    <select
                      value={channel}
                      onChange={(e) => setChannel(e.target.value)}
                      className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
                    >
                      {CHANNELS.map((c) => (
                        <option key={c} value={c}>
                          {c} ({settings.channelFees[c] ?? 0}%)
                        </option>
                      ))}
                    </select>
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <div className="sm:col-span-2">
                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                      Sản phẩm
                    </label>
                    <select
                      value={productId}
                      onChange={(e) => setProductId(e.target.value)}
                      className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
                    >
                      {products.map((p) => (
                        <option key={p.id} value={p.id}>
                          {p.name} ({formatVND(p.salePrice)})
                        </option>
                      ))}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                      Số lượng
                    </label>
                    <input
                      type="number"
                      min="1"
                      value={quantity}
                      onChange={(e) => setQuantity(e.target.value)}
                      className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-3 gap-3">
                  <div>
                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                      Voucher / Giảm
                    </label>
                    <input
                      type="number"
                      min="0"
                      step="1000"
                      value={discount}
                      onChange={(e) => setDiscount(e.target.value)}
                      className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                      Phí Ship
                    </label>
                    <input
                      type="number"
                      min="0"
                      step="1000"
                      value={shippingFee}
                      onChange={(e) => setShippingFee(e.target.value)}
                      className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                      Trạng thái
                    </label>
                    <select
                      value={status}
                      onChange={(e) => setStatus(e.target.value)}
                      className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm"
                    >
                      {ORDER_STATUSES.map((st) => (
                        <option key={st} value={st}>
                          {st}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>

                {/* Live Profit Preview */}
                <div className="rounded-xl bg-slate-50 dark:bg-slate-800/80 p-3.5 flex items-center justify-between border border-slate-200/70 dark:border-slate-700">
                  <div className="text-xs text-slate-500 dark:text-slate-400">
                    <div>Phí sàn dự kiến: {formatVND(previewMetrics.platformFee)}</div>
                    <div>Doanh thu thuần: {formatVND(previewMetrics.netRevenue)}</div>
                  </div>
                  <div className="text-right">
                    <div className="text-xs text-slate-500 dark:text-slate-400">Lãi ròng dự kiến</div>
                    <div
                      className={`text-lg font-bold tabular-nums ${
                        previewMetrics.netProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600'
                      }`}
                    >
                      {formatVND(previewMetrics.netProfit, true)}
                    </div>
                  </div>
                </div>

                <div className="flex justify-end gap-2 pt-2">
                  <button
                    type="button"
                    onClick={() => setShowModal(false)}
                    className="h-10 px-4 rounded-xl text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                  >
                    Hủy
                  </button>
                  <button
                    type="submit"
                    className="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold"
                  >
                    Lưu đơn hàng
                  </button>
                </div>
              </form>
            </motion.div>
          </div>
        )}
      </AnimatePresence>
    </div>
  );
}
