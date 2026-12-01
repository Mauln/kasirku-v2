/**
 * Kasirku v2.0 — Accessible Toast Manager (Max 1 visible, aria-live="polite")
 */

import { el, qs } from "./dom.js";
import { appStore } from "./state.js";

let activeTimer = null;

function ensureToastRegion() {
  let region = qs("[data-toast-region]");
  if (!region) {
    region = el("div", {
      className: "toast-region",
      "data-toast-region": "true",
      "aria-live": "polite",
      "aria-atomic": "true",
    });
    document.body.appendChild(region);
  }
  return region;
}

export function dismissToast() {
  if (activeTimer) {
    clearTimeout(activeTimer);
    activeTimer = null;
  }
  const region = qs("[data-toast-region]");
  if (region) {
    region.replaceChildren();
  }
  appStore.setState({ activeToast: null });
}

export function showToast(options) {
  if (typeof document === "undefined") return;

  const {
    message = "",
    type = "info",
    duration = 4000,
    actionLabel = null,
    onAction = null,
  } = typeof options === "string" ? { message: options } : options || {};

  if (!message) return;

  dismissToast();
  const region = ensureToastRegion();

  const variantClass = ["success", "error", "warning", "info"].includes(type)
    ? `toast--${type}`
    : "toast--info";

  const children = [el("span", { className: "toast__message" }, message)];

  if (actionLabel && typeof onAction === "function") {
    children.push(
      el(
        "button",
        {
          type: "button",
          className: "toast__action",
          onClick: () => {
            onAction();
            dismissToast();
          },
        },
        actionLabel
      )
    );
  }

  children.push(
    el(
      "button",
      {
        type: "button",
        className: "toast__close",
        "aria-label": "Tutup notifikasi",
        onClick: () => dismissToast(),
      },
      "×"
    )
  );

  const toastEl = el(
    "div",
    {
      className: `toast ${variantClass}`,
      role: type === "error" ? "alert" : "status",
    },
    ...children
  );

  region.replaceChildren(toastEl);
  appStore.setState({ activeToast: { message, type } });

  if (duration > 0) {
    activeTimer = setTimeout(() => {
      dismissToast();
    }, duration);
  }
}

export function showImmutableToast(message = "Data telah dicatat (immutable)") {
  showToast({ message, type: "info", duration: 4000 });
}
