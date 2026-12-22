/**
 * Lọc dữ liệu theo khoảng thời gian được chọn trên Header
 */
export function isInDateRange(isoDate, range) {
  const d = new Date(isoDate);
  const now = new Date();
  const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  const dateOnly = new Date(d.getFullYear(), d.getMonth(), d.getDate());

  switch (range) {
    case 'today':
      return dateOnly.getTime() === startOfToday.getTime();
    case '7d': {
      const start = new Date(startOfToday);
      start.setDate(start.getDate() - 6);
      return dateOnly >= start && dateOnly <= startOfToday;
    }
    case '30d': {
      const start = new Date(startOfToday);
      start.setDate(start.getDate() - 29);
      return dateOnly >= start && dateOnly <= startOfToday;
    }
    case 'month': {
      return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
    }
    default:
      return true;
  }
}

/**
 * Tính toán doanh thu, tổng phí, giá vốn và lợi nhuận ròng của 1 đơn hàng
 */
export function calcOrderMetrics(order) {
  const grossRevenue = (order.unitPrice || 0) * (order.quantity || 0);
  const discount = order.discount || 0;
  const isReturned = order.status === 'Hoàn/Hủy';
  const netRevenue = isReturned ? 0 : Math.max(0, grossRevenue - discount);
  const cogs = isReturned ? 0 : (order.unitCost || 0) * (order.quantity || 0);
  const platformFee = order.platformFee || 0;
  const shippingFee = order.shippingFee || 0;
  const totalFees = platformFee + shippingFee + discount;
  const netProfit = isReturned
    ? -(platformFee + shippingFee)
    : netRevenue - cogs - platformFee - shippingFee;

  return {
    grossRevenue,
    discount,
    netRevenue,
    cogs,
    platformFee,
    shippingFee,
    totalFees,
    netProfit,
    isReturned,
  };
}

/**
 * Tính toán tổng hợp P&L từ danh sách đơn hàng và chi phí đã lọc
 */
export function calcPnLSummary(orders, expenses) {
  let grossRevenue = 0;
  let returnsAndDiscounts = 0;
  let netRevenue = 0;
  let cogs = 0;
  let platformFees = 0;
  let shippingFees = 0;

  let successCount = 0;
  let shippingCount = 0;
  let processingCount = 0;
  let returnedCount = 0;

  orders.forEach((order) => {
    const m = calcOrderMetrics(order);
    grossRevenue += m.grossRevenue;
    if (m.isReturned) {
      returnsAndDiscounts += m.grossRevenue;
      returnedCount += 1;
    } else {
      returnsAndDiscounts += m.discount;
      netRevenue += m.netRevenue;
      cogs += m.cogs;
    }
    platformFees += m.platformFee;
    shippingFees += m.shippingFee;

    if (order.status === 'Thành công') successCount += 1;
    else if (order.status === 'Đang giao') shippingCount += 1;
    else if (order.status === 'Đang xử lý') processingCount += 1;
  });

  const adsExpenses = expenses
    .filter((e) => e.group === 'Quảng cáo')
    .reduce((sum, e) => sum + (Number(e.amount) || 0), 0);
  const operatingExpenses = expenses
    .filter((e) => e.group === 'Vận hành')
    .reduce((sum, e) => sum + (Number(e.amount) || 0), 0);

  const grossProfit = netRevenue - cogs;
  const platformAndShipping = platformFees + shippingFees;
  const totalAdsAndOps = adsExpenses + operatingExpenses;
  const totalCosts = cogs + platformAndShipping + totalAdsAndOps;
  const netProfit = grossProfit - platformAndShipping - totalAdsAndOps;
  const netMargin = netRevenue > 0 ? (netProfit / netRevenue) * 100 : 0;

  return {
    grossRevenue,
    returnsAndDiscounts,
    netRevenue,
    cogs,
    grossProfit,
    platformFees,
    shippingFees,
    platformAndShipping,
    adsExpenses,
    operatingExpenses,
    totalAdsAndOps,
    totalCosts,
    netProfit,
    netMargin,
    orderCounts: {
      total: orders.length,
      success: successCount,
      shipping: shippingCount,
      processing: processingCount,
      returned: returnedCount,
    },
  };
}
