type MediaAttachment = {
  id: number;
  url?: string;
  sizes?: {
    full?: { url?: string };
  };
};

(function () {
  // @ts-ignore
  const $ = window.jQuery;

  function getAttachmentUrl(att: MediaAttachment): string {
    return att.url || att.sizes?.full?.url || "";
  }

  function initMediaField($root: any) {
    const $input = $root.find("input[type='hidden']");
    const $pick = $root.find(".z-media-pick");
    const $remove = $root.find(".z-media-remove");
    const $preview = $root.find(".z-media-preview");

    const title = String($root.data("title") || "Select image");
    const buttonText = String($root.data("button") || "Use this image");

    let frame: any;

    $pick.on("click", (e: Event) => {
      e.preventDefault();

      if (frame) {
        frame.open();
        return;
      }

      // @ts-ignore
      frame = window.wp.media({
        title,
        button: { text: buttonText },
        multiple: false,
        library: { type: ["image"] },
      });

      frame.on("select", () => {
        const selection = frame.state().get("selection");
        const att = selection.first().toJSON() as MediaAttachment;

        $input.val(String(att.id || ""));

        const url = getAttachmentUrl(att);
        $preview.html(url ? `<img src="${url}" alt=""/>` : "");

        $remove.prop("disabled", !att.id);
      });

      frame.open();
    });

    $remove.on("click", (e: Event) => {
      e.preventDefault();
      $input.val("");
      $preview.empty();
      $remove.prop("disabled", true);
    });
  }

  $(() => {
    $(".z-media-field").each(function () {
      // @ts-ignore
      initMediaField($(this));
    });
  });
})();
