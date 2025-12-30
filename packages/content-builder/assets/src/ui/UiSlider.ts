import { Component, register } from 'ovee.js';
import Swiper from 'swiper';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
import type { SwiperOptions } from 'swiper/types';
import { on, qs, toBool, toFloat, toInt, tryJson } from './dom';

export class UiSlider extends Component {
    private readonly root: HTMLElement;
    private swiper: Swiper | null = null;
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
        const container = qs<HTMLElement>(this.root, '.swiper');
        if (!container) return;

        const opts = this.optionsFromDataset();

        this.swiper = new Swiper(container, opts);

        const onResize = () => this.swiper?.update();
        this.off.push(on(window, 'resize', onResize, { passive: true }));
    }

    private optionsFromDataset(): SwiperOptions {
        const flags = (this.root.dataset.slider || '')
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);

        const loop = toBool(this.root.dataset.loop || null, flags.includes('loop'));
        const autoplayFlag = flags.includes('autoplay') || toBool(this.root.dataset.autoplay || null, false);
        const autoplayDelay = toInt(this.root.dataset.autoplay || null, 5000);

        const speed = toInt(this.root.dataset.speed || null, 900);
        const perView = toFloat(this.root.dataset.perView || null, 1);
        const gap = toInt(this.root.dataset.gap || null, 16);

        const prevEl = qs<HTMLElement>(this.root, '[data-swiper-prev]');
        const nextEl = qs<HTMLElement>(this.root, '[data-swiper-next]');
        const paginationEl = qs<HTMLElement>(this.root, '[data-swiper-pagination]');

        const breakpoints = tryJson<Record<string, SwiperOptions>>(this.root.dataset.breakpoints || null);

        return {
            modules: [Navigation, Pagination, Autoplay],
            loop,
            speed,
            slidesPerView: perView,
            spaceBetween: gap,
            navigation: prevEl && nextEl ? { prevEl, nextEl } : undefined,
            pagination: paginationEl ? { el: paginationEl, clickable: true } : undefined,
            autoplay: autoplayFlag
                ? {
                      delay: autoplayDelay,
                      disableOnInteraction: false,
                  }
                : undefined,
            breakpoints: breakpoints || undefined,
        };
    }

    public destroy(): void {
        this.off.forEach((fn) => fn());
        this.off = [];
        this.swiper?.destroy(true, true);
        this.swiper = null;
    }
}

register('ui-slider')(UiSlider as typeof UiSlider);
