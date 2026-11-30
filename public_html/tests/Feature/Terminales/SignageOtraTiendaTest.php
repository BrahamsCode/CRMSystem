<?php

use App\Models\Terminales\SignageDisplay;
use App\Models\Terminales\SignageMaterial;
use App\Models\Terminales\SignageProgram;

require_once __DIR__.'/helpers.php';

/*
 * Recorrido con datos aleatorios en :8081 (Doc/qa/verificacion-contenido.md): el detalle enseña 「編集する」 también
 * en los registros de otra tienda, y *_update.php del legacy manda entonces a la portada de 端末管理
 * (`header("Location: ../index.php")`), incluso al master. Antes salía un 404.
 */

beforeEach(fn () => s4Login());

it('editar un 素材, una プログラム o una ディスプレイ de otra tienda vuelve a la portada de 端末管理, como el legacy', function () {
    SignageMaterial::create(['cd' => 500, 'tb_shop_cd' => 2, 'title' => '他店', 'comment' => 'x', 'filetype' => SignageMaterial::FILETYPE_IMAGE, 'disp_flg' => '1', 'rank' => 1]);
    SignageProgram::create(['cd' => 600, 'tb_shop_cd' => 2, 'name' => '他店', 'disp_conf' => SignageProgram::CONF_FILES, 'disp_flg' => '1', 'rank' => 1]);
    SignageDisplay::create(['cd' => 700, 'tb_shop_cd' => 2, 'name' => '他店', 'disp_flg' => '1', 'rank' => 1]);
    $portada = route('legacy.nucleo.category-top.7.index');

    // El detalle sí se ve, con su botón de editar
    $this->get(route('admin.terminales.signage-programs.show', 600))->assertOk()->assertSee('編集する');

    $this->get(route('admin.terminales.signage-materials.edit', 500))->assertRedirect($portada);
    $this->get(route('admin.terminales.signage-programs.edit', 600))->assertRedirect($portada);
    $this->get(route('admin.terminales.signage-displays.edit', 700))->assertRedirect($portada);
    $this->post(route('admin.terminales.signage-displays.update', 700), ['name' => '改ざん', 'tb_c7_movie_program_cds' => '600'])->assertRedirect($portada);

    expect(SignageDisplay::find(700)->name)->toBe('他店');
});

it('editar uno que no existe sigue dando 404', function () {
    $this->get(route('admin.terminales.signage-materials.edit', 9999))->assertNotFound();
    $this->get(route('admin.terminales.signage-programs.edit', 9999))->assertNotFound();
    $this->get(route('admin.terminales.signage-displays.edit', 9999))->assertNotFound();
});
