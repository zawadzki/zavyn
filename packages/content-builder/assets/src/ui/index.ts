import { App } from 'ovee.js';
import 'photoswipe/style.css';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

import { UiLightboxGallery } from './UiLightboxGallery';
import { UiSlider } from './UiSlider';
import { UiAccordion } from './UiAccordion';
import { UiMediaEmbed } from './UiMediaEmbed';

function boot(): void {
    const existing = (window as any).__zavynContentBuilderUiApp as App | undefined;
    if (existing) {
        return;
    }

    const app = new App({
        components: [UiLightboxGallery, UiSlider, UiAccordion, UiMediaEmbed],
    });

    app.run(document.documentElement);
    (window as any).__zavynContentBuilderUiApp = app;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
