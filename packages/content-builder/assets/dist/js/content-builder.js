/* Zavyn build */
"use strict";(()=>{document.querySelectorAll(".l-accordion__control > input[type='checkbox']").forEach(e=>{var c;let t=(c=e.parentElement)==null?void 0:c.nextElementSibling;if(!t||!t.classList.contains("l-accordion__panel"))return;let n=()=>{t.style.display=e.checked?"":"none",e.setAttribute("aria-expanded",e.checked?"true":"false")};t.id&&e.setAttribute("aria-controls",t.id),e.addEventListener("change",n),n()});})();
//# sourceMappingURL=content-builder.js.map
