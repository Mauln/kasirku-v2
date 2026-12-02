/**
 * Kasirku v2.0 — Vanilla JS Entry Point (Sub-Fase 0C Design System & Core Engine)
 * Zero frameworks. Native ES2022 Modules only.
 */

import { on, patchHtmlFromTrustedPartial, qs } from "./core/dom.js";
import { initErrorBoundary } from "./core/errors.js";
import { apiFetch } from "./core/fetch.js";
import { initModalListeners, openModal } from "./core/modal.js";
import { render, renderNow } from "./core/render.js";
import { appStore } from "./core/state.js";
import { showToast } from "./core/toast.js";
import { initAuthHelpers } from "./modules/auth.js";
import { initGlobalSearch } from "./modules/global-search.js";
import { initOnboardingHelpers } from "./modules/onboarding.js";
import { formatRupiah } from "./utils/currency.js";
import { formatDateId } from "./utils/date.js";

function syncOnlineState() {
  const isOnline = typeof navigator !== "undefined" ? navigator.onLine : true;
  document.documentElement.dataset.offline = isOnline ? "false" : "true";
  appStore.setState({ isOnline });
}

function bindPartialTriggers() {
  on(document, "click", "[data-partial-url]", async (event, trigger) => {
    event.preventDefault();
    const url = trigger.getAttribute("data-partial-url");
    const targetSelector = trigger.getAttribute("data-partial-target");
    const target = targetSelector ? qs(targetSelector) : null;
    if (!url || !target) return;

    trigger.setAttribute("aria-busy", "true");
    try {
      const res = await apiFetch(url, { partial: true });
      if (typeof res.data === "string") {
        renderNow(() => patchHtmlFromTrustedPartial(target, res.data));
      }
    } catch (err) {
      showToast({
        message: err?.message || "Gagal memuat bagian halaman.",
        type: "error",
      });
    } finally {
      trigger.removeAttribute("aria-busy");
    }
  });
}

function bindPinPadControls() {
  on(document, "click", "[data-pin-pad] [data-pin-key]", (_event, button) => {
    const pad = button.closest("[data-pin-pad]");
    if (!pad) return;

    const maxLen = Number(pad.getAttribute("data-pin-length") || 6);
    const hiddenInput = qs('input[type="hidden"]', pad);
    const current = hiddenInput ? hiddenInput.value : "";
    const key = button.getAttribute("data-pin-key");

    let next = current;
    if (key === "clear") {
      next = "";
    } else if (key === "backspace") {
      next = current.slice(0, -1);
    } else if (/^\d$/.test(key || "") && current.length < maxLen) {
      next = current + key;
    }

    if (hiddenInput) {
      hiddenInput.value = next;
    }

    const dots = pad.querySelectorAll("[data-pin-dot]");
    dots.forEach((dot, idx) => {
      dot.classList.toggle("pin-pad__dot--filled", idx < next.length);
    });
  });
}

export function initApp() {
  const root = document.documentElement;
  initErrorBoundary();
  initModalListeners();
  initAuthHelpers();
  initGlobalSearch();
  initOnboardingHelpers();
  syncOnlineState();
  bindPartialTriggers();
  bindPinPadControls();

  window.addEventListener("online", () => {
    renderNow(() => {
      syncOnlineState();
      showToast({ message: "Koneksi pulih. Sinkronisasi siap.", type: "success" });
    });
  });

  window.addEventListener("offline", () => {
    render(() => {
      syncOnlineState();
      showToast({
        message: "Koneksi terputus. Mode offline aktif.",
        type: "warning",
      });
    });
  });

  window.addEventListener("kasirku:subscription-expired", () => {
    const blockingModal = document.getElementById("subscription-expired-modal");
    if (blockingModal) {
      openModal(blockingModal);
    } else {
      showToast({
        message: "Masa berlangganan berakhir. Silakan perpanjang paket.",
        type: "error",
      });
    }
  });

  root.dataset.kasirkuReady = "true";
}

export { apiFetch, appStore, formatDateId, formatRupiah, openModal, render, renderNow, showToast };

if (typeof document !== "undefined") {
  document.addEventListener("DOMContentLoaded", initApp);
}
