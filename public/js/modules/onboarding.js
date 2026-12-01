/**
 * Kasirku v2.0 — Onboarding Cascading Region & 6-Digit PIN Helpers (Sub-Fase 1B)
 */

function populateSelectOptions(selectEl, items, placeholder, selectedValue) {
  if (!selectEl) return;

  const options = [];
  const defaultOption = document.createElement("option");
  defaultOption.value = "";
  defaultOption.textContent = placeholder;
  options.push(defaultOption);

  items.forEach((item) => {
    const option = document.createElement("option");
    option.value = item;
    option.textContent = item;
    if (selectedValue && selectedValue === item) {
      option.selected = true;
    }
    options.push(option);
  });

  selectEl.replaceChildren(...options);
}

function bindCascadingRegions() {
  const container = document.querySelector("[data-region-tree]");
  if (!container) return;

  let tree = {};
  try {
    tree = JSON.parse(container.getAttribute("data-region-tree") || "{}");
  } catch {
    tree = {};
  }

  const provinceSelect = container.querySelector("[data-region-province]");
  const citySelect = container.querySelector("[data-region-city]");
  const districtSelect = container.querySelector("[data-region-district]");

  if (!provinceSelect || !citySelect || !districtSelect) return;

  const syncDistricts = (preferredDistrict = "") => {
    const province = provinceSelect.value;
    const city = citySelect.value;
    const districts =
      province && city && tree[province] && Array.isArray(tree[province][city])
        ? tree[province][city]
        : [];
    populateSelectOptions(districtSelect, districts, "Pilih Kecamatan...", preferredDistrict);
  };

  const syncCities = (preferredCity = "", preferredDistrict = "") => {
    const province = provinceSelect.value;
    const cities = province && tree[province] ? Object.keys(tree[province]) : [];
    populateSelectOptions(citySelect, cities, "Pilih Kota / Kabupaten...", preferredCity);
    syncDistricts(preferredDistrict);
  };

  provinceSelect.addEventListener("change", () => {
    syncCities("", "");
  });

  citySelect.addEventListener("change", () => {
    syncDistricts("");
  });

  const initialCity = citySelect.getAttribute("data-selected-city") || citySelect.value;
  const initialDistrict =
    districtSelect.getAttribute("data-selected-district") || districtSelect.value;

  if (provinceSelect.value) {
    syncCities(initialCity, initialDistrict);
  }
}

function bindPinNumericInputs() {
  document.querySelectorAll("[data-pin-input]").forEach((inputEl) => {
    inputEl.addEventListener("input", () => {
      const digitsOnly = String(inputEl.value || "")
        .replace(/\D/g, "")
        .slice(0, 6);
      if (inputEl.value !== digitsOnly) {
        inputEl.value = digitsOnly;
      }
    });
  });
}

export function initOnboardingHelpers() {
  bindCascadingRegions();
  bindPinNumericInputs();
}
