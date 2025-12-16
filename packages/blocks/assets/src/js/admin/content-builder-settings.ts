(function () {
    const ready = (fn: () => void) =>
        document.readyState === "loading"
            ? document.addEventListener("DOMContentLoaded", fn)
            : fn();

    const titleCase = (s: string) =>
        (s || "")
            .replace(/[_-]+/g, " ")
            .replace(/\b\w/g, (m) => m.toUpperCase());

    function groupify(root: HTMLElement, order: string[]) {

        if (root.dataset.zGrouped === "1") return;
        root.dataset.zGrouped = "1";

        const list = root.querySelector<HTMLElement>(".z-cb-enabled-layouts__list");
        if (!list) return;

        const items = Array.from(list.querySelectorAll<HTMLElement>(".z-cb-enabled-layouts__item"));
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
                groups.set(groupKey, { title: titleCase(groupKey), items: [] });
            }
            groups.get(groupKey)!.items.push(item);
        }

        if (groups.size <= 1) return;

        const container = document.createElement("div");
        container.className = "z-cb-groups";

        const sortedKeys = Array.from(groups.keys()).sort((a, b) => {
            const ia = order.indexOf(a);
            const ib = order.indexOf(b);
            return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
        });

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
        const layoutsRoot = document.querySelector<HTMLElement>("[data-z-cb-enabled-layouts='1']");
        if (layoutsRoot) {
            groupify(layoutsRoot, ["content", "media", "ui", "files", "other"]);
        }

        const fieldsRoot = document.querySelector<HTMLElement>("[data-z-cb-enabled-fields='1']");
        if (fieldsRoot) {
            groupify(fieldsRoot, ["content", "ui", "other"]);
        }
    });
})();
