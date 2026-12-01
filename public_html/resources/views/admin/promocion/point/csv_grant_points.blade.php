{{--
	ポイント一括付与 — legacy: system/category3/point/csv_grant_points.php
	Variables: $posted (hubo envío), $successIds, $errorIds, $error
	UI moderna (paso 1): x-ui.card/field/alert; mismo #form1, #csvFile y #sendBtn (jConfirm).
	El `sessId` del legacy lo sustituye el token CSRF; el resto del HTML y del JS es el mismo.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

{{-- El legacy imprimía `<?=$title?>一覧` con $title sin definir --}}
@section('title', '一覧 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac13").accordion('option', 'active', 0);
	window.scroll(0,0);

	$.alerts.overlayOpacity = 0.5;

	// フォーム送信ボタン
	$('#sendBtn').click(function(){
		try {
			if ( $('#csvFile').get(0).files.length == 0  ) {
				jAlert("ファイルを選択して下さい。", "警告");
				return false;
			}
		} catch (ex) {}

		jConfirm("CSVファイルをアップロードして、ポイント一括付与処理を実行します\nよろしいですか？", "確認",
			function(ret){
				if (ret) {
					$('#form1').submit();
				} else {
					return false;
				}
			}
		);
	});
});
</script>
@endsection

@section('content')
<x-ui.card title="ポイント一括付与">
<x-slot:actions>
	<x-ui.button :href="route('admin.promocion.points.grant-csv', ['mode' => 'base_csv'])" icon="download">ひな形ダウンロード</x-ui.button>
</x-slot:actions>

	<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.promocion.points.grant-csv.store') }}" enctype="multipart/form-data">
		@csrf

		<x-ui.field label="CSVインポート" for="csvFile" help="※ポイント付与リストCSVを選択して下さい">
			<input type="file" name="csvFile" id="csvFile" class="ui-input" />
			<input type="hidden" name="act" value="csvUpload" />
		</x-ui.field>

		<div class="flex justify-end border-t border-line pt-4">
			<x-ui.button variant="primary" id="sendBtn" value="CSVでポイントを一括付与を実行する" icon="check">CSVでポイントを一括付与を実行する</x-ui.button>
		</div>

	</form>

@if ($posted)
	<div class="mt-5 grid gap-3">
	@if (count($successIds) > 0)
		<x-ui.alert variant="success"><p>下記の顧客ID（{{ count($successIds) }}件）にポイント付与しました。</p>
		<textarea class="ui-textarea mt-2" style="height:200px;resize:none;" readonly="readonly" aria-label="付与した顧客ID">{{ implode(',', $successIds) }}</textarea></x-ui.alert>
	@endif
	@if (count($errorIds) > 0)
		<x-ui.alert variant="warning"><p>下記の顧客ID（{{ count($errorIds) }}件）に ポイント付与できませんでした。</p>
		<textarea class="ui-textarea mt-2" style="height:200px;resize:none;" readonly="readonly" aria-label="付与できなかった顧客ID">{{ implode(',', $errorIds) }}</textarea></x-ui.alert>
	@endif
	@if ($error)
		<x-ui.alert variant="danger">{{ $error }}</x-ui.alert>
	@endif
	</div>
@endif
</x-ui.card>
@endsection
