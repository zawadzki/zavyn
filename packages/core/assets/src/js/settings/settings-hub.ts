(() => {
  const root = document.querySelector<HTMLElement>(".z-wrap[data-zavyn-tabs='1']");
  if (!root) return;

  const tablist = root.querySelector<HTMLElement>(".z-tabs[role='tablist']");
  if (!tablist) return;

  const tabs = Array.from(tablist.querySelectorAll<HTMLButtonElement>(".z-tab[role='tab']"));
  if (!tabs.length) return;

  const getPanel = (tab: HTMLButtonElement) => {
    const id = tab.getAttribute("aria-controls") || "";
    if (!id) return null;
    return document.getElementById(id) as HTMLElement | null;
  };

  const panels = tabs
    .map(getPanel)
    .filter((p): p is HTMLElement => !!p);

  const validKey = (key: string) => tabs.some(t => (t.dataset.tab || "") === key);

  const hideAllPanels = () => {
    for (const p of panels) {
      p.hidden = true;
      p.classList.remove("is-active");
    }
  };

  const setActive = (
    key: string,
    opts: { focusPanel?: boolean; updateHash?: boolean; save?: boolean } = {}
  ) => {
    const { focusPanel = false, updateHash = true, save = true } = opts;

    if (!validKey(key)) key = tabs[0].dataset.tab || "";

    for (const t of tabs) {
      const active = (t.dataset.tab || "") === key;
      t.setAttribute("aria-selected", active ? "true" : "false");
      t.tabIndex = active ? 0 : -1;
      t.classList.toggle("is-active", active);
    }

    hideAllPanels();

    const activeTab = tabs.find(t => (t.dataset.tab || "") === key) || tabs[0];
    const panel = getPanel(activeTab);
    if (panel) {
      panel.hidden = false;
      panel.classList.add("is-active");
      if (focusPanel) panel.focus();
    }

    if (save) {
      try {
        localStorage.setItem("zavyn_settings_tab", key);
      } catch {}
    }

    if (updateHash && key) {
      history.replaceState(null, "", `#${key}`);
    }
  };

  const fromHash = () => {
    const h = (location.hash || "").replace(/^#/, "");
    return h && validKey(h) ? h : "";
  };

  const fromStorage = () => {
    try {
      const v = localStorage.getItem("zavyn_settings_tab") || "";
      return v && validKey(v) ? v : "";
    } catch {
      return "";
    }
  };

  // Progressive enhancement: start by hiding all panels, then show active
  const initial = fromHash() || fromStorage() || (tabs[0].dataset.tab || "");
  hideAllPanels();
  setActive(initial, { updateHash: !!fromHash(), save: true });

  tablist.addEventListener("click", (e) => {
    const btn = (e.target as HTMLElement | null)?.closest<HTMLButtonElement>(".z-tab[role='tab']");
    if (!btn) return;
    const key = btn.dataset.tab || "";
    if (!key) return;
    setActive(key, { focusPanel: false, updateHash: true, save: true });
    btn.focus();
  });

  tablist.addEventListener("keydown", (e) => {
    const activeEl = document.activeElement as HTMLElement | null;
    if (!activeEl || !activeEl.classList.contains("z-tab")) return;

    const idx = tabs.indexOf(activeEl as HTMLButtonElement);
    if (idx < 0) return;

    let next = -1;

    if (e.key === "ArrowRight") next = (idx + 1) % tabs.length;
    else if (e.key === "ArrowLeft") next = (idx - 1 + tabs.length) % tabs.length;
    else if (e.key === "Home") next = 0;
    else if (e.key === "End") next = tabs.length - 1;
    else return;

    e.preventDefault();

    const tab = tabs[next];
    tab.focus();
    const key = tab.dataset.tab || "";
    if (key) setActive(key, { focusPanel: false, updateHash: true, save: true });
  });

  window.addEventListener("hashchange", () => {
    const key = fromHash();
    if (key) setActive(key, { updateHash: false, save: true });
  });
})();
