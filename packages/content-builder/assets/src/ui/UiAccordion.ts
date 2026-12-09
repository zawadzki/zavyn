import { Component, register } from 'ovee.js';
import { on, qsa, toBool } from './dom';

export class UiAccordion extends Component {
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
        const items = qsa<HTMLElement>(this.root, '[data-acc-item]');
        if (!items.length) return;

        items.forEach((item, index) => this.setupItem(item, index));
    }

    private setupItem(item: HTMLElement, index: number): void {
        const trigger = item.querySelector<HTMLElement>('[data-acc-trigger]');
        const panel = item.querySelector<HTMLElement>('[data-acc-panel]');

        if (!trigger || !panel) return;

        const panelId = panel.id || `acc-panel-${index}-${Math.random().toString(36).slice(2, 7)}`;
        const triggerId = trigger.id || `acc-trigger-${index}-${Math.random().toString(36).slice(2, 7)}`;

        panel.id = panelId;
        trigger.id = triggerId;

        trigger.setAttribute('aria-controls', panelId);
        panel.setAttribute('aria-labelledby', triggerId);
        panel.setAttribute('role', 'region');

        if (!['BUTTON', 'A'].includes(trigger.tagName)) {
            trigger.setAttribute('role', 'button');
            trigger.setAttribute('tabindex', '0');
        }

        const shouldOpen = toBool(item.dataset.accOpen || null, false);
        this.setExpanded(trigger, panel, shouldOpen);

        const onClick = (event: Event) => {
            event.preventDefault();
            this.toggleItem(item, trigger, panel);
        };

        const onKey = (event: Event) => {
            const e = event as KeyboardEvent;
            if (e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            this.toggleItem(item, trigger, panel);
        };

        this.off.push(on(trigger, 'click', onClick));
        this.off.push(on(trigger, 'keydown', onKey));
    }

    private toggleItem(item: HTMLElement, trigger: HTMLElement, panel: HTMLElement): void {
        const expanded = trigger.getAttribute('aria-expanded') === 'true';
        const single = toBool(this.root.dataset.accSingle || null, false);

        if (single) {
            const items = qsa<HTMLElement>(this.root, '[data-acc-item]');
            items.forEach((it) => {
                const tr = it.querySelector<HTMLElement>('[data-acc-trigger]');
                const pn = it.querySelector<HTMLElement>('[data-acc-panel]');
                if (!tr || !pn) return;
                if (it === item) return;
                this.setExpanded(tr, pn, false);
            });
        }

        this.setExpanded(trigger, panel, !expanded);
    }

    private setExpanded(trigger: HTMLElement, panel: HTMLElement, open: boolean): void {
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            panel.removeAttribute('hidden');
        } else {
            panel.setAttribute('hidden', '');
        }
    }

    public destroy(): void {
        this.off.forEach((fn) => fn());
        this.off = [];
    }
}

register('ui-accordion')(UiAccordion as typeof UiAccordion);
