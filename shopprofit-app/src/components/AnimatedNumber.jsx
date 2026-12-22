import React, { useEffect, useRef, useState } from 'react';
import { formatVND } from '../utils/format';

export default function AnimatedNumber({ value, format = 'vnd', duration = 600, className = '' }) {
  const [display, setDisplay] = useState(value);
  const prevRef = useRef(0);

  useEffect(() => {
    const start = prevRef.current;
    const end = Number(value) || 0;
    const startTime = performance.now();

    let rafId;
    const step = (now) => {
      const progress = Math.min((now - startTime) / duration, 1);
      // easeOutCubic
      const eased = 1 - Math.pow(1 - progress, 3);
      const current = start + (end - start) * eased;
      setDisplay(current);
      if (progress < 1) {
        rafId = requestAnimationFrame(step);
      } else {
        prevRef.current = end;
      }
    };

    rafId = requestAnimationFrame(step);
    return () => cancelAnimationFrame(rafId);
  }, [value, duration]);

  const text =
    format === 'vnd'
      ? formatVND(display)
      : format === 'percent'
        ? `${display.toFixed(1)}%`
        : Math.round(display).toLocaleString('vi-VN');

  return <span className={`tabular-nums ${className}`}>{text}</span>;
}
