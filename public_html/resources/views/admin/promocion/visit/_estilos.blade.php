{{-- 来店履歴 (UI moderna): tablas de recuento (日別, 個別) con la primera columna fija y barras; solo tokens --}}
<style>
.vs-matrix { width: max-content; min-width: 100%; border-collapse: separate; border-spacing: 0; font-variant-numeric: tabular-nums; }
.vs-matrix th, .vs-matrix td { padding: 6px 8px; border-bottom: 1px solid var(--crm-line); text-align: center; white-space: nowrap; }
.vs-matrix thead th { position: sticky; top: 0; z-index: 2; background: var(--crm-surface-2); color: var(--crm-muted); font-size: 12px; font-weight: 700; }
.vs-matrix tbody tr:hover td, .vs-matrix tbody tr:hover th { background: color-mix(in srgb, var(--crm-accent-soft) 45%, var(--crm-surface)); }
.vs-matrix tbody td { vertical-align: bottom; min-width: 2.4em; }
.vs-matrix :is(th, td):first-child { position: sticky; left: 0; z-index: 1; background: var(--crm-surface); text-align: left; font-weight: 600; border-right: 1px solid var(--crm-line); }
.vs-matrix :is(tbody, tfoot) :is(th, td):first-child { min-width: 6em; max-width: 14em; white-space: normal; overflow-wrap: anywhere; }
@media (max-width: 640px) { .vs-matrix :is(tbody, tfoot) :is(th, td):first-child { max-width: 8em; font-size: 12.5px; } }
.vs-name { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
.vs-matrix thead th:first-child { z-index: 3; background: var(--crm-surface-2); }
.vs-matrix .vs-total { font-weight: 800; color: var(--crm-ink); border-left: 1px solid var(--crm-line); }
.vs-matrix tfoot :is(th, td) { background: var(--crm-surface-2); font-weight: 800; border-bottom: 0; }
.vs-matrix tfoot :is(th, td):first-child { background: var(--crm-surface-2); }
.graLink { display: block; text-decoration: none !important; }
.graBar { display: block; width: 10px; margin: 0 auto 2px; border-radius: 3px 3px 0 0; background: var(--crm-accent); }
.graLink:hover .graBar { background: var(--crm-accent-hover); }
.graKensu { display: block; text-align: center; color: var(--crm-muted); font-size: 11.5px; }
</style>
