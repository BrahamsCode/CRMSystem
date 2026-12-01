{{-- Modal スケジュール設定 de staff_shift.php: por empleado (#modal<cd>, botón .setShift con data-staff_cd) o el
     de edición (#modalEdit, botón .setShiftEdit, con hidden key/staff_cd y el nombre en .staffName).
     UI moderna (2026-12-01): x-ui.modal (lo abre data-toggle="modal" con el shim de la vista). Dentro se conservan lo que
     lee add.shift.js: .modal con el id, .modal-body seguido de .modal-footer, .sk_select / .ek_select / .kubun_select /
     .komment_textarea y [name=key|staff_cd|sk|ek|kubun|komment]. Los botones son type="button": el modal ya no se
     saca del <form> (el plugin de Bootstrap lo movía al body) y un submit guardaría el tablero.
     Variables: $id, $staffName (null en #modalEdit), $button, $staffCd, $timeStr, $kinds --}}
<x-ui.modal :name="$id" title="スケジュール設定">
<div id="{{ $id }}" class="modal op-shift-modal" tabindex="-1" role="dialog">
@if ($staffName === null)
	<input type="hidden" name="key" value="">
	<input type="hidden" name="staff_cd" value="">
@endif
	<div class="modal-body">
		<x-ui.field label="スタッフ名">
		<p class="m-0">@if ($staffName === null)<span class="staffName"></span>@else{!! $staffName !!}@endif</p>
		</x-ui.field>
		<x-ui.field label="シフト時間" :for="$id.'-sk'">
		<span class="flex flex-wrap items-center gap-2">
		<select name="sk" id="{{ $id }}-sk" class="sk_select ui-select w-auto">
@foreach ($timeStr as $time)
			<option value="{{ $time }}">{{ $time }}</option>
@endforeach
		</select> ～
		<select name="ek" class="ek_select ui-select w-auto" aria-label="シフト時間（終了）">
@foreach ($timeStr as $time)
			<option value="{{ $time }}">{{ $time }}</option>
@endforeach
		</select>
		</span>
		</x-ui.field>
@if ($kinds->isNotEmpty())
		<x-ui.field label="役職" :for="$id.'-kubun'">
		<select name="kubun" id="{{ $id }}-kubun" class="kubun_select ui-select">
@foreach ($kinds as $kind)
			<option value="{{ $kind->cd }}">{{ $kind->name }}</option>
@endforeach
		</select>
		</x-ui.field>
@endif
		<x-ui.field label="メモ" :for="$id.'-komment'">
		<div class="form-group">
			<textarea name="komment" id="{{ $id }}-komment" class="form-control komment_textarea ui-textarea"></textarea>
		</div>
		</x-ui.field>
	</div>
	<div class="modal-footer">
		<button type="button" class="ui-btn" data-dismiss="modal">閉じる</button>
		<button type="button" class="ui-btn ui-btn--primary {{ $button }}" data-dismiss="modal" @if ($staffCd !== null) data-staff_cd="{{ $staffCd }}" @endif>設定</button>
	</div>
</div>
</x-ui.modal>
