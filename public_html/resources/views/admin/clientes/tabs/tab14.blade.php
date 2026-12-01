{{-- Legacy: system/category1/inc/detail_tab14.php (pestaña 有料会員状況 de la ficha; parcial sin @extends).
     Los datos de la API MobileShop (CustomerForMobileShop::fetchPaidMemberFlg) los obtiene el controlador (MobileShopClient).
     Variables:
       $customer               (modelo tb_customer: cd, paid_member_flg)
       $paidMemberCancellation (bool: la API devuelve can_ymd no vacío → 月末解約予定)
     JS: jConfirm/jAlert (jquery.alerts.js) que carga la ficha. La URL del fetch es la del legacy
     (/system/category1/inc/ajax_changePaidMemberFlg.php, ruta legacy.clientes.*); en el legacy era relativa ('./'). --}}
@php
    $currentIsPaidMember = (int) $customer->paid_member_flg;
@endphp

<x-ui.card>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-lg">
            現在:@if ($paidMemberCancellation)<span class="ml-2 font-heading text-2xl font-bold text-danger">有料会員ですが月末解約予定です</span>@elseif ($currentIsPaidMember === 2 || $currentIsPaidMember === 3)<span class="ml-2 font-heading text-2xl font-bold text-info">有料会員</span>@else<span class="ml-2 font-heading text-2xl font-bold">無料会員</span>@endif
        </p>
        @if ($paidMemberCancellation)
            <p class="text-sm text-muted">現在解約予定です</p>
        @elseif ($currentIsPaidMember === 2 || $currentIsPaidMember === 3)
            <p class="flex flex-wrap items-center gap-2 text-sm">
                この会員を解約処理して無料会員に、
                <x-ui.button variant="danger" size="sm" type="submit" id="paidMemberSendBtn" value="変更する">変更する</x-ui.button>
            </p>
        @endif
    </div>
    <div class="ui-table-wrap mt-4">
    <table class="ui-table">
        <thead>
            <tr>
                <th scope="col">日時</th>
                <th scope="col">処理内容</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    </div>
</x-ui.card>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var customerCd = "{{ $customer->cd }}";
        var isPaidMemberCurrent = "{{ $currentIsPaidMember }}";
        var paidMemberSendBtn = document.querySelector('#paidMemberSendBtn');
        // Laravel: el botón solo existe para 有料会員; el legacy lanzaba un error de JS con 無料会員
        if (! paidMemberSendBtn) {
            return;
        }

        paidMemberSendBtn.addEventListener("click", function(){

            jConfirm( "解約処理してもよろしいですか？", "会員状況変更処理", function(ret){
                var postdata = {
                    "cd": customerCd,
                    // Laravel: token CSRF para el POST (el legacy no lo tenía)
                    "_token": "{{ csrf_token() }}"
                };

                if (ret) {
                    fetch('/system/category1/inc/ajax_changePaidMemberFlg.php', {
                        method: "POST",
                        cache: "no-cache",
                        body: Object.keys(postdata).reduce((o,key)=>(o.set(key, postdata[key]), o), new FormData())
                    })
                        .then(function(response) {
                            return response.json();
                        })
                        .then(function(myJson) {
                            if (myJson.status != 'ok' && myJson.message != '') {
                                jAlert(myJson.message);
                            } else if (myJson.status == 'ok') {
                                location.reload();
                            }
                        });
                }

            });
            return false;
        });
    });
</script>
