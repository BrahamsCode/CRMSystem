{{--
    マイコレのトップに顧客グループの表記を (solo en mobile_mycolle_edit.php).
    POST: mode=apli_customer_group_disp_upload, apli_customer_group_disp=1|0 (contents_master.int_data).
--}}
<div class="cnt-page">
	<form action="{{ route('admin.mypage.app-images.customer-group') }}" name="uploadFieldForm" method="POST">
		@csrf
		<input type="hidden" name="mode" value="apli_customer_group_disp_upload">
		<x-ui.card title="マイコレのトップに顧客グループの表記を">
			<div class="fieldRadio cnt-options">
				<x-ui.radio name="apli_customer_group_disp" value="1" id="field_1" label="表示する" :checked="$customerGroupDisplay" />
				<x-ui.radio name="apli_customer_group_disp" value="0" id="field_0" label="表示しない" :checked="! $customerGroupDisplay" />
			</div>
			<x-slot:footer>
			<x-ui.button variant="primary" type="submit" value="この内容で変更する">この内容で変更する</x-ui.button>
			</x-slot:footer>
		</x-ui.card>
	</form>
</div>
