import React, { createContext, useContext, useState, useEffect, useMemo, useCallback, useRef } from 'react';
import {
  INITIAL_PRODUCTS,
  INITIAL_ORDERS,
  INITIAL_EXPENSES,
  DEFAULT_SETTINGS,
  RANDOM_CUSTOMERS,
  CHANNELS,
} from '../data/mockData';
import { isInDateRange, calcOrderMetrics, calcPnLSummary } from '../utils/calculations';
import { formatVND } from '../utils/format';

const STORAGE_KEY = 'shopprofit_state_v1';

const ShopProfitContext = createContext(null);

function loadSavedState() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) return null;
    return JSON.parse(raw);
  } catch {
    return null;
  }
}

export function ShopProfitProvider({ children }) {
  const saved = useMemo(() => loadSavedState(), []);

  const [products, setProducts] = useState(saved?.products ?? INITIAL_PRODUCTS);
  const [orders, setOrders] = useState(saved?.orders ?? INITIAL_ORDERS);
  const [expenses, setExpenses] = useState(saved?.expenses ?? INITIAL_EXPENSES);
  const [settings, setSettings] = useState(saved?.settings ?? DEFAULT_SETTINGS);
  const [darkMode, setDarkMode] = useState(saved?.darkMode ?? false);

  const [dateRange, setDateRange] = useState('30d');
  const [searchQuery, setSearchQuery] = useState('');
  const [liveMode, setLiveMode] = useState(false);
  const [activeTab, setActiveTab] = useState('dashboard');
  const [toasts, setToasts] = useState([]);

  const toastIdRef = useRef(0);

  // Sync to localStorage
  useEffect(() => {
    try {
      localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify({ products, orders, expenses, settings, darkMode })
      );
    } catch {
      // ignore quota errors
    }
  }, [products, orders, expenses, settings, darkMode]);

  // Apply Dark Mode class to <html>
  useEffect(() => {
    const root = document.documentElement;
    if (darkMode) root.classList.add('dark');
    else root.classList.remove('dark');
  }, [darkMode]);

  const addToast = useCallback((message, type = 'success') => {
    const id = ++toastIdRef.current;
    setToasts((prev) => [...prev.slice(-3), { id, message, type }]);
    setTimeout(() => {
      setToasts((prev) => prev.filter((t) => t.id !== id));
    }, 3500);
  }, []);

  const removeToast = useCallback((id) => {
    setToasts((prev) => prev.filter((t) => t.id !== id));
  }, []);

  // Live Mode simulation
  useEffect(() => {
    if (!liveMode || products.length === 0) return;
    const interval = setInterval(() => {
      const product = products[Math.floor(Math.random() * products.length)];
      const customer = RANDOM_CUSTOMERS[Math.floor(Math.random() * RANDOM_CUSTOMERS.length)];
      const channel = CHANNELS[Math.floor(Math.random() * 3)]; // Shopee, TikTok Shop, Lazada
      const quantity = Math.floor(Math.random() * 2) + 1;
      const feePct = settings.channelFees[channel] ?? 9;
      const gross = product.salePrice * quantity;
      const discount = Math.random() > 0.5 ? 10000 : 0;
      const platformFee = Math.round((gross * feePct) / 100);
      const shippingFee = 20000;
      const newOrder = {
        id: `SP${Math.floor(3000 + Math.random() * 6999)}`,
        date: new Date().toISOString(),
        customer,
        productId: product.id,
        productName: product.name,
        quantity,
        channel,
        unitPrice: product.salePrice,
        unitCost: product.costPrice,
        discount,
        platformFee,
        shippingFee,
        status: 'Thành công',
      };
      const metrics = calcOrderMetrics(newOrder);
      setOrders((prev) => [newOrder, ...prev]);
      addToast(
        `Đơn mới ${channel}: ${customer} đặt ${quantity}x ${product.name.split(' ').slice(0, 3).join(' ')} (Lãi ${formatVND(metrics.netProfit, true)})`,
        'live'
      );
    }, 5500);
    return () => clearInterval(interval);
  }, [liveMode, products, settings.channelFees, addToast]);

  // Filtered data by dateRange
  const filteredOrders = useMemo(
    () => orders.filter((o) => isInDateRange(o.date, dateRange)),
    [orders, dateRange]
  );

  const filteredExpenses = useMemo(
    () => expenses.filter((e) => isInDateRange(e.date, dateRange)),
    [expenses, dateRange]
  );

  const pnl = useMemo(
    () => calcPnLSummary(filteredOrders, filteredExpenses),
    [filteredOrders, filteredExpenses]
  );

  const pendingOrdersCount = useMemo(
    () => orders.filter((o) => o.status === 'Đang xử lý').length,
    [orders]
  );

  // CRUD Orders
  const addOrder = useCallback(
    (orderData) => {
      const id = `SP${Math.floor(3000 + Math.random() * 6999)}`;
      const newOrder = {
        ...orderData,
        id,
        date: orderData.date || new Date().toISOString(),
      };
      setOrders((prev) => [newOrder, ...prev]);
      if (orderData.status !== 'Hoàn/Hủy') {
        setProducts((prev) =>
          prev.map((p) =>
            p.id === orderData.productId
              ? { ...p, stock: Math.max(0, p.stock - orderData.quantity) }
              : p
          )
        );
      }
      addToast(`Đã thêm đơn hàng ${id} thành công!`);
    },
    [addToast]
  );

  const updateOrderStatus = useCallback(
    (orderId, status) => {
      setOrders((prev) => prev.map((o) => (o.id === orderId ? { ...o, status } : o)));
      addToast(`Đã cập nhật trạng thái đơn ${orderId} → ${status}`);
    },
    [addToast]
  );

  const deleteOrder = useCallback(
    (orderId) => {
      setOrders((prev) => prev.filter((o) => o.id !== orderId));
      addToast(`Đã xóa đơn hàng ${orderId}`, 'info');
    },
    [addToast]
  );

  // CRUD Products
  const addProduct = useCallback(
    (productData) => {
      const id = `sp-${Date.now()}`;
      setProducts((prev) => [{ ...productData, id }, ...prev]);
      addToast(`Đã thêm sản phẩm "${productData.name}"`);
    },
    [addToast]
  );

  const updateProduct = useCallback(
    (id, updates) => {
      setProducts((prev) => prev.map((p) => (p.id === id ? { ...p, ...updates } : p)));
      addToast('Đã cập nhật thông tin sản phẩm');
    },
    [addToast]
  );

  const adjustStock = useCallback((id, delta) => {
    setProducts((prev) =>
      prev.map((p) => (p.id === id ? { ...p, stock: Math.max(0, p.stock + delta) } : p))
    );
  }, []);

  const deleteProduct = useCallback(
    (id) => {
      setProducts((prev) => prev.filter((p) => p.id !== id));
      addToast('Đã xóa sản phẩm khỏi kho', 'info');
    },
    [addToast]
  );

  // CRUD Expenses
  const addExpense = useCallback(
    (expenseData) => {
      const id = `ex-${Date.now()}`;
      setExpenses((prev) => [{ ...expenseData, id }, ...prev]);
      addToast(`Đã ghi nhận khoản chi "${expenseData.category}"`);
    },
    [addToast]
  );

  const deleteExpense = useCallback(
    (id) => {
      setExpenses((prev) => prev.filter((e) => e.id !== id));
      addToast('Đã xóa khoản chi phí', 'info');
    },
    [addToast]
  );

  // Settings
  const updateSettings = useCallback(
    (nextSettings) => {
      setSettings(nextSettings);
      addToast('Đã lưu cài đặt hệ thống!');
    },
    [addToast]
  );

  const resetDemoData = useCallback(() => {
    setProducts(INITIAL_PRODUCTS);
    setOrders(INITIAL_ORDERS);
    setExpenses(INITIAL_EXPENSES);
    setSettings(DEFAULT_SETTINGS);
    addToast('Đã khôi phục dữ liệu mẫu ban đầu!');
  }, [addToast]);

  const clearAllData = useCallback(() => {
    setProducts([]);
    setOrders([]);
    setExpenses([]);
    addToast('Đã xóa toàn bộ dữ liệu', 'info');
  }, [addToast]);

  const value = {
    products,
    orders,
    expenses,
    settings,
    darkMode,
    setDarkMode,
    dateRange,
    setDateRange,
    searchQuery,
    setSearchQuery,
    liveMode,
    setLiveMode,
    activeTab,
    setActiveTab,
    filteredOrders,
    filteredExpenses,
    pnl,
    pendingOrdersCount,
    addOrder,
    updateOrderStatus,
    deleteOrder,
    addProduct,
    updateProduct,
    adjustStock,
    deleteProduct,
    addExpense,
    deleteExpense,
    updateSettings,
    resetDemoData,
    clearAllData,
    toasts,
    addToast,
    removeToast,
  };

  return <ShopProfitContext.Provider value={value}>{children}</ShopProfitContext.Provider>;
}

export function useShopProfit() {
  const ctx = useContext(ShopProfitContext);
  if (!ctx) throw new Error('useShopProfit must be used inside ShopProfitProvider');
  return ctx;
}
