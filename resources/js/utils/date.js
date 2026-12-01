/**
 * Kasirku v2.0 — Date & Time Formatting Utilities (id-ID / Asia/Jakarta default)
 */

export function formatDateId(input, options = {}) {
  const date = input instanceof Date ? input : new Date(input);
  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    ...options,
  }).format(date);
}

export function formatDateTimeId(input) {
  const date = input instanceof Date ? input : new Date(input);
  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  }).format(date);
}

export function formatRemainingDays(targetInput, nowInput = new Date()) {
  const target = targetInput instanceof Date ? targetInput : new Date(targetInput);
  const now = nowInput instanceof Date ? nowInput : new Date(nowInput);
  if (Number.isNaN(target.getTime()) || Number.isNaN(now.getTime())) return 0;
  const diffMs = target.getTime() - now.getTime();
  return Math.max(0, Math.ceil(diffMs / 86_400_000));
}
