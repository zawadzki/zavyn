import { solveFilterForHex } from "../utils/css-filter-solver";

declare const jQuery: any;

const filterCache = new Map<string, string>();

function normalizeHex(hex: string): string {
    const h = String(hex || "").trim().toLowerCase();
    if (!/^#([0-9a-f]{3}|[0-9a-f]{6})$/.test(h)) return "";
    if (h.length === 4) {
        return "#" + h.slice(1).split("").map((c) => c + c).join("");
    }
    return h;
}

function debounce<T extends (...args: any[]) => void>(fn: T, wait = 220) {
    let t: number | undefined;

    const debounced = (...args: Parameters<T>) => {
        if (t) window.clearTimeout(t);
        t = window.setTimeout(() => fn(...args), wait);
    };

    debounced.cancel = () => {
        if (t) window.clearTimeout(t);
        t = undefined;
    };

    return debounced as T & { cancel: () => void };
}

function initPickers() {
    const $ = jQuery;
    const $inputs = $(".zavyn-color");
    if (!$inputs.length) return;

    $inputs.each((_i: number, el: HTMLElement) => {
        const $input = $(el);
        const targetSel = String($input.data("filter-target") || "");
        const $hidden = targetSel ? $(targetSel) : $();

        if (!$hidden.length) return;

        const computeAndSet = (hexRaw: string) => {
            const hex = normalizeHex(hexRaw);
            if (!hex) return;

            const cached = filterCache.get(hex);
            if (cached !== undefined) {
                $hidden.val(cached);
                return;
            }

            const filter = solveFilterForHex(hex);
            filterCache.set(hex, filter);
            $hidden.val(filter);
        };

        const debouncedCompute = debounce(computeAndSet, 220);

        $input.wpColorPicker({
            change: (_event: any, ui: any) => {
                debouncedCompute(ui.color.toString());
            },
            clear: () => {
                debouncedCompute.cancel();
                $hidden.val("");
            },
        });

        // initial compute if missing (non-debounced)
        const initialHex = String($input.val() || "");
        if (!$hidden.val() && initialHex) {
            computeAndSet(initialHex);
        }

        $input.on("blur change", () => {
            debouncedCompute.cancel();
            computeAndSet(String($input.val() || ""));
        });
    });
}

jQuery(initPickers);
