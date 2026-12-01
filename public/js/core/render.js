/**
 * Kasirku v2.0 — Debounced (80ms) & Immediate Render Engine (ARCHITECTURE.md §3.4)
 */

const DEBOUNCE_MS = 80;
const scheduledTimers = new WeakMap();

export function render(renderFn, delayMs = DEBOUNCE_MS) {
  if (typeof renderFn !== "function") return;

  const existingTimer = scheduledTimers.get(renderFn);
  if (existingTimer) {
    clearTimeout(existingTimer);
  }

  const timer = setTimeout(() => {
    scheduledTimers.delete(renderFn);
    renderNow(renderFn);
  }, delayMs);

  scheduledTimers.set(renderFn, timer);
}

export function renderNow(renderFn) {
  if (typeof renderFn !== "function") return;

  const existingTimer = scheduledTimers.get(renderFn);
  if (existingTimer) {
    clearTimeout(existingTimer);
    scheduledTimers.delete(renderFn);
  }

  if (typeof requestAnimationFrame === "function") {
    requestAnimationFrame(() => renderFn());
  } else {
    renderFn();
  }
}

export function cancelPendingRender(renderFn) {
  const existingTimer = scheduledTimers.get(renderFn);
  if (existingTimer) {
    clearTimeout(existingTimer);
    scheduledTimers.delete(renderFn);
  }
}
