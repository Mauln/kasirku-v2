/**
 * Kasirku v2.0 — Global Client Error Boundary & Safe Reporting
 */

import { getCsrfToken } from "./fetch.js";

const REPORTED_KEYS = new Set();
const MAX_REPORTED_PER_SESSION = 10;

export function reportClientError(payload) {
  if (typeof window === "undefined") return;
  if (REPORTED_KEYS.size >= MAX_REPORTED_PER_SESSION) return;

  const dedupeKey = `${payload.type}:${payload.message}:${payload.source || ""}`;
  if (REPORTED_KEYS.has(dedupeKey)) return;
  REPORTED_KEYS.add(dedupeKey);

  const endpoint =
    document.querySelector('meta[name="error-report-url"]')?.getAttribute("content") ||
    "/app/api/errors/report";

  const safePayload = {
    type: String(payload.type || "error").slice(0, 40),
    message: String(payload.message || "Unknown client error").slice(0, 300),
    source: String(payload.source || window.location.pathname).slice(0, 200),
    line: Number(payload.line || 0),
    column: Number(payload.column || 0),
    url: window.location.pathname,
    timestamp: new Date().toISOString(),
  };

  try {
    fetch(endpoint, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-TOKEN": getCsrfToken(),
      },
      body: JSON.stringify(safePayload),
      keepalive: true,
    }).catch(() => {});
  } catch (err) {
    console.error("[Kasirku ErrorBoundary]", err);
  }
}

export function initErrorBoundary() {
  if (typeof window === "undefined") return;

  window.addEventListener("error", (event) => {
    reportClientError({
      type: "window_error",
      message: event.message || "Script error",
      source: event.filename || "",
      line: event.lineno,
      column: event.colno,
    });
  });

  window.addEventListener("unhandledrejection", (event) => {
    const reason = event.reason;
    reportClientError({
      type: "unhandled_rejection",
      message: reason instanceof Error ? reason.message : String(reason || "Promise rejected"),
    });
  });
}
