{{--
    Ventanas de configuración de reservas (UI moderna; S3 en préstamo de S2): 予約設定 (settings/*), メニュー, カテゴリ, 設備,
    フリー予約 y スタッフ施術. Son popups (layouts.legacy-popup) que tienen que verse bien a 390 px. Solo tokens.
    - .rs-table: la tabla th/td del legacy a ancho completo; en móvil se apila (th encima del td).
    - #mess / .tsuchiArea: aviso de 設定しました / errores (el JS lo rellena y lo oculta).
--}}
<style>
.rs-nav { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 14px; padding: 0; list-style: none; }
.rs-nav a, .rs-nav span { display: inline-flex; align-items: center; min-height: 32px; padding: 4px 12px; border: 1px solid var(--crm-line); border-radius: 999px; font-size: 13px; text-decoration: none; color: var(--crm-ink); background: var(--crm-surface); }
.rs-nav a:hover { border-color: var(--crm-accent); color: var(--crm-accent-soft-fg); }
.rs-nav [aria-current] { border-color: var(--crm-accent); background: var(--crm-accent); color: var(--crm-on-accent); font-weight: 700; }
.rs-mess { margin: 0 0 12px; padding: 8px 12px; border: 1px solid var(--crm-warning-line); border-radius: var(--crm-radius-ctl); background: var(--crm-warning-soft); color: var(--crm-danger); text-align: center; font-weight: 600; }
.rs-mess:empty { display: none !important; }
.rs-mess .tsuchiArea { color: var(--crm-ink); }
.rs-table { width: 100%; table-layout: fixed; }
.rs-table > tbody > tr > th { width: 35%; }
.rs-table td { overflow-wrap: anywhere; }
.rs-table select, .rs-table input[type=text], .rs-table textarea { max-width: 100%; }
.rs-table select { margin: 2px 0; }
.rs-table .is-center { text-align: center; }
.rs-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--crm-line); }
.rs-rank { display: flex; flex-direction: column; gap: 2px; }
.rs-rank button { width: 28px; height: 22px; padding: 0; border: 1px solid var(--crm-line); border-radius: 6px; background: var(--crm-surface); color: var(--crm-muted); font-size: 11px; cursor: pointer; }
.rs-rank button:hover { border-color: var(--crm-accent); color: var(--crm-accent-soft-fg); }
.rs-note { font-size: 12.5px; color: var(--crm-muted); }
@media (max-width: 640px) {
	.rs-table.is-stack, .rs-table.is-stack > tbody, .rs-table.is-stack > tbody > tr, .rs-table.is-stack > tbody > tr > th, .rs-table.is-stack > tbody > tr > td { display: block; width: auto !important; }
	.rs-table.is-stack > tbody > tr > th { border-bottom: 0; }
}
</style>
