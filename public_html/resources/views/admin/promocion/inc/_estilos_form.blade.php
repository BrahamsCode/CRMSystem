{{-- Formularios de configuración (UI moderna): tabla th/td del legacy a ancho completo, sin desbordar con nombres de tienda largos. Solo tokens. --}}
<style>
.fm-table { width: 100%; table-layout: fixed; }
.fm-table > tbody > tr > th { width: 200px; }
.fm-table td { overflow-wrap: anywhere; }
.fm-table select, .fm-table input[type=text], .fm-table textarea { max-width: 100%; }
.fm-table select { margin: 2px 0; }
.fm-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--crm-line); }
.fm-help { margin-top: 20px; padding: 14px 16px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); font-size: 13px; }
.fm-help ol { width: auto !important; max-width: 16em; border-color: var(--crm-line-strong) !important; border-radius: var(--crm-radius-ctl); }
@media (max-width: 640px) {
	.fm-table > tbody > tr > th { width: 110px; }
}
</style>
