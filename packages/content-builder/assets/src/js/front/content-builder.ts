// Zavyn Content Builder front end: opens FAQ panels (the accordion, slider, gallery and embed blocks use content-builder-ui.js).
// Loaded only on pages that render the builder. A theme that drives the same markup itself keeps working: both set the same state.
(() => {
  // Accordion and FAQ: the checkbox before each title opens the panel after it (an inline script after each block
  // closes the panels first, so without JavaScript every answer stays visible).
  document.querySelectorAll<HTMLInputElement>(".l-accordion__control > input[type='checkbox']").forEach((box) => {
    const panel = box.parentElement?.nextElementSibling as HTMLElement | null;
    if (!panel || !panel.classList.contains("l-accordion__panel")) return;
    const sync = () => {
      panel.style.display = box.checked ? "" : "none";
      box.setAttribute("aria-expanded", box.checked ? "true" : "false");
    };
    if (panel.id) box.setAttribute("aria-controls", panel.id);
    box.addEventListener("change", sync);
    sync();
  });

})();
