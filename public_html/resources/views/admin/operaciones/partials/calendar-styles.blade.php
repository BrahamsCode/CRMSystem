{{-- Calendario mensual de 業務支援 (勤怠一覧 working_calendar y 営業日設定 shop_work_calendar), UI moderna (2026-12-01).
     Rejilla de 7 columnas desde 640 px; en móvil, lista de días con su día de la semana. Las clases del legacy se conservan:
     .holidaySet (día no laborable, gris), .nowday (hoy), .holiday (domingo o festivo, rojo), .normalday. --}}
<style>
/* el reset del legacy (.crm-legacy) centra los div con margin:auto: la rejilla empieza sin margen */
.op-cal, .op-cal * { box-sizing: border-box; }
.op-cal :where(div, span, form) { margin: 0; }
.op-cal { border: 1px solid var(--crm-card-line); border-radius: var(--crm-radius-card); background: var(--crm-surface); box-shadow: var(--crm-card-shadow); overflow: hidden; }
.op-cal__week, .op-cal__grid { display: grid; grid-template-columns: 1fr; }
.op-cal__week { display: none; }
.op-cal__week > div { padding: 8px 10px; background: var(--crm-surface-2); color: var(--crm-muted); font-size: 12px; font-weight: 700; text-align: center; }
.op-cal__cell { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; min-width: 0; padding: 10px 12px; border-top: 1px solid var(--crm-line); }
.op-cal__cell--empty { display: none; }
.op-cal__cell.holidaySet { background: var(--crm-surface-2); }
.op-cal__day { display: inline-flex; align-items: center; gap: 6px; min-width: 64px; font-weight: 800; font-variant-numeric: tabular-nums; }
.op-cal__wd { color: var(--crm-muted); font-size: 12px; font-weight: 600; }
.op-cal .holiday { color: var(--crm-danger); }
.op-cal .nowday { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 28px; padding: 0 6px; border-radius: 999px; background: var(--crm-accent); color: var(--crm-on-accent); }
.op-cal__cell form { display: flex; flex: 1; flex-wrap: wrap; align-items: center; gap: 6px; min-width: 0; margin: 0; }
.op-cal__cell select { width: auto; max-width: 100%; }
@media (min-width: 640px) {
	.op-cal__week, .op-cal__grid { grid-template-columns: repeat(7, minmax(0, 1fr)); }
	.op-cal__week { display: grid; }
	.op-cal__cell { flex-direction: column; align-items: stretch; min-height: 96px; border-left: 1px solid var(--crm-line); }
	.op-cal__cell:nth-child(7n + 1) { border-left: 0; }
	.op-cal__cell--empty { display: block; }
	.op-cal__wd { display: none; }
	.op-cal__cell form { flex-direction: column; align-items: stretch; }
	.op-cal__cell select { width: 100%; }
}
</style>
