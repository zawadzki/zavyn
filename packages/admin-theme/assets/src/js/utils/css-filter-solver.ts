// Shout out to
// https://github.com/angel-rs/css-color-filter-generator/blob/master/index.js

type RGB = { r: number; g: number; b: number };

function expandHex(hex: string): string {
    const h = hex.trim().replace(/^#/, "");
    if (h.length === 3) return h.split("").map((c) => c + c).join("");
    return h;
}

function hexToRgbObj(hex: string): RGB | null {
    const full = expandHex(hex);
    if (!/^[0-9a-f]{6}$/i.test(full)) return null;
    return {
        r: parseInt(full.slice(0, 2), 16),
        g: parseInt(full.slice(2, 4), 16),
        b: parseInt(full.slice(4, 6), 16),
    };
}

class Color {
    r = 0;
    g = 0;
    b = 0;

    constructor(r: number, g: number, b: number) {
        this.set(r, g, b);
    }

    set(r: number, g: number, b: number) {
        this.r = this.clamp(r);
        this.g = this.clamp(g);
        this.b = this.clamp(b);
    }

    clamp(v: number) {
        return Math.max(0, Math.min(255, v));
    }

    multiply(m: number[]) {
        const r = this.clamp(this.r * m[0] + this.g * m[1] + this.b * m[2]);
        const g = this.clamp(this.r * m[3] + this.g * m[4] + this.b * m[5]);
        const b = this.clamp(this.r * m[6] + this.g * m[7] + this.b * m[8]);
        this.r = r;
        this.g = g;
        this.b = b;
    }

    invert(value = 1) {
        // same as angel-rs
        this.r = this.clamp((value + (this.r / 255) * (1 - 2 * value)) * 255);
        this.g = this.clamp((value + (this.g / 255) * (1 - 2 * value)) * 255);
        this.b = this.clamp((value + (this.b / 255) * (1 - 2 * value)) * 255);
    }

    sepia(value = 1) {
        this.multiply([
            0.393 + 0.607 * (1 - value),
            0.769 - 0.769 * (1 - value),
            0.189 - 0.189 * (1 - value),
            0.349 - 0.349 * (1 - value),
            0.686 + 0.314 * (1 - value),
            0.168 - 0.168 * (1 - value),
            0.272 - 0.272 * (1 - value),
            0.534 - 0.534 * (1 - value),
            0.131 + 0.869 * (1 - value),
        ]);
    }

    saturate(value = 1) {
        this.multiply([
            0.213 + 0.787 * value,
            0.715 - 0.715 * value,
            0.072 - 0.072 * value,
            0.213 - 0.213 * value,
            0.715 + 0.285 * value,
            0.072 - 0.072 * value,
            0.213 - 0.213 * value,
            0.715 - 0.715 * value,
            0.072 + 0.928 * value,
        ]);
    }

    hueRotate(angle = 0) {
        const rad = (angle / 180) * Math.PI;
        const sin = Math.sin(rad);
        const cos = Math.cos(rad);

        this.multiply([
            0.213 + cos * 0.787 - sin * 0.213,
            0.715 - cos * 0.715 - sin * 0.715,
            0.072 - cos * 0.072 + sin * 0.928,
            0.213 - cos * 0.213 + sin * 0.143,
            0.715 + cos * 0.285 + sin * 0.14,
            0.072 - cos * 0.072 - sin * 0.283,
            0.213 - cos * 0.213 - sin * 0.787,
            0.715 - cos * 0.715 + sin * 0.715,
            0.072 + cos * 0.928 + sin * 0.072,
        ]);
    }

    brightness(value = 1) {
        this.linear(value);
    }

    contrast(value = 1) {
        this.linear(value, -(0.5 * value) + 0.5);
    }

    linear(slope = 1, intercept = 0) {
        this.r = this.clamp(this.r * slope + intercept * 255);
        this.g = this.clamp(this.g * slope + intercept * 255);
        this.b = this.clamp(this.b * slope + intercept * 255);
    }

    hsl() {
        // same algorithm as source
        const r = this.r / 255;
        const g = this.g / 255;
        const b = this.b / 255;

        const max = Math.max(r, g, b);
        const min = Math.min(r, g, b);
        let h = 0;
        let s = 0;
        const l = (max + min) / 2;

        if (max !== min) {
            const d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);

            switch (max) {
                case r:
                    h = (g - b) / d + (g < b ? 6 : 0);
                    break;
                case g:
                    h = (b - r) / d + 2;
                    break;
                case b:
                    h = (r - g) / d + 4;
                    break;
            }
            h /= 6;
        }

        return { h: h * 100, s: s * 100, l: l * 100 };
    }
}

type Filters = [number, number, number, number, number, number];
// [invert, sepia, saturate, hueRotate, brightness, contrast] in percent units,
// except hueRotate is 0..100 (later *3.6 => degrees), matching source.

class Solver {
    target: Color;
    targetHSL: { h: number; s: number; l: number };
    reusedColor: Color;

    constructor(target: Color) {
        this.target = target;
        this.targetHSL = target.hsl();
        this.reusedColor = new Color(0, 0, 0);
    }

    solve() {
        const wide = this.solveWide();
        const narrow = this.solveNarrow(wide);
        return {
            values: narrow.values,
            loss: narrow.loss,
            filterRaw: this.raw(narrow.values),
        };
    }

    solveWide() {
        const A = 5;
        const c = 15;
        const a = [60, 180, 18000, 600, 1.2, 1.2];

        let best: { values: Filters; loss: number } = { values: [0, 0, 0, 0, 0, 0], loss: Infinity };

        for (let i = 0; best.loss > 25 && i < 3; i++) {
            const initial: Filters = [50, 20, 3750, 50, 100, 100];
            const result = this.spsa(A, a, c, initial, 1000);
            if (result.loss < best.loss) best = result;
        }

        return best;
    }

    solveNarrow(wide: { values: Filters; loss: number }) {
        const A = wide.loss;
        const c = 2;
        const A1 = A + 1;
        const a = [0.25 * A1, 0.25 * A1, A1, 0.25 * A1, 0.2 * A1, 0.2 * A1];
        return this.spsa(A, a, c, wide.values.slice(0) as Filters, 500);
    }

    spsa(A: number, a: number[], c: number, values: Filters, iters: number) {
        const alpha = 1;
        const gamma = 1 / 6;

        let best = values.slice(0) as Filters;
        let bestLoss = Infinity;

        const deltas = new Array<number>(6);
        const highArgs = new Array<number>(6);
        const lowArgs = new Array<number>(6);

        for (let k = 0; k < iters; k++) {
            const ck = c / Math.pow(k + 1, gamma);

            for (let i = 0; i < 6; i++) {
                deltas[i] = Math.random() > 0.5 ? 1 : -1;
                highArgs[i] = values[i] + ck * deltas[i];
                lowArgs[i] = values[i] - ck * deltas[i];
            }

            const lossDiff = this.loss(highArgs) - this.loss(lowArgs);

            for (let i = 0; i < 6; i++) {
                const g = (lossDiff / (2 * ck)) * deltas[i];
                const ak = a[i] / Math.pow(A + k + 1, alpha);
                values[i] = this.fix(values[i] - ak * g, i) as Filters[number];
            }

            const loss = this.loss(values);
            if (loss < bestLoss) {
                best = values.slice(0) as Filters;
                bestLoss = loss;
            }
        }

        return { values: best, loss: bestLoss };
    }

    fix(value: number, idx: number) {
        let max = 100;
        if (idx === 2) max = 7500;          // saturate
        else if (idx === 4 || idx === 5) max = 200; // brightness/contrast

        if (idx === 3) { // hue-rotate in 0..100
            if (value > max) value %= max;
            else if (value < 0) value = max + (value % max);
        } else {
            if (value < 0) value = 0;
            else if (value > max) value = max;
        }
        return value;
    }

    loss(filtersLike: ArrayLike<number>) {
        const color = this.reusedColor;
        color.set(0, 0, 0);

        color.invert(filtersLike[0] / 100);
        color.sepia(filtersLike[1] / 100);
        color.saturate(filtersLike[2] / 100);
        color.hueRotate(filtersLike[3] * 3.6);
        color.brightness(filtersLike[4] / 100);
        color.contrast(filtersLike[5] / 100);

        const hsl = color.hsl();

        return (
            Math.abs(color.r - this.target.r) +
            Math.abs(color.g - this.target.g) +
            Math.abs(color.b - this.target.b) +
            Math.abs(hsl.h - this.targetHSL.h) +
            Math.abs(hsl.s - this.targetHSL.s) +
            Math.abs(hsl.l - this.targetHSL.l)
        );
    }

    raw(filters: Filters) {
        const fmt = (idx: number, mul = 1) => Math.round(filters[idx] * mul);

        return `brightness(0) saturate(100%) invert(${fmt(0)}%) sepia(${fmt(
            1
        )}%) saturate(${fmt(2)}%) hue-rotate(${fmt(3, 3.6)}deg) brightness(${fmt(
            4
        )}%) contrast(${fmt(5)}%)`;
    }
}

export function solveFilterForHex(hex: string): string {
    const rgb = hexToRgbObj(hex);
    if (!rgb) return "";

    const solver = new Solver(new Color(rgb.r, rgb.g, rgb.b));
    let best = solver.solve();
    for (let i = 0; i < 2 && best.loss > 5; i++) {
        const next = solver.solve();
        if (next.loss < best.loss) best = next;
    }

    return best.filterRaw;
}
