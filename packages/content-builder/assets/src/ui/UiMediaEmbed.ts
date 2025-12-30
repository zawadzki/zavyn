import { Component, register } from 'ovee.js';
import { on, qs } from './dom';

export class UiMediaEmbed extends Component {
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
        const provider = this.root.dataset.provider;
        const id = this.root.dataset.id;
        if (!provider || !id) return;

        if (this.root.dataset.consent === '1') return;

        const trigger = qs<HTMLElement>(this.root, '[data-embed-trigger]') || this.root;

        const onClick = (event: Event) => {
            const target = event.target as Element | null;
            if (!trigger.contains(target) && target !== trigger) return;
            event.preventDefault();
            this.loadEmbed(provider, id);
        };

        const onKey = (event: Event) => {
            const e = event as KeyboardEvent;
            if (e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            this.loadEmbed(provider, id);
        };

        this.off.push(on(trigger, 'click', onClick));
        this.off.push(on(trigger, 'keydown', onKey));

        if (!['BUTTON', 'A'].includes(trigger.tagName)) {
            trigger.setAttribute('role', 'button');
            trigger.setAttribute('tabindex', '0');
        }
    }

    private loadEmbed(provider: string, id: string): void {
        if (this.root.querySelector('iframe')) return;
        if (this.root.dataset.consent === '1') return;

        const src = provider === 'vimeo'
            ? `https://player.vimeo.com/video/${id}?autoplay=1&title=0&byline=0&portrait=0`
            : `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&playsinline=1`;

        const iframe = document.createElement('iframe');
        iframe.src = src;
        iframe.loading = 'lazy';
        iframe.allowFullscreen = true;
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        iframe.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture';
        iframe.setAttribute('title', 'Embedded media');

        this.root.innerHTML = '';
        this.root.appendChild(iframe);
    }

    public destroy(): void {
        this.off.forEach((fn) => fn());
        this.off = [];
    }
}

register('ui-media-embed')(UiMediaEmbed as typeof UiMediaEmbed);
