export function qs<T extends Element = Element>(root: ParentNode, sel: string): T | null {
    return root.querySelector(sel) as T | null;
}

export function qsa<T extends Element = Element>(root: ParentNode, sel: string): T[] {
    return Array.from(root.querySelectorAll(sel)) as T[];
}

export function on(
    el: Element | Document | Window,
    event: string,
    handler: EventListenerOrEventListenerObject,
    options?: AddEventListenerOptions
): () => void {
    el.addEventListener(event, handler, options);
    return () => el.removeEventListener(event, handler, options);
}

export function closest<E extends Element = Element>(el: Element | null, sel: string): E | null {
    if (!el) return null;
    return el.closest(sel) as E | null;
}

export function toBool(value: string | null, fallback = false): boolean {
    if (value === null) return fallback;
    if (value === '1' || value === 'true' || value === 'yes') return true;
    if (value === '0' || value === 'false' || value === 'no') return false;
    return fallback;
}

export function toInt(value: string | null, fallback: number): number {
    if (value === null) return fallback;
    const num = Number.parseInt(value, 10);
    return Number.isFinite(num) ? num : fallback;
}

export function toFloat(value: string | null, fallback: number): number {
    if (value === null) return fallback;
    const num = Number.parseFloat(value);
    return Number.isFinite(num) ? num : fallback;
}

export function tryJson<T>(value: string | null): T | null {
    if (!value) return null;
    try {
        return JSON.parse(value) as T;
    } catch {
        return null;
    }
}
