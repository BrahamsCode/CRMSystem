{{--
	Asistentes de reglas (自動 / フォロー / リマインダー, UI moderna). formToWizard.js envuelve cada <fieldset> en #stepN y le
	añade a.prev / a.next («前へ» / «次へ»); el marcado sigue siendo el del legacy (tableBox del puente) y aquí solo se viste:
	pasos numerados, opciones en tarjeta, calendario en chips y la navegación como botones. Solo tokens.
--}}
<style>
.wz { counter-reset: wz; }
.wz fieldset { counter-increment: wz; min-width: 0; margin: 0 0 8px; padding: 0; border: 0; }
.wz legend { display: flex; align-items: center; gap: 10px; margin: 0 0 14px; padding: 0; color: var(--crm-ink); font-size: 16px; font-weight: 800; }
/* sin número: formToWizard oculta los otros pasos y un contador CSS no los cuenta */
.wz legend::before { content: ""; display: inline-block; width: 4px; height: 20px; border-radius: 4px; background: var(--crm-accent); }
.wz .tableBox { width: 100%; table-layout: fixed; }
.wz .tableBox > tbody > tr > th { width: 190px; }
.wz .tableBox select, .wz .tableBox input[type=text] { max-width: 100%; }
.wz .bgHover { table-layout: auto !important; }
/* opciones de 用途 (tableBox.bgHover con un radio por fila) */
.wz .bgHover td { padding: 0 !important; border: 0 !important; background: transparent !important; }
.wz .bgHover tr + tr td { padding-top: 8px !important; }
.wz .bgHover label { display: block; padding: 12px 14px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface); cursor: pointer; transition: border-color .12s, background .12s; }
.wz .bgHover label:hover { border-color: color-mix(in srgb, var(--crm-accent) 45%, var(--crm-line)); }
.wz .bgHover label:has(input:checked) { border-color: var(--crm-accent); background: var(--crm-accent-soft); }
.wz .bgHover .text2L { color: var(--crm-ink); font-size: 14.5px; }
.wz .bgHover input[type=radio] { margin-right: 8px; accent-color: var(--crm-accent); }
.wz ul.checkBtn { display: flex; flex-wrap: wrap; gap: 8px 18px; margin: 0; padding: 0; list-style: none; }
.wz ul.checkBtn input { accent-color: var(--crm-accent); margin-right: 4px; }
/* calendario (月 / 日 / 曜日) en chips */
.wz .calenderTable { width: 100%; border: 0 !important; border-collapse: separate; border-spacing: 4px; }
.wz .calenderTable td { width: auto !important; padding: 0 !important; border: 0 !important; background: transparent !important; text-align: center; }
.wz .calenderTable label { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 38px; padding: 6px 4px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface); font-size: 12.5px; font-weight: 700; cursor: pointer; }
.wz .calenderTable label:has(input:checked) { border-color: var(--crm-accent); background: var(--crm-accent-soft); color: var(--crm-accent-soft-fg); }
.wz .calenderTable span { margin: 0 !important; }
.wz .calenderTable input { accent-color: var(--crm-accent); }
.wz select.selectBox { width: auto; }
/* navegación de formToWizard */
.wz p[id$="commands"] { display: flex; justify-content: space-between; gap: 8px; margin: 16px 0 0; padding-top: 14px; border-top: 1px solid var(--crm-line); }
.wz a.prev, .wz a.next { display: inline-flex; align-items: center; height: 38px; padding: 0 16px; border: 1px solid var(--crm-line-strong); border-radius: var(--crm-radius-ctl); background: var(--crm-surface); color: var(--crm-ink); font-size: 14px; font-weight: 700; text-decoration: none; }
.wz a.next { margin-left: auto; border-color: var(--crm-accent); background: var(--crm-accent); color: var(--crm-on-accent); }
.wz a.prev:hover, .wz a.next:hover { filter: brightness(.95); }
.wz #SaveAccount { display: flex; justify-content: flex-end; margin-top: 12px; }
@media (max-width: 640px) {
	.wz .calenderTable, .wz .calenderTable tbody { display: flex; flex-wrap: wrap; gap: 4px; }
	.wz .calenderTable tr { display: contents; }
	.wz .calenderTable td { flex: 0 0 auto; width: 54px !important; min-width: 0 !important; }
	.wz .calenderTable td:not(:has(label)) { display: none; }
}
</style>
<style>
/* 配信条件確認 */
.wz .text3L.attention { color: var(--crm-accent-soft-fg); font-size: 15px; }
.wz p.textCenter { margin: 16px 0; color: var(--crm-muted); font-size: 13.5px; text-align: center; }
.wz .wz-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; padding-top: 14px; border-top: 1px solid var(--crm-line); }
.wz .wz-actions form { display: inline-flex; }
</style>
