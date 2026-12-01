{{--
    Hueco de un .swf (放映素材 de tipo SWFファイル). Flash ya no se reproduce: en lugar del
    <object>/<embed> del legacy se deja un recuadro oscuro del tamaño del <embed> (300x200, adaptable)
    con el nombre del archivo. (f) f1 de Doc/qa/verificacion-contenido.md.

    Parámetros:
      $fileName  string  nombre del archivo, p. ej. "20.swf"
--}}
<div class="swfPlaceholder cnt-swf">{{ $fileName }}</div>
