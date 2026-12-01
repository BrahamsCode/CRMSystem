{{-- Selector de tema: modo (ライト/ダーク/システム) y propuesta de los mockups. Se guarda en localStorage («crm-ui»), por usuario y navegador. --}}
<div class="crm-dd" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
<button type="button" class="crm-tb" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="true" aria-label="表示テーマ" title="表示テーマ">
<span x-show="$store.ui.dark" x-cloak>{!! \App\Support\Ui\Icons::svg('moon', 19) !!}</span><span x-show="!$store.ui.dark">{!! \App\Support\Ui\Icons::svg('sun', 19) !!}</span>
</button>
<div class="crm-dd-panel" x-show="open" x-transition.opacity.duration.120ms x-cloak>
<p class="crm-dd-head">表示モード</p>
<div class="crm-segment" role="group" aria-label="表示モード">
<button type="button" @click="$store.ui.setMode('light')" :aria-pressed="($store.ui.mode === 'light').toString()">{!! \App\Support\Ui\Icons::svg('sun', 15) !!}ライト</button>
<button type="button" @click="$store.ui.setMode('dark')" :aria-pressed="($store.ui.mode === 'dark').toString()">{!! \App\Support\Ui\Icons::svg('moon', 15) !!}ダーク</button>
<button type="button" @click="$store.ui.setMode('system')" :aria-pressed="($store.ui.mode === 'system').toString()">{!! \App\Support\Ui\Icons::svg('monitor', 15) !!}自動</button>
</div>
<p class="crm-dd-head">テーマ</p>
<div role="radiogroup" aria-label="テーマ">
@foreach (['coral' => ['コーラル', 'モジュールごとの色'], 'azul' => ['ブルー', 'コーポレート'], 'ambar' => ['アンバー', '明るいメニュー'], 'minimal' => ['ミニマル', 'モノクロ・コンパクト'], 'washi' => ['和紙', '藍色・明朝見出し']] as $key => [$label, $desc])
<button type="button" role="radio" class="crm-dd-item" @click="$store.ui.setTheme('{{ $key }}')" :aria-checked="($store.ui.theme === '{{ $key }}').toString()" aria-checked="{{ $key === 'coral' ? 'true' : 'false' }}">
<span class="crm-swatch" data-swatch="{{ $key }}"></span><span class="crm-dd-text"><strong>{{ $label }}</strong><small>{{ $desc }}</small></span>
</button>
@endforeach
</div>
</div>
</div>
