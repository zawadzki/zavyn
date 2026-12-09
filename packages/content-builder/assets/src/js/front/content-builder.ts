// Zavyn Content Builder front end: opens accordion and FAQ panels and moves the slider by one slide.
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

  // Slider without a slider library: the arrows scroll the row by one slide.
  document.querySelectorAll<HTMLElement>("[data-ui-content-builder-slider]").forEach((slider) => {
    const row = slider.querySelector<HTMLElement>(".swiper-wrapper");
    if (!row) return;
    const step = (dir: number) => {
      const slide = row.querySelector<HTMLElement>(".swiper-slide");
      row.scrollBy({ left: dir * (slide ? slide.offsetWidth : row.clientWidth), behavior: "smooth" });
    };
    slider.querySelector(".swiper__button--prev")?.addEventListener("click", () => step(-1));
    slider.querySelector(".swiper__button--next")?.addEventListener("click", () => step(1));
  });
})();
