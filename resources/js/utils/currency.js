/**
 * Kasirku v2.0 — Indonesian Rupiah Formatting Utilities
 */

const IDR_FORMATTER = new Intl.NumberFormat("id-ID", {
  maximumFractionDigits: 0,
});

export function formatRupiah(amount, options = {}) {
  const { withPrefix = true, compact = false } = options;
  const numeric = Number(amount);
  const safeValue = Number.isFinite(numeric) ? Math.round(numeric) : 0;

  if (compact && Math.abs(safeValue) >= 1_000_000) {
    const millions = (safeValue / 1_000_000).toFixed(2).replace(/\.?0+$/, "");
    return withPrefix ? `Rp ${millions}jt` : `${millions}jt`;
  }

  if (compact && Math.abs(safeValue) >= 10_000) {
    const thousands = Math.round(safeValue / 1_000);
    return withPrefix ? `Rp ${thousands}rb` : `${thousands}rb`;
  }

  const formatted = IDR_FORMATTER.format(Math.abs(safeValue));
  const sign = safeValue < 0 ? "-" : "";
  return withPrefix ? `${sign}Rp ${formatted}` : `${sign}${formatted}`;
}

export function parseRupiah(raw) {
  if (typeof raw === "number") {
    return Number.isFinite(raw) ? Math.round(raw) : 0;
  }
  const digits = String(raw ?? "").replace(/[^\d-]/g, "");
  const parsed = Number.parseInt(digits, 10);
  return Number.isFinite(parsed) ? parsed : 0;
}
