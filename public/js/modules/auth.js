/**
 * Kasirku v2.0 — Vanilla Auth & MFA Helpers (Copy Secret, Recovery Export, Password Policy Hint)
 */

import { on } from "../core/dom.js";
import { showToast } from "../core/toast.js";

function downloadTextFile(filename, content) {
  const blob = new Blob([content], { type: "text/plain;charset=utf-8" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
}

export function initAuthHelpers() {
  if (typeof document === "undefined") return;

  on(document, "click", "[data-copy-target]", async (_event, button) => {
    const selector = button.getAttribute("data-copy-target");
    const sourceEl = selector ? document.querySelector(selector) : null;
    const text = sourceEl ? sourceEl.textContent?.trim() || "" : "";
    if (!text) return;

    try {
      await navigator.clipboard.writeText(text);
      showToast({ message: "Berhasil disalin ke clipboard.", type: "success" });
    } catch {
      showToast({ message: "Salin manual kode yang tampil di layar.", type: "info" });
    }
  });

  on(document, "click", "[data-download-recovery]", () => {
    const items = Array.from(document.querySelectorAll("[data-recovery-code]")).map(
      (node, index) => `${index + 1}. ${node.textContent?.trim() || ""}`
    );
    if (items.length === 0) return;

    const content = [
      "Kasirku Backoffice — 10 Single-Use MFA Recovery Codes",
      "Simpan di tempat aman. Setiap kode hanya dapat dipakai satu kali.",
      "",
      ...items,
    ].join("\n");

    downloadTextFile("kasirku-mfa-recovery-codes.txt", content);
    showToast({ message: "File recovery codes berhasil diunduh.", type: "success" });
  });

  on(document, "input", "[data-password-policy-input]", (_event, input) => {
    const val = input.value || "";
    const statusEl = document.querySelector("[data-password-policy-status]");
    if (!statusEl) return;

    const hasLength = val.length >= 8 && val.length <= 20;
    const hasLetter = /[A-Za-z]/.test(val);
    const hasDigit = /\d/.test(val);
    const hasSymbol = /[^A-Za-z0-9]/.test(val);

    const passed = hasLength && hasLetter && hasDigit && hasSymbol;
    statusEl.textContent = passed
      ? "Kata sandi memenuhi kebijakan keamanan (8–20 karakter, huruf, angka, simbol)."
      : "Wajib 8–20 karakter dengan minimal 1 huruf, 1 angka, dan 1 simbol.";
    statusEl.className = passed ? "field__hint text-success" : "field__error";
  });
}
