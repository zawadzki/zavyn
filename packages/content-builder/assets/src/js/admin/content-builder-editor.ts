(function () {
    const ready = (fn: () => void) =>
        document.readyState === "loading"
            ? document.addEventListener("DOMContentLoaded", fn)
            : fn();

    const cfg = (window as any).ZavynContentBuilder || {};
    const enabledFields = cfg.enabledFields || {};
    const contentLeadEnabled = !!enabledFields.content__lead;

    function hideDom() {
        if (contentLeadEnabled) return;
        const el =
            document.querySelector("[data-name='content__lead']") ||
            document.querySelector('[data-key="field_601c9c89003af"]');

        if (!el) return;

        const wrap = (el as HTMLElement).closest(".acf-field") || (el as HTMLElement);
        (wrap as HTMLElement).style.display = "none";
    }

    function hookAcf() {
        if (contentLeadEnabled) return;
        const acf = (window as any).acf;
        if (!acf || typeof acf.addFilter !== "function") return;

        acf.addFilter("prepare_field", function (field: any) {
            const name = typeof field.get === "function" ? field.get("name") : null;
            const key = typeof field.get === "function" ? field.get("key") : null;

            if (name === "content__lead") return false;
            if (key === "field_601c9c89003af") return false;

            return field;
        });

        if (typeof acf.addAction === "function") {
            acf.addAction("append", function () {
                hideDom();
            });
        }
    }

    ready(() => {
        hideDom();
        hookAcf();
    });
})();
