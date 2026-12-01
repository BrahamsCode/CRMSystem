{{--
    Legacy: system/category9/yoyaku/ajax_free_yoyaku_rank.php (fragmento que free_yoyaku carga en .tableDisp).
    Variables:
      $shopCd  int        tienda.
      $ranking Collection objetos {cd (tb_staff.cd), name, rank (send_vl del legacy), prev_cd (empleado de la fila anterior)}.
    UI moderna (paso 1, S3 en préstamo de S2): ui-table y botones ▲▼ (.rs-rank); misma llamada statusControl.
--}}
@if ($ranking->isNotEmpty())
<div class="px-5 pt-4"><h3 class="m-0 text-[15px] font-bold">フリー予約の割り当て優先順位</h3><p class="rs-note mt-1">※上にあるスタッフが優先してフリー予約に割り当てられます。</p></div>
<div class="ui-table-wrap mt-3"><table class="ui-table"><thead><tr><th scope="col">優先順位</th><th scope="col">スタッフ名</th><th scope="col"><span class="sr-only">順番</span></th></tr></thead><tbody>@foreach ($ranking as $row)<tr><td class="tnum">{{ $loop->iteration }}</td><td>{{ $row->name }}</td><td><div class="rs-rank"><button type="button" aria-label="上へ" onclick="statusControl('{{ $shopCd }}', 'rankup', '{{ $row->cd }}', '{{ $row->prev_cd }}', '{{ $row->rank }}')">▲</button><button type="button" aria-label="下へ" onclick="statusControl('{{ $shopCd }}', 'rankdown', '{{ $row->cd }}', '{{ $row->prev_cd }}', '{{ $row->rank }}')">▼</button></div></td></tr>@endforeach</tbody></table></div>
@endif
