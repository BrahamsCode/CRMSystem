{{-- Muestras de la galería (se incluye dos veces: claro y dentro de data-mode="dark"). Variable: $kit ('light' | 'dark'), prefijo de ids. --}}
@php
    $rows = [
        ['cd' => 'C0001', 'name' => '山田 花子', 'shop' => '梅田店', 'visits' => 24, 'rank' => 'ゴールド', 'status' => 'success', 'label' => '登録済'],
        ['cd' => 'C0002', 'name' => '佐藤 太郎', 'shop' => 'なんば店', 'visits' => 3, 'rank' => 'レギュラー', 'status' => 'warning', 'label' => '不達'],
        ['cd' => 'C0003', 'name' => '鈴木 一郎', 'shop' => '京都駅前店', 'visits' => 0, 'rank' => '—', 'status' => 'danger', 'label' => '退会済'],
    ];
    $paginator = new \Illuminate\Pagination\LengthAwarePaginator([], 120, 10, 4, ['path' => '/system/ui-kit']);
@endphp

<x-ui.section title="ボタン">
<div class="crm-kit-row">
<x-ui.button variant="primary" icon="check">登録する</x-ui.button>
<x-ui.button icon="search">検索する</x-ui.button>
<x-ui.button variant="ghost" icon="x">キャンセル</x-ui.button>
<x-ui.button variant="danger" icon="trash">削除する</x-ui.button>
<x-ui.button variant="primary" disabled>処理中…</x-ui.button>
<x-ui.button size="sm" icon="download">CSV</x-ui.button>
<x-ui.button size="lg" variant="primary" iconRight="arrow-right">次へ進む</x-ui.button>
<x-ui.button iconOnly icon="printer" aria-label="印刷" />
</div>
</x-ui.section>

<x-ui.section title="バッジ・アラート">
<div class="crm-kit-row">
<x-ui.badge>未設定</x-ui.badge>
<x-ui.badge variant="accent">モジュール色</x-ui.badge>
<x-ui.badge variant="success">登録済</x-ui.badge>
<x-ui.badge variant="warning">不達</x-ui.badge>
<x-ui.badge variant="danger">退会済</x-ui.badge>
<x-ui.badge variant="info" plain>ゴールド</x-ui.badge>
</div>
<x-ui.alert variant="success" title="登録しました">顧客「山田 花子」を登録しました。</x-ui.alert>
<x-ui.alert variant="info">検索条件を指定しない場合は、全件を表示します。</x-ui.alert>
<x-ui.alert variant="warning" dismissible>カードリーダーが接続されていません。</x-ui.alert>
<x-ui.alert variant="danger" title="入力内容を確認してください">※必須項目です。</x-ui.alert>
</x-ui.section>

<x-ui.stats>
<x-ui.stat label="顧客登録数 総計" :value="49020" unit="件" icon="users" hint="解約数 12件" href="#" />
<x-ui.stat label="12月度 登録数" :value="318" unit="件" icon="calendar" hint="前月比 +8%" />
<x-ui.stat label="本日の来店" :value="57" unit="人" icon="trending-up" />
<x-ui.stat label="本日の予約" :value="21" unit="件" icon="clock" />
</x-ui.stats>

<x-ui.card title="フォーム" description="x-ui.field / input / select / textarea / checkbox / radio">
<x-slot:actions><x-ui.badge variant="info" plain>必須はラベルに表示</x-ui.badge></x-slot:actions>
<div class="ui-grid">
<x-ui.input :id="$kit . '-name'" name="name" label="氏名" value="山田 花子" required help="姓と名の間は全角スペース" />
<x-ui.input :id="$kit . '-tel'" name="tel" label="電話番号" value="06-12AB" error="※『電話番号』は半角数字で入力してください。" />
<x-ui.select :id="$kit . '-shop'" name="shop" label="店舗" :options="['1' => '梅田店', '2' => 'なんば店', '3' => '京都駅前店']" selected="2" placeholder="選択してください" />
<x-ui.input :id="$kit . '-off'" name="off" label="会員番号（変更不可）" value="000123" disabled />
</div>
<x-ui.textarea :id="$kit . '-memo'" name="memo" label="メモ" rows="3">来店時にポイントカードを忘れたため、次回付与。</x-ui.textarea>
<x-ui.field label="メール配信">
<div><x-ui.checkbox name="mail[]" value="1" label="お知らせ" checked /><x-ui.checkbox name="mail[]" value="2" label="キャンペーン" /></div>
</x-ui.field>
<x-ui.field label="性別" class="mb-0">
<div><x-ui.radio :name="$kit . '-sex'" value="女性" label="女性" checked /><x-ui.radio :name="$kit . '-sex'" value="男性" label="男性" /><x-ui.radio :name="$kit . '-sex'" value="" label="未回答" /></div>
</x-ui.field>
<x-slot:footer>
<x-ui.button variant="ghost">書き直す</x-ui.button>
<x-ui.button variant="primary" icon="check">確認する</x-ui.button>
</x-slot:footer>
</x-ui.card>

<x-ui.toolbar>
<x-ui.input :id="$kit . '-q'" name="q" label="キーワード" placeholder="氏名・電話番号・会員番号" />
<x-ui.select :id="$kit . '-qshop'" name="qshop" label="店舗" :options="['1' => '梅田店', '2' => 'なんば店']" placeholder="すべて" />
<x-slot:actions>
<x-ui.button variant="ghost">クリア</x-ui.button>
<x-ui.button variant="primary" icon="search">検索する</x-ui.button>
</x-slot:actions>
</x-ui.toolbar>

<x-ui.table caption="顧客一覧">
<x-slot:head>
<tr>
<x-ui.th href="#" direction="asc">会員番号</x-ui.th>
<x-ui.th href="#">氏名</x-ui.th>
<th scope="col">店舗</th>
<x-ui.th href="#" direction="desc" numeric>来店数</x-ui.th>
<th scope="col">ランク</th>
<th scope="col">状態</th>
<th scope="col"><span class="sr-only">操作</span></th>
</tr>
</x-slot:head>
@foreach ($rows as $row)
<tr>
<td class="tnum">{{ $row['cd'] }}</td>
<td class="font-bold">{{ $row['name'] }}</td>
<td>{{ $row['shop'] }}</td>
<td class="is-num">{{ $row['visits'] }}</td>
<td>{{ $row['rank'] }}</td>
<td><x-ui.badge :variant="$row['status']">{{ $row['label'] }}</x-ui.badge></td>
<td class="is-num"><x-ui.button size="sm" variant="ghost" icon="pencil">編集</x-ui.button></td>
</tr>
@endforeach
</x-ui.table>
<x-ui.pager :paginator="$paginator" />

<div class="ui-grid mt-5">
<x-ui.table empty="該当する顧客はいません" emptyDescription="条件を変えて、もう一度検索してください。" />
<x-ui.card>
<x-ui.empty icon="search" title="検索してください" description="上の条件を入れて「検索する」を押すと一覧を表示します。">
<x-ui.button variant="primary" icon="plus">顧客新規登録</x-ui.button>
</x-ui.empty>
</x-ui.card>
</div>

<x-ui.card title="タブ・モーダル">
<x-ui.tabs :tabs="['kihon' => '基本情報', 'rireki' => '来店履歴', 'point' => 'ポイント']" active="kihon">
<x-ui.tab-panel name="kihon"><p>会員番号 000123 ／ 梅田店 ／ ゴールド</p></x-ui.tab-panel>
<x-ui.tab-panel name="rireki"><p>2026/11/28 カット・カラー（担当：田中）</p></x-ui.tab-panel>
<x-ui.tab-panel name="point"><p>保有ポイント 1,240pt</p></x-ui.tab-panel>
</x-ui.tabs>
<div class="crm-kit-row mt-4">
<x-ui.button icon="store" x-data x-on:click="$dispatch('open-modal', '{{ $kit }}-shop')">店舗を選ぶ</x-ui.button>
</div>
<x-ui.modal :name="$kit . '-shop'" title="店舗選択">
<x-ui.select :id="$kit . '-m-shop'" name="m_shop" label="店舗" :options="['1' => '梅田店', '2' => 'なんば店']" />
<x-slot:footer>
<x-ui.button variant="ghost" x-on:click="$dispatch('close-modal', '{{ $kit }}-shop')">キャンセル</x-ui.button>
<x-ui.button variant="primary">決定</x-ui.button>
</x-slot:footer>
</x-ui.modal>
</x-ui.card>

<x-ui.card title="アイコン" description="App\Support\Ui\Icons（Lucide, ISC）">
<ul class="crm-kit-icons">
@foreach (array_keys(\App\Support\Ui\Icons::PATHS) as $icon)
<li><x-ui.icon :name="$icon" :size="20" /><span>{{ $icon }}</span></li>
@endforeach
</ul>
</x-ui.card>
