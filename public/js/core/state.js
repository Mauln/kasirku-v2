/**
 * Kasirku v2.0 — Reactive Vanilla State Container (ARCHITECTURE.md §3.4)
 */

export function createStore(initialState = {}) {
  let state = { ...initialState };
  const listeners = new Set();

  function getState() {
    return state;
  }

  function setState(updater) {
    const patch = typeof updater === "function" ? updater(state) : updater;
    if (!patch || typeof patch !== "object") return state;

    state = { ...state, ...patch };
    listeners.forEach((listener) => {
      try {
        listener(state);
      } catch (err) {
        console.error("[Kasirku Store] Listener error:", err);
      }
    });
    return state;
  }

  function subscribe(listener) {
    if (typeof listener !== "function") {
      return () => {};
    }
    listeners.add(listener);
    return () => listeners.delete(listener);
  }

  return {
    getState,
    setState,
    subscribe,
  };
}

export const appStore = createStore({
  cart: [],
  products: [],
  user: null,
  holdOrders: [],
  offlineQueue: [],
  isOnline: typeof navigator !== "undefined" ? navigator.onLine : true,
  activeModalId: null,
  activeToast: null,
});
