{{-- Ficha de solo lectura de staff_entry_confirm.php (sin errores) y staff_entry_complete.php (mismo marcado).
     UI moderna (2026-12-01): una tarjeta por bloque del legacy (スタッフ情報1/2, 交通費情報, ホームページ情報, ログイン)
     con .op-dl (resources/css/ui/operaciones.css) en lugar de las tablas de 4 columnas; mismos textos y valores.
     Variables: $data (crudo), $imageUrl, $shopNames, $groupNames (cd => nombre), $hasHomepage, $isAdminAccount --}}
@php($v = fn (string $key) => $data[$key] ?? '')
<x-ui.card title="スタッフ情報1" class="mb-5">
<div class="flex flex-col-reverse gap-6 sm:flex-row">
<dl class="op-dl flex-1">
	<div class="is-wide"><dt>スタッフID</dt><dd>{{ $v('id') }}</dd></div>
	<div class="is-wide"><dt>店舗</dt><dd>{!! e($shopNames[(int) $v('shop_cd')] ?? '', false) !!}</dd></div>
	<div class="is-wide"><dt>名前(カナ)</dt><dd><small>{{ $v('name_kana') }}</small></dd></div>
	<div class="is-wide"><dt>名前</dt><dd class="text-base font-bold">{{ $v('name') }}</dd></div>
	<div><dt>性別</dt><dd>{{ $v('sex') }}</dd></div>
	<div><dt>血液型</dt><dd>{{ $v('bloodtype') }}</dd></div>
	<div><dt>生年月日</dt><dd>{{ $v('birthday') }}</dd></div>
	<div><dt>年齢</dt><dd>{{ $v('age') }}歳</dd></div>
	<div><dt>郵便番号</dt><dd>{{ $v('zip') }}</dd></div>
	<div><dt>都道府県</dt><dd>{{ $v('pref') }}</dd></div>
	<div><dt>市区町村(カナ)</dt><dd><small>{{ $v('add_kana') }}</small></dd></div>
	<div><dt>市区町村</dt><dd>{{ $v('add') }}</dd></div>
	<div class="is-wide"><dt>丁目・番地</dt><dd>{{ $v('add_number') }}</dd></div>
	<div><dt>ビル名(カナ)</dt><dd><small>{{ $v('add_build_kana') }}</small></dd></div>
	<div><dt>ビル名</dt><dd>{{ $v('add_build') }}</dd></div>
	<div><dt>メールアドレス1</dt><dd>{{ $v('email1') }}</dd></div>
	<div><dt>メールアドレス2</dt><dd>{{ $v('email2') }}</dd></div>
	<div><dt>メールアドレス(携帯1)</dt><dd>{{ $v('mmail1') }}</dd></div>
	<div><dt>メールアドレス(携帯2)</dt><dd>{{ $v('mmail2') }}</dd></div>
	<div><dt>電話番号</dt><dd>{{ $v('tel') }}</dd></div>
	<div><dt>FAX番号</dt><dd>{{ $v('fax') }}</dd></div>
	<div><dt>携帯電話番号1</dt><dd>{{ $v('mtel1') }}</dd></div>
	<div><dt>携帯電話番号2</dt><dd>{{ $v('mtel2') }}</dd></div>
</dl>
<dl class="op-dl">
	<div class="op-photo"><dt>スタッフ写真</dt><dd><div id="gazou">@if ($imageUrl)<img src="{{ $imageUrl }}" alt="スタッフ写真" class="mB10" />@else<img src="/system/img/no_photo.gif" alt="No Photo" class="mB10" />@endif</div></dd></div>
</dl>
</div>
</x-ui.card>

<x-ui.card title="スタッフ情報2" class="mb-5">
<dl class="op-dl">
	<div><dt>入社日</dt><dd>{{ $v('entranceday') }}</dd></div>
	<div><dt>退社日</dt><dd>{{ $v('retirementday') }}</dd></div>
	<div class="is-wide"><dt>所属部署</dt><dd>{{ $v('belongpost1') !== '' ? $v('belongpost1') : $v('belongpost') }}</dd></div>
	<div><dt>雇用形態</dt><dd>{{ $v('employmentsystem') }}</dd></div>
	<div><dt>役職</dt><dd>{{ $v('officialposition') }}</dd></div>
	<div><dt>給料単価</dt><dd>{{ $v('salary') }}円</dd></div>
	<div><dt>有給日数</dt><dd>{{ $v('paidholiday') }}日</dd></div>
	<div class="is-wide"><dt>歩合</dt><dd>{{ $v('kingaku_buai') }}%</dd></div>
	<div class="is-wide"><dt>指名許諾</dt><dd>{{ $v('reserve_flg') === '1' ? '受ける' : '受けない' }}</dd></div>
	<div><dt>共通アカウント</dt><dd>{{ $v('common_flg') === '1' ? 'する' : 'しない' }}</dd></div>
	<div><dt>表示優先度（並び順）</dt><dd>{{ $v('rank') }}</dd></div>
	<div class="is-wide"><dt>備考欄</dt><dd>{{ $v('remarks') }}</dd></div>
</dl>
</x-ui.card>

<x-ui.card title="交通費情報" class="mb-5">
<dl class="op-dl">
	<div class="is-wide"><dt>最寄り駅</dt><dd>{{ $v('near_station1') }}線 {{ $v('near_station2') }}駅から {{ $v('near_station3') }} {{ $v('near_station4') }}分</dd></div>
	<div class="is-wide"><dt>交通機関</dt><dd>{{ $v('traf_transport') }}</dd></div>
	<div class="is-wide"><dt>区間</dt><dd>{{ $v('traf_section1_1') }} ～ {{ $v('traf_section1_2') }}</dd></div>
	<div><dt>往復料金</dt><dd>{{ $v('traf_charge') }} 円</dd></div>
	<div><dt>通勤定期代</dt><dd>{{ $v('traf_regularfee') }} 円</dd></div>
	<div class="is-wide"><dt>交通費備考欄</dt><dd>{{ $v('traf_remarks') }}</dd></div>
</dl>
</x-ui.card>

@if ($hasHomepage)
<x-ui.card title="ホームページ情報" class="mb-5">
<dl class="op-dl">
	<div class="is-wide"><dt>ホームページ表示</dt><dd>{{ $v('hyouji_flg') === '1' ? '表示する' : '表示しない' }}</dd></div>
	<div class="is-wide"><dt>写真表示</dt><dd>
			{{ $v('photo_hyouji_flg') === '1' ? '表示する' : '表示しない' }}
		</dd></div>
	<div class="is-wide"><dt>コメント</dt><dd>{!! nl2br(e($v('comment'))) !!}</dd></div>
</dl>
</x-ui.card>
@endif

<x-ui.card title="ログイン" class="mb-5">
<dl class="op-dl">
	<div><dt>ログインID</dt><dd>@if ($isAdminAccount){{ '管理者用ID' }}@else{{ $v('id') }}@endif</dd></div>
	<div><dt>パスワード</dt><dd>@if ($isAdminAccount)管理者用パスワード@else{{ $v('login_pass') }}@endif</dd></div>
@unless ($isAdminAccount)
	<div class="is-wide"><dt>グループ</dt><dd>
				{{ $groupNames[(int) $v('tb_staff_group_cd')] ?? '' }}
			</dd></div>
@endunless
</dl>
</x-ui.card>
