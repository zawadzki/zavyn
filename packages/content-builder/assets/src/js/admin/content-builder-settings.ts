(function () {
  const ready = (fn: () => void) =>
    document.readyState === "loading"
      ? document.addEventListener("DOMContentLoaded", fn)
      : fn();

  const titleCase = (s: string) =>
    (s || "")
      .replace(/[_-]+/g, " ")
      .replace(/\b\w/g, (m) => m.toUpperCase());

  const I18N: Record<string, string> =
    (window as any).ZavynContentBuilderI18n?.groups || {};

  const t = (key: string) => I18N[key] || titleCase(key);

  function sortKeys(keys: string[], order: string[]) {
    return keys.sort((a, b) => {
      const ia = order.indexOf(a);
      const ib = order.indexOf(b);
      return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
    });
  }

  /**
   * Groups checkbox items inside a list into sections
   * based on checkbox value prefix (before "__")
   * Example: "media__gallery" -> group "media"
   */
  function groupifyList(list: HTMLElement, order: string[]) {
    if (list.dataset.zGrouped === "1") return;
    list.dataset.zGrouped = "1";

    const items = Array.from(list.querySelectorAll<HTMLElement>(".z-checkbox__item"));
    if (!items.length) return;

    const groups = new Map<string, { title: string; items: HTMLElement[] }>();

    for (const item of items) {
      const input = item.querySelector<HTMLInputElement>('input[type="checkbox"]');
      if (!input) continue;

      const value = (input.value || "").trim();
      let groupKey = "other";

      // group by prefix before "__" when present
      if (value.includes("__")) {
        groupKey = value.split("__")[0] || "other";
      }

      item.dataset.zGroup = groupKey;

      if (!groups.has(groupKey)) {
        groups.set(groupKey, { title: t(groupKey), items: [] });
      }
      groups.get(groupKey)!.items.push(item);
    }

    if (groups.size <= 1) return;

    const container = document.createElement("div");
    container.className = "z-cb-groups";

    const sortedKeys = sortKeys(Array.from(groups.keys()), order);

    for (const key of sortedKeys) {
      const group = groups.get(key)!;

      const section = document.createElement("section");
      section.className = "z-cb-group";
      section.dataset.zGroup = key;

      const header = document.createElement("div");
      header.className = "z-cb-group__header";

      const h = document.createElement("h3");
      h.className = "z-cb-group__title";
      h.textContent = group.title;

      header.appendChild(h);

      const groupList = document.createElement("div");
      groupList.className = "z-cb-group__list";

      for (const it of group.items) {
        groupList.appendChild(it); // moves nodes
      }

      section.appendChild(header);
      section.appendChild(groupList);
      container.appendChild(section);
    }

    list.replaceWith(container);
  }

  ready(() => {
    const wrapper = document.querySelector<HTMLElement>("[data-z-cb-by-post-type='1']");
    if (!wrapper) return;

    // For each post-type group only its layouts list
    const postTypeGroups = Array.from(wrapper.querySelectorAll<HTMLElement>(".z-cb-group"));

    for (const group of postTypeGroups) {
      // Avoid regrouping if panel revisited
      if (group.dataset.zProcessed === "1") continue;
      group.dataset.zProcessed = "1";

      const layoutsList = group.querySelector<HTMLElement>(".z-cb-enabled-layouts__list");
      if (layoutsList) {
        groupifyList(layoutsList, ["content", "media", "ui", "files", "other"]);
      }
    }
  });
})();
