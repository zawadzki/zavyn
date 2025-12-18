(() => {
  type SearchItem = { id: number; text: string };

  const qs = <T extends Element>(root: ParentNode, sel: string) =>
    root.querySelector<T>(sel);

  const qsa = <T extends Element>(root: ParentNode, sel: string) =>
    Array.from(root.querySelectorAll<T>(sel));

  const uniq = (arr: number[]) => Array.from(new Set(arr)).filter(Boolean);

  const parseIds = (raw: string): number[] =>
    uniq(
      raw
        .split(",")
        .map((s) => parseInt(s.trim(), 10))
        .filter((n) => Number.isFinite(n) && n > 0)
    );

  const getIds = (root: HTMLElement): number[] => {
    const input = qs<HTMLInputElement>(root, ".z-user-picker__value");
    return parseIds(input?.value || "");
  };

  const setIds = (root: HTMLElement, ids: number[]) => {
    const input = qs<HTMLInputElement>(root, ".z-user-picker__value");
    if (!input) return;
    input.value = uniq(ids).join(",");
  };

  const hasId = (root: HTMLElement, id: number) => getIds(root).includes(id);

  const makeChip = (item: SearchItem): HTMLLIElement => {
    const li = document.createElement("li");
    li.className = "z-user-chip";
    li.dataset.id = String(item.id);

    const label = document.createElement("span");
    label.className = "z-user-chip__label";
    label.textContent = item.text;

    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "z-user-chip__remove";
    btn.setAttribute("aria-label", "Remove");

    const icon = document.createElement("i");
    icon.className = "z-icon z-icon-close";
    btn.appendChild(icon);

    li.append(label, btn);
    return li;
  };

  const addChip = (root: HTMLElement, item: SearchItem) => {
    if (hasId(root, item.id)) return;

    const list = qs<HTMLUListElement>(root, ".z-user-picker__selected");
    if (!list) return;

    list.appendChild(makeChip(item));

    const ids = getIds(root);
    ids.push(item.id);
    setIds(root, ids);
  };

  const removeChip = (root: HTMLElement, id: number) => {
    const list = qs<HTMLUListElement>(root, ".z-user-picker__selected");
    if (!list) return;

    const chip = list.querySelector<HTMLElement>(
      `.z-user-chip[data-id="${id}"]`
    );
    chip?.remove();

    // Update hidden value
    const ids = getIds(root).filter((x) => x !== id);
    setIds(root, ids);

    if (list.children.length === 0) {
      list.textContent = "";
    }
  };

  const closeResults = (root: HTMLElement) => {
    const box = qs<HTMLElement>(root, ".z-user-picker__results");
    if (!box) return;
    box.hidden = true;
    box.innerHTML = "";
  };

  const renderResults = (root: HTMLElement, items: SearchItem[]) => {
    const box = qs<HTMLElement>(root, ".z-user-picker__results");
    if (!box) return;

    if (!items.length) {
      closeResults(root);
      return;
    }

    const ul = document.createElement("ul");
    ul.className = "z-user-picker__results-list";

    for (const it of items) {
      const li = document.createElement("li");

      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "z-user-picker__result";
      btn.textContent = it.text;

      if (hasId(root, it.id)) {
        btn.disabled = true;
      } else {
        btn.addEventListener("click", () => {
          addChip(root, it);
          closeResults(root);

          const search = qs<HTMLInputElement>(root, ".z-user-picker__search");
          if (search) {
            search.value = "";
            search.focus();
          }
        });
      }

      li.appendChild(btn);
      ul.appendChild(li);
    }

    box.innerHTML = "";
    box.appendChild(ul);
    box.hidden = false;
  };

  const searchUsers = async (root: HTMLElement, term: string) => {
    const ajax = root.dataset.ajax || "";
    const nonce = root.dataset.nonce || "";
    if (!ajax || !nonce) return [];

    const url = new URL(ajax, window.location.origin);
    url.searchParams.set("action", "zavyn_user_search");
    url.searchParams.set("nonce", nonce);
    url.searchParams.set("term", term);

    const res = await fetch(url.toString(), { credentials: "same-origin" });
    const json = (await res.json()) as { success: boolean; data?: SearchItem[] };

    if (!json?.success) return [];
    return Array.isArray(json.data) ? json.data : [];
  };

  const debounce = <T extends (...args: any[]) => void>(fn: T, ms: number) => {
    let t: number | null = null;
    return (...args: Parameters<T>) => {
      if (t) window.clearTimeout(t);
      t = window.setTimeout(() => fn(...args), ms);
    };
  };

  const initPicker = (root: HTMLElement) => {
    const input = qs<HTMLInputElement>(root, ".z-user-picker__search");
    if (!input) return;

    const run = debounce(async () => {
      const term = (input.value || "").trim();

      if (term.length < 2) {
        closeResults(root);
        return;
      }

      const items = await searchUsers(root, term);
      renderResults(root, items);
    }, 200);

    input.addEventListener("input", run);

    root.addEventListener("click", (e) => {
      const target = e.target as HTMLElement | null;
      if (!target) return;

      const btn = target.closest<HTMLButtonElement>(".z-user-chip__remove");
      if (!btn) return;

      const chip = btn.closest<HTMLElement>(".z-user-chip");
      const id = chip?.dataset.id ? parseInt(chip.dataset.id, 10) : NaN;
      if (Number.isFinite(id)) removeChip(root, id);
    });

    // Click outside closes results
    document.addEventListener("click", (e) => {
      const t = e.target as Node;
      if (!root.contains(t)) closeResults(root);
    });
  };

  const ready = (fn: () => void) =>
    document.readyState === "loading"
      ? document.addEventListener("DOMContentLoaded", fn)
      : fn();

  ready(() => {
    qsa<HTMLElement>(document, ".z-user-picker").forEach(initPicker);
  });
})();
