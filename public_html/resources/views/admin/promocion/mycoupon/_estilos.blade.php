{{-- クーポン (UI moderna): estilos comunes de las vistas de mycoupon/. Solo tokens. --}}
<style>
.cp-clamp { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; overflow-wrap: anywhere; }
.cp-text { width: 16em; min-height: 72px; font-size: 12.5px; }
.cp-form { width: 100%; table-layout: fixed; }
.cp-form > tbody > tr > th { width: 190px; }
.cp-form td { overflow-wrap: anywhere; }
.cp-form select, .cp-form input[type=text], .cp-form textarea { max-width: 100%; }
.cp-dates { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.cp-dates .ui-select, .cp-dates .ui-input { width: auto; }
.cp-image img { max-width: 240px; border-radius: var(--crm-radius-ctl); }
.cp-note { font-size: 12.5px; overflow-wrap: anywhere; }
.cp-graph { max-width: 100%; border: 0; }
.mc-phone { width: 260px; max-width: 100%; margin-inline: auto; padding: 34px 10px 40px; border: 1px solid var(--crm-line-strong); border-radius: 36px; background: var(--crm-surface-3); box-shadow: var(--crm-shadow-md); }
.mc-phone__screen { height: 420px; overflow-y: auto; padding: 8px; border-radius: 6px; background: var(--crm-surface); color: var(--crm-ink); font-size: 12.5px; line-height: 1.5; overflow-wrap: anywhere; }
</style>
