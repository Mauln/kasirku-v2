/**
 * Kasirku v2.0 — Accessible Modal & Bottom Sheet Manager (Focus Trap + Critical Guard)
 */

import { qsa } from "./dom.js";
import { appStore } from "./state.js";

const FOCUSABLE_SELECTOR =
  'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

let lastTriggerElement = null;
let activeModalElement = null;

function isCriticalModal(modalEl) {
  return modalEl?.dataset?.critical === "true";
}

function handleKeydown(event) {
  if (!activeModalElement) return;

  if (event.key === "Escape" && !isCriticalModal(activeModalElement)) {
    event.preventDefault();
    closeModal(activeModalElement);
    return;
  }

  if (event.key === "Tab") {
    const focusables = qsa(FOCUSABLE_SELECTOR, activeModalElement).filter(
      (node) => node.offsetParent !== null
    );
    if (focusables.length === 0) {
      event.preventDefault();
      return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }
}

export function openModal(modalOrId, trigger = null) {
  if (typeof document === "undefined") return;
  const modalEl = typeof modalOrId === "string" ? document.getElementById(modalOrId) : modalOrId;
  if (!modalEl) return;

  if (activeModalElement && activeModalElement !== modalEl) {
    closeModal(activeModalElement);
  }

  lastTriggerElement = trigger || document.activeElement;
  activeModalElement = modalEl;

  modalEl.classList.add("modal--open");
  modalEl.setAttribute("aria-hidden", "false");
  document.body.classList.add("modal-scroll-lock");
  document.addEventListener("keydown", handleKeydown);

  appStore.setState({ activeModalId: modalEl.id || null });

  const focusables = qsa(FOCUSABLE_SELECTOR, modalEl);
  if (focusables.length > 0) {
    focusables[0].focus();
  }
}

export function closeModal(modalOrId = activeModalElement) {
  if (typeof document === "undefined") return;
  const modalEl = typeof modalOrId === "string" ? document.getElementById(modalOrId) : modalOrId;
  if (!modalEl) return;

  modalEl.classList.remove("modal--open");
  modalEl.setAttribute("aria-hidden", "true");
  document.body.classList.remove("modal-scroll-lock");
  document.removeEventListener("keydown", handleKeydown);

  if (activeModalElement === modalEl) {
    activeModalElement = null;
  }

  appStore.setState({ activeModalId: null });

  if (lastTriggerElement && typeof lastTriggerElement.focus === "function") {
    lastTriggerElement.focus();
  }
  lastTriggerElement = null;
}

export function initModalListeners() {
  if (typeof document === "undefined") return;

  document.addEventListener("click", (event) => {
    const opener = event.target?.closest?.("[data-modal-open]");
    if (opener) {
      event.preventDefault();
      openModal(opener.getAttribute("data-modal-open"), opener);
      return;
    }

    const closer = event.target?.closest?.("[data-modal-close]");
    if (closer) {
      const parentModal = closer.closest(".modal");
      if (parentModal) {
        event.preventDefault();
        closeModal(parentModal);
      }
      return;
    }

    if (activeModalElement && event.target === activeModalElement) {
      if (!isCriticalModal(activeModalElement)) {
        closeModal(activeModalElement);
      }
    }
  });
}
