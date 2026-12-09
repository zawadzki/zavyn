import { Component, register } from 'ovee.js';
import PhotoSwipe from 'photoswipe';
import type { PhotoSwipeOptions } from 'photoswipe';
import { closest, on, qsa, toInt } from './dom';

type LightboxItem = {
    src: string;
    width: number;
    height: number;
    alt?: string;
    caption?: string;
};

export class UiLightboxGallery extends Component {
    private readonly root: HTMLElement;
    private off: Array<() => void> = [];

    constructor(root: HTMLElement, app?: unknown, options?: Record<string, unknown>) {
        super(root, app as never, options as never);
        this.root = root;
    }

    public init(): void {
        this.mount();
    }

    public static register(): void {
        const name = this.getName();
        if (customElements.get(name)) return;
        super.register();
    }

    private mount(): void {
        const items = this.collectItems();
        if (!items.length) return;

        const onClick = (event: Event) => {
            const target = event.target as Element | null;
            const trigger = closest(target, '[data-pswp-src]') as HTMLElement | null;
            if (!trigger || !this.root.contains(trigger)) return;

            event.preventDefault();

            const index = items.findIndex((item) => item.src === (trigger.dataset.pswpSrc || ''));
            const opts: PhotoSwipeOptions = {
                dataSource: items,
                index: index >= 0 ? index : 0,
                bgOpacity: 0.9,
                showHideAnimationType: 'zoom',
            };

            const pswp = new PhotoSwipe(opts);
            pswp.init();
        };

        this.off.push(on(this.root, 'click', onClick));
    }

    private collectItems(): LightboxItem[] {
        const nodes = qsa<HTMLElement>(this.root, '[data-pswp-src]');
        return nodes
            .map((node) => {
                const src = node.dataset.pswpSrc || '';
                const w = toInt(node.dataset.pswpW || null, 0);
                const h = toInt(node.dataset.pswpH || null, 0);
                if (!src || !w || !h) return null;

                const caption = node.dataset.pswpCaption || this.captionFromNode(node) || '';
                const alt = node.getAttribute('data-pswp-alt') || node.getAttribute('aria-label') || '';

                return {
                    src,
                    width: w,
                    height: h,
                    alt: alt || undefined,
                    caption: caption || undefined,
                };
            })
            .filter(Boolean) as LightboxItem[];
    }

    private captionFromNode(node: HTMLElement): string {
        const fig = closest(node, 'figure');
        if (!fig) return '';
        const cap = fig.querySelector('figcaption');
        return cap ? (cap.textContent || '').trim() : '';
    }

    public destroy(): void {
        this.off.forEach((fn) => fn());
        this.off = [];
    }
}
register('ui-lightbox-gallery')(UiLightboxGallery as typeof UiLightboxGallery);
