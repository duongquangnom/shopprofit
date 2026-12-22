import React from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { CheckCircle2, Radio, Info, X } from 'lucide-react';
import { useShopProfit } from '../context/ShopProfitContext';

export default function ToastContainer() {
  const { toasts, removeToast } = useShopProfit();

  return (
    <div className="fixed right-4 bottom-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none">
      <AnimatePresence>
        {toasts.map((toast) => {
          const isLive = toast.type === 'live';
          const isInfo = toast.type === 'info';
          return (
            <motion.div
              key={toast.id}
              initial={{ opacity: 0, y: 16, scale: 0.96 }}
              animate={{ opacity: 1, y: 0, scale: 1 }}
              exit={{ opacity: 0, x: 24, scale: 0.96 }}
              transition={{ duration: 0.2 }}
              className={`pointer-events-auto flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 shadow-lg backdrop-blur-md text-sm ${
                isLive
                  ? 'bg-emerald-950/95 text-emerald-50 border-emerald-700/70 dark:bg-emerald-900/95'
                  : 'bg-white/95 text-slate-800 border-slate-200 dark:bg-slate-900/95 dark:text-slate-100 dark:border-slate-700'
              }`}
            >
              {isLive ? (
                <Radio className="w-4 h-4 text-emerald-400 shrink-0 mt-0.5 animate-pulse" />
              ) : isInfo ? (
                <Info className="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" />
              ) : (
                <CheckCircle2 className="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" />
              )}
              <span className="flex-1 leading-snug">{toast.message}</span>
              <button
                onClick={() => removeToast(toast.id)}
                className="opacity-60 hover:opacity-100 transition-opacity"
              >
                <X className="w-4 h-4" />
              </button>
            </motion.div>
          );
        })}
      </AnimatePresence>
    </div>
  );
}
