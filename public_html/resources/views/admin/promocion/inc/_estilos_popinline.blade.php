{{--
	Ventana de popInline.js (UI moderna). Sustituye a la hoja popInline.css del legacy: el JS sigue creando #appendArea >
	#popWinWrap > #popHeadBar (.popCloseBtn) + #popWinContents > iframe#popWinContentsIframe, y las páginas hijas siguen
	cerrando con window.parent.popUpWinClose / popUpWinReloadClose. Solo tokens.
--}}
<style>
#appendArea { display: none; position: fixed; inset: 0; z-index: 1000; width: auto !important; height: auto !important; background: rgb(12 14 20 / 0.5); backdrop-filter: blur(2px); }
#popWinWrap { position: fixed; top: 50%; left: 50%; display: flex; flex-direction: column; max-width: calc(100vw - 24px); max-height: calc(100vh - 24px); margin: 0; overflow: hidden; transform: translate(-50%, -50%); border: 1px solid var(--crm-line); border-radius: var(--crm-radius-card); background: var(--crm-surface); box-shadow: var(--crm-shadow-lg); }
#popHeadBar { display: flex; justify-content: flex-end; padding: 6px 8px; border-bottom: 1px solid var(--crm-line); background: var(--crm-surface-2); }
#popHeadBar .popCloseBtn { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: var(--crm-radius-ctl); color: var(--crm-muted); font-size: 20px; line-height: 1; text-decoration: none; cursor: pointer; }
#popHeadBar .popCloseBtn:hover { background: var(--crm-surface-3); color: var(--crm-ink); }
#popWinContents { min-height: 0; margin: 0; padding: 0; overflow: auto; }
#popWinContentsIframe { display: block; max-width: 100%; max-height: calc(100vh - 80px); border: 0; background: var(--crm-surface); }
</style>
