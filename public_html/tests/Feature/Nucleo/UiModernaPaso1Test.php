<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__ . '/helpers.php';

/*
 * Paso 1 de la UI moderna, tanda de S1 (admin/nucleo, admin/base/index, ショートカット, お問い合わせ): las vistas
 * pasan a los componentes x-ui.* conservando lo que leen el servidor y los JS del legacy (UI-MODERNA.md §5-6).
 */

beforeEach(function () {
    seedNucleo();
    loginAs('master', 'secreto1');
});

it('ショートカット管理: la lista ordenable conserva el contrato del sortable y del AJAX de orden', function () {
    DB::table('tb_base_system_child')->insert(['cd' => 10, 'tb_base_system_cd' => 1, 'system_name' => '顧客情報', 'system_flg' => '1', 'rank' => 1]);
    DB::table('tb_bookmark')->insert([
        ['cd' => 1, 'tb_base_system_cd' => 1, 'tb_base_system_child_cd' => 10, 'url' => '/system/category1/customer/customer_list.php', 'bookmark_name' => '顧客検索', 'title' => '顧客検索', 'naiyou' => '顧客を探す', 'bookmark_flg' => '1', 'disp_flg' => '1', 'rank' => 1, 'user_rank' => 1],
    ]);

    $this->get('/system/category0/config/bookmark.php')->assertOk()
        ->assertSee('<ul id="bookmarkList" class="crm-sortable">', false)
        ->assertSee('<li class="ui-state-default" cd="1">', false)
        ->assertSee("containment: '.wrap'", false)
        ->assertSee('url: "ajax_bookmark.php"', false)
        ->assertSee('<div id="result"', false)
        ->assertSee('<div class="wrap">', false)
        ->assertSee('href="bookmark_list.php"', false)
        ->assertDontSee('/system/css/', false);

    // sin registros: estado vacío con el texto del legacy
    DB::table('tb_bookmark')->update(['bookmark_flg' => '0']);
    $this->get('/system/category0/config/bookmark.php')->assertSee('登録されているリストが存在しません。')->assertDontSee('id="bookmarkList"', false);
});

it('ショートカット管理: el formulario de funciones conserva form1/resetForm, act_flg y los botones con frm/mess para jConfirm', function () {
    $this->get('/system/category0/config/bookmark_list.php')->assertOk()
        ->assertSee('<form action="" method="post" name="resetForm" id="resetForm">', false)
        ->assertSee('class="ui-btn ui-btn--ghost ui-btn--sm submitBtn" frm="resetForm" mess="初期化してよろしいですか？"', false)
        ->assertSee('<input type="hidden" name="act_flg" value="reset" />', false)
        ->assertSee('jConfirm(mess,', false)
        ->assertDontSee('/system/css/', false);
});

it('お問い合わせ: el formulario conserva campos, etiquetas, el límite de 400 caracteres y el envío', function () {
    $html = $this->get('/system/contact/?wintype=no_headers')->assertOk()
        ->assertSee('<form method="post" name="form1" id="form1" action="/system/contact/index.php">', false)
        ->assertSee('name="kaishamei" id="kaishamei"', false)
        ->assertSee('name="tantou_name"', false)
        ->assertSee('name="tantou_name_kana"', false)
        ->assertSee("var textarea = $('#comment');", false)
        ->assertSee('name="enter" id="enter" value="送信内容の確認"', false)
        ->assertSee('<input type="hidden" name="act" value="up">', false)
        ->assertDontSee('/system/css/', false)
        ->getContent();

    expect($html)->toMatch('#<label class="ui-field__label" for="comment">本文<span class="ui-field__req">必須</span></label>#u')
        ->and($html)->toMatch('#<textarea[^>]*name="comment"[^>]*id="comment"#')
        ->and($html)->toContain('<label class="ui-field__label" for="tantou_name">担当者名</label>');
});

it('基本情報管理トップ: portada moderna con el menú del módulo en tarjetas', function () {
    DB::table('tb_base_system')->where('cd', 0)->update(['system_name' => '基本情報管理']);

    $this->get('/system/category0/')->assertOk()
        ->assertSee('<h1 class="crm-cover__title">基本情報管理</h1>', false)
        ->assertSee('class="crm-quick__card"', false)
        ->assertSee('/system/category0/shop/shop_list.php', false)
        ->assertDontSee('cover0.gif')
        ->assertDontSee('/system/css/', false);
});

it('puente: el botón 画像選択 de AjaxUpload tiene tamaño y texto sin mainStyle.css (pedido de S3)', function () {
    $css = file_get_contents(resource_path('css/ui/puente.css'));

    expect($css)->toContain(".crm-legacy :is(p[id^='contents_img'], #photo, #photo0, #photo2, .up_photo) {")
        ->and($css)->toContain("content: '画像選択';")
        ->and($css)->toMatch('#\.up_photo\)\s*\{[^}]*height:\s*38px;[^}]*cursor:\s*pointer;#s');
});

it('jquery.colorbox.js común funciona con jQuery 3 (mismo arreglo que el de category3, S3 2e1fcfd)', function () {
    $js = file_get_contents(public_path('legacy/system/js/jquery.colorbox.js'));

    expect($js)->toContain('isIE = $.support.opacity === false')
        ->and($js)->toContain('if ($cbox.is(":hidden")) { $cbox.show(); }')
        ->and($js)->not->toMatch('/\$\(\)\.(un)?bind\(/')
        ->and(substr_count($js, '$(document).bind('))->toBe(2)
        ->and(substr_count($js, '$(document).unbind('))->toBe(2);
});
