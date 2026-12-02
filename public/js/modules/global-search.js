/**
 * Kasirku v2.0 — Global Search Command Palette (Ctrl+K / Cmd+K)
 * Pure ES2022 module with 300ms debounce, AbortController, and X-Partial HTML patching.
 */

import { on, patchHtmlFromTrustedPartial, patchText, qs } from "../core/dom.js";
import { apiFetch } from "../core/fetch.js";
import { openModal } from "../core/modal.js";

const SEARCH_DEBOUNCE_MS = 300;
const SEARCH_ENDPOINT = "/app/api/partials/search/results";

let debounceTimer = null;
let activeController = null;

function openGlobalSearchPalette(trigger = null) {
  const modal = document.getElementById("global-search-modal");
  if (!modal) return;

  openModal(modal, trigger);
  const input = qs("[data-global-search-input]", modal);
  if (input) {
    input.focus();
    input.select();
  }
}

async function fetchSearchResults(query, resultsContainer, statusContainer) {
  if (activeController) {
    activeController.abort();
  }
  activeController = new AbortController();

  const trimmed = String(query || "").trim();
  const url = `${SEARCH_ENDPOINT}?q=${encodeURIComponent(trimmed)}`;

  patchText(statusContainer, trimmed ? "Mencari data..." : "");

  try {
    const response = await apiFetch(url, {
      partial: true,
      signal: activeController.signal,
    });

    if (typeof response.data === "string") {
      patchHtmlFromTrustedPartial(resultsContainer, response.data);
    }
    patchText(statusContainer, "");
  } catch (error) {
    if (error?.name === "AbortError") {
      return;
    }
    patchText(statusContainer, error?.message || "Gagal memuat hasil pencarian.");
  }
}

export function initGlobalSearch() {
  if (typeof document === "undefined") return;

  const modal = document.getElementById("global-search-modal");
  if (!modal) return;

  const input = qs("[data-global-search-input]", modal);
  const resultsContainer = qs("[data-global-search-results]", modal);
  const statusContainer = qs("[data-global-search-status]", modal);

  on(document, "click", "[data-global-search-open]", (_event, trigger) => {
    openGlobalSearchPalette(trigger);
  });

  document.addEventListener("keydown", (event) => {
    const isShortcut = (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k";
    if (!isShortcut) return;

    event.preventDefault();
    openGlobalSearchPalette(document.activeElement);
  });

  if (input && resultsContainer) {
    input.addEventListener("input", () => {
      if (debounceTimer) {
        window.clearTimeout(debounceTimer);
      }

      const currentQuery = input.value;
      debounceTimer = window.setTimeout(() => {
        fetchSearchResults(currentQuery, resultsContainer, statusContainer);
      }, SEARCH_DEBOUNCE_MS);
    });
  }
}
