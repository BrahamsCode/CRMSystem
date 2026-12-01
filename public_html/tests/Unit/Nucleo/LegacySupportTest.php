<?php

use App\Support\LegacyCheck;
use App\Support\LegacyText;

// LegacyText (get_form / get_form2) y LegacyCheck (error_check.php)

it('limpia como get_form(): recorta espacios y cambia comillas y barra', function () {
    expect(LegacyText::form("　 A&B \"x\" 'y' \\z 　"))->toBe('A&B x ’y’ ￥z')
        ->and(LegacyText::form(['a']))->toBe('')
        ->and(LegacyText::form(null))->toBe('');
});

it('limpia como get_form2(): recorta y escapa HTML con comillas dobles', function () {
    expect(LegacyText::input(" <b>A&B</b> \"x\" 'y' "))->toBe('&lt;b&gt;A&amp;B&lt;/b&gt; &quot;x&quot; \'y\'')
        ->and(LegacyText::inputs(['a' => ' x '], ['a', 'b']))->toBe(['a' => 'x', 'b' => '']);
});

it('valida con las reglas y mensajes de error_check.php', function () {
    $check = (new LegacyCheck)
        ->blank('kaishamei', '　 ')
        ->katakana('kana', 'カタカナ（ア）')
        ->katakana('kana_ok', 'カタカナ 123-()')
        ->num('tel', '03-1234')
        ->zip('zip', '123', '郵便番号')
        ->mailRequired('email', 'mal@')
        ->url('url', 'http://example.com/a?b=1')
        ->mail('mail_vacio', '');

    expect($check->fails())->toBeTrue()
        ->and($check->ng('kaishamei'))->toBe(' class="Ng"')
        ->and($check->messages('kaishamei'))->toBe('<p class="m0">※必須入力項目です。</p>')
        ->and($check->ng('kana'))->toBe(' class="Ng"')
        ->and($check->ng('kana_ok'))->toBe('')
        ->and($check->messages('tel'))->toBe('<p class="m0">※半角数字で入力して下さい。</p>')
        ->and($check->messages('zip'))->toBe('※郵便番号は半角数字7文字で入力して下さい。<br />')
        ->and($check->messages('email'))->toBe('<p class="m0">※メールアドレスが不適切な形式です。</p>')
        ->and($check->ng('url'))->toBe('')
        ->and($check->ng('mail_vacio'))->toBe('');

    expect((new LegacyCheck)->zip('zip', '1234567')->fails())->toBeFalse()
        ->and((new LegacyCheck)->mailRequired('m', '')->messages('m'))->toBe('<p class="m0">※メールアドレスは必須入力項目です。</p>')
        ->and(LegacyCheck::replaceTel('03-1234/56*7ー8'))->toBe('0312345678')
        ->and(LegacyCheck::replaceTel(''))->toBeNull();
});

it('LegacyCheck::text da los mensajes en texto plano para los componentes x-ui.* de la UI moderna', function () {
    $check = (new LegacyCheck)->mailRequired('m', '')->add('m', '<p class="m0">※既に&quot;登録&quot;されています。</p>');

    expect($check->text('m'))->toBe("※メールアドレスは必須入力項目です。\n※既に\"登録\"されています。")
        ->and($check->text('otro'))->toBeNull();
});

it('createHatsuban: epoch + tienda + aleatorio, y determinista con Hatuban::fake()', function () {
    $cd = \App\Services\Nucleo\Hatuban::legacyCd(5);
    expect($cd)->toMatch('/^\d{10}005\d{6}$/');

    \App\Services\Nucleo\Hatuban::fake(1700000000, 41);
    expect(\App\Services\Nucleo\Hatuban::legacyCd(1))->toBe('1700000000001000041')
        ->and(\App\Services\Nucleo\Hatuban::legacyCd(''))->toBe('1700000000000000042')
        ->and(\App\Services\Nucleo\Hatuban::legacyCd(12))->toBe('1700000000012000043');

    \App\Services\Nucleo\Hatuban::unfake();
    expect(\App\Services\Nucleo\Hatuban::legacyCd(1))->not->toStartWith('1700000000');
});
