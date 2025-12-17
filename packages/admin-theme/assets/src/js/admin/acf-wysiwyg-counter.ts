/* global acf */
// @ts-ignore

type AcfGlobal = {
  add_action: (hook: string, cb: (...args: any[]) => void) => void;
};

// @ts-ignore
declare global {
  interface Window {
    acf?: AcfGlobal;
    ZAVYN_ADMIN_THEME?: {
      i18n?: {
        word_count?: string;
        characters?: string;
      };
    };
  }
}

const stripHtml = (html = ""): string =>
  html
    .replace(/<[^>]+>/g, "")
    .replace(/&nbsp;/g, " ")
    .trim();

const countWords = (text = ""): number => {
  const t = text.trim().replace(/\s+/g, " ");
  return t ? t.split(" ").length : 0;
};

const init = () => {
  // @ts-ignore
  const acf = window.acf;
  if (!acf) return;

  // @ts-ignore
  const i18n = window.ZAVYN_ADMIN_THEME?.i18n ?? {};
  const WORDS_LABEL = i18n.word_count ?? "Word count:";
  const CHARS_LABEL = i18n.characters ?? "Characters:";

  acf.add_action("wysiwyg_tinymce_init", (ed: any, id: string) => {
    if (!ed || !id) return;

    const container = document.querySelector<HTMLElement>(`#wp-${id}-editor-container`);
    if (!container) return;

    const status = container.querySelector<HTMLElement>(".mce-statusbar");
    if (!status) return;

    if (status.querySelector(".acfcounter")) return;

    const counter = document.createElement("div");
    counter.className = "acfcounter";

    const wordsEl = document.createElement("span");
    wordsEl.className = "words";

    const charsEl = document.createElement("span");
    charsEl.className = "chars";

    counter.append(wordsEl, charsEl);
    status.appendChild(counter);

    const update = () => {
      const text = stripHtml(ed.getContent({ format: "raw" }) || "");
      wordsEl.textContent = `${WORDS_LABEL} ${countWords(text)}`;
      charsEl.textContent = `${CHARS_LABEL} ${text.replace(/\s+/g, "").length}`;
    };

    ed.on("keyup change SetContent undo redo", update);
    update();
  });
};

// DOM ready is enough; ACF triggers the action later when editors init.
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", init);
} else {
  init();
}
