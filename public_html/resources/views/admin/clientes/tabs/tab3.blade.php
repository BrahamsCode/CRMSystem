{{-- Legacy: system/category1/inc/detail_tab3.php (販促用情報; la incluye tabs/tab1 y también se abre sola con ?tab=3).
     Variables:
       $customer           modelo tb_customer (columnas legacy)
       $showReminderMail   bool: tb_base_system cd IN (9, 11) con system_flg = 1 (fila 予約リマインダーメール配信有無)
       $customerGroupName  string|null: make_customer_group_hyouji(tb_customer_group_cd) → tb_customer_group.name
       $raitenDoukiName    string|null: make_raiten_douki_hyouji(tb_raiten_douki_master_cd) → tb_raiten_douki_master.name --}}
<!--販促用情報table start-->
<x-ui.card class="tabBody mt-4">
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div><dt class="text-xs font-medium text-muted">メルマガ配信有無</dt><dd class="mt-0.5 break-words text-ink">@if ($customer->mailmaga_flg == '1')配信する@elseif ($customer->mailmaga_flg == '9')不達配信@else配信しない@endif</dd></div>
	<div><dt class="text-xs font-medium text-muted">アドレス区分</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->mailmaga_email_type }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">不達配信数</dt><dd class="mt-0.5 break-words text-ink"><span class="text3L">{{ $customer->error_send_cnt ?: '0' }}</span> 回<br />
		送信エラーが3回になると、配信不能アドレスと認識されて、「不達配信」扱いになります。<br />
		<small>不達配信回数は、ネットワーク状況やキャリア都合にも影響されます。<br />
		正確に配信エラーを表示するものではありません。<br />
		ひとつの目安としてご確認ください。</small></dd></div>
	<div><dt class="text-xs font-medium text-muted">機種情報</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->mobile_kishu }}<br />
		<small>機種情報はお客様による登録時・情報変更時・マイページログイン時に更新されます。</small>

		<div class="mt-1">かんたんログイン ： <strong>
		@if ($customer->easy_login)設定済み@else未設定@endif</strong>
		</div></dd></div>
	@if ($showReminderMail ?? false)
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">予約リマインダーメール配信有無</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->stop_yoyaku_reminder_mail_flg == '1' ? '配信しない' : '配信する' }}</dd></div>
	@endif

	<div><dt class="text-xs font-medium text-muted">顧客グループ</dt><dd class="mt-0.5 break-words text-ink">{{ $customerGroupName ?? '' }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">新規来店動機</dt><dd class="mt-0.5 break-words text-ink">{{ $raitenDoukiName ?? '' }}</dd></div>
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">備考</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->bikou }}</dd></div>
</dl>
</x-ui.card>
<!--販促用情報table end-->
