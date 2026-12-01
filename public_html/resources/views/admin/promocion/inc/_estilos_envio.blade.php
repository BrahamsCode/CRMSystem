{{--
	Estilos comunes de las pantallas de envío de promocion (UI moderna):置換タグ (inputs readonly que se seleccionan al
	hacer clic) y el disparador de AjaxUpload (p[id^=contents_img], #photo…), que en el legacy dibujaba mainStyle.css con
	img_photo_select_off.gif y en el layout moderno quedaría invisible. Solo tokens.
--}}
<style>
.env-tags { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; font-size: 13.5px; }
.env-tag { width: auto; min-width: 7em; margin-right: 4px; padding: 2px 8px; border: 1px solid var(--crm-line-strong); border-radius: 6px; background: var(--crm-surface); color: var(--crm-ink); font-family: var(--crm-font-mono); font-size: 12.5px; font-weight: 700; text-align: center; cursor: copy; }
.env-tag:focus-visible { outline: 2px solid var(--crm-accent); outline-offset: 1px; }
:is(p[id^="contents_img"], #photo, #photo0, #photo2, .up_photo) {
	display: inline-flex; align-items: center; justify-content: center; gap: 6px; box-sizing: border-box;
	min-width: 120px; height: 36px; margin: 4px 0; padding: 0 14px; border: 1px dashed var(--crm-line-strong); border-radius: var(--crm-radius-ctl);
	background: var(--crm-surface-2); color: var(--crm-ink); font-size: 13.5px; font-weight: 700; white-space: nowrap; cursor: pointer; overflow: hidden;
}
:is(p[id^="contents_img"], #photo, #photo0, #photo2, .up_photo)::before { content: "画像選択"; }
:is(p[id^="contents_img"], #photo, #photo0, #photo2, .up_photo):hover { border-color: var(--crm-accent); color: var(--crm-accent-soft-fg); }
.pic-wrapper img { border-radius: var(--crm-radius-ctl); }
/* colorbox (buscar 会員 / クーポン / テストメール): el marco de imágenes de colorbox.css pasa a tokens (claro y oscuro) */
#cboxWrapper { border-radius: var(--crm-radius-card); background: var(--crm-surface); box-shadow: var(--crm-shadow-lg); overflow: hidden; }
#cboxTopLeft, #cboxTopCenter, #cboxTopRight, #cboxMiddleLeft, #cboxMiddleRight, #cboxBottomLeft, #cboxBottomRight { background: var(--crm-surface) !important; }
#cboxBottomCenter { background: var(--crm-surface) !important; border-top: 1px solid var(--crm-line); }
#cboxContent, #cboxLoadedContent { background: var(--crm-surface) !important; color: var(--crm-ink); }
</style>
