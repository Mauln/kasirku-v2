/**
 * Kasirku v2.0 — Safe DOM Mutation Helpers (ARCHITECTURE.md §3.4)
 * Strictly uses createElement & textContent — zero dynamic innerHTML.
 */

export function qs(selector, root = document) {
  if (!root || typeof root.querySelector !== "function") return null;
  return root.querySelector(selector);
}

export function qsa(selector, root = document) {
  if (!root || typeof root.querySelectorAll !== "function") return [];
  return Array.from(root.querySelectorAll(selector));
}

export function el(tag, attrs = {}, ...children) {
  const node = document.createElement(tag);

  Object.entries(attrs || {}).forEach(([key, value]) => {
    if (value == null || value === false) return;

    if (key === "className") {
      node.className = String(value);
    } else if (key === "dataset" && typeof value === "object") {
      Object.entries(value).forEach(([dataKey, dataVal]) => {
        if (dataVal != null) node.dataset[dataKey] = String(dataVal);
      });
    } else if (key.startsWith("on") && typeof value === "function") {
      node.addEventListener(key.slice(2).toLowerCase(), value);
    } else if (value === true) {
      node.setAttribute(key, "");
    } else {
      node.setAttribute(key, String(value));
    }
  });

  children.flat(Infinity).forEach((child) => {
    if (child == null || child === false) return;
    if (child instanceof Node) {
      node.appendChild(child);
    } else {
      node.appendChild(document.createTextNode(String(child)));
    }
  });

  return node;
}

export function on(target, eventName, selectorOrHandler, maybeHandler) {
  if (!target) return () => {};

  if (typeof selectorOrHandler === "function") {
    target.addEventListener(eventName, selectorOrHandler);
    return () => target.removeEventListener(eventName, selectorOrHandler);
  }

  const selector = selectorOrHandler;
  const handler = maybeHandler;
  if (typeof handler !== "function") return () => {};

  const delegated = (event) => {
    const matched = event.target?.closest?.(selector);
    if (matched && target.contains(matched)) {
      handler(event, matched);
    }
  };

  target.addEventListener(eventName, delegated);
  return () => target.removeEventListener(eventName, delegated);
}

export function patchText(target, text) {
  const element = typeof target === "string" ? qs(target) : target;
  if (!element) return;
  const next = text == null ? "" : String(text);
  if (element.textContent !== next) {
    element.textContent = next;
  }
}

export function patchHtmlFromTrustedPartial(container, htmlString) {
  if (!container) return;
  const doc = new DOMParser().parseFromString(String(htmlString ?? ""), "text/html");
  const fragment = document.createDocumentFragment();
  while (doc.body.firstChild) {
    fragment.appendChild(doc.body.firstChild);
  }
  container.replaceChildren(fragment);
}
