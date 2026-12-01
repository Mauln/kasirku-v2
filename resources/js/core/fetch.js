/**
 * Kasirku v2.0 — Fetch Wrapper (CSRF, X-Partial, Subscription Expired & Error Handling)
 */

import { isSafeUrl } from "../utils/sanitize.js";
import { showToast } from "./toast.js";

export function getCsrfToken() {
  if (typeof document === "undefined") return "";
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute("content") || "" : "";
}

export class ApiError extends Error {
  constructor(message, status, payload = null) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.payload = payload;
  }
}

export async function apiFetch(url, options = {}) {
  if (!isSafeUrl(url)) {
    throw new ApiError("URL tidak valid", 400);
  }

  const {
    method = "GET",
    body = null,
    headers = {},
    partial = false,
    signal = undefined,
  } = options;

  const requestHeaders = new Headers(headers);
  requestHeaders.set("X-Requested-With", "XMLHttpRequest");

  const csrfToken = getCsrfToken();
  if (csrfToken && method.toUpperCase() !== "GET") {
    requestHeaders.set("X-CSRF-TOKEN", csrfToken);
  }

  if (partial) {
    requestHeaders.set("X-Partial", "true");
    requestHeaders.set("Accept", "text/html, application/json");
  } else if (!requestHeaders.has("Accept")) {
    requestHeaders.set("Accept", "application/json");
  }

  let finalBody = body;
  if (body && typeof body === "object" && !(body instanceof FormData)) {
    requestHeaders.set("Content-Type", "application/json");
    finalBody = JSON.stringify(body);
  }

  const response = await fetch(url, {
    method,
    headers: requestHeaders,
    body: finalBody,
    credentials: "same-origin",
    signal,
  });

  const contentType = response.headers.get("content-type") || "";
  const isJson = contentType.includes("application/json");
  const payload = isJson ? await response.json().catch(() => null) : await response.text();

  if (!response.ok) {
    if (response.status === 403 && payload?.code === "SUBSCRIPTION_EXPIRED") {
      window.dispatchEvent(new CustomEvent("kasirku:subscription-expired", { detail: payload }));
    } else if (response.status === 419) {
      showToast({
        message: "Sesi keamanan berakhir. Muat ulang halaman untuk melanjutkan.",
        type: "warning",
      });
    } else if (response.status === 429) {
      showToast({
        message: "Terlalu banyak permintaan. Silakan tunggu sebentar.",
        type: "warning",
      });
    }

    const msg =
      (typeof payload === "object" && payload?.message) || `Permintaan gagal (${response.status})`;
    throw new ApiError(msg, response.status, payload);
  }

  return {
    status: response.status,
    isPartial: response.headers.get("X-Partial-Response") === "true",
    data: payload,
  };
}
