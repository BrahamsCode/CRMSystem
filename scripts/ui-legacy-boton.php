<?php
/*
 * Botón «新デザイン» de la UI anterior (:8090): abre la misma pantalla en la UI moderna (:8081).
 * Lo inyecta el contenedor crm-ui-legacy con auto_prepend_file (scripts/ui-legacy.ps1), sin tocar la rama congelada
 * l13/ui-legacy. Solo añade un enlace antes de </body> en las respuestas HTML completas: no cambia formularios,
 * rutas, AJAX, CSV ni descargas. La URL de destino sale de CRM_UI_ALTERNA_URL (por defecto http://localhost:8081).
 */
ob_start(static function (string $buffer): string {
    // Solo HTML (no JSON, CSV, imágenes ni descargas) y solo páginas con </body>
    foreach (headers_list() as $cabecera) {
        if (stripos($cabecera, 'Content-Type:') === 0 && stripos($cabecera, 'text/html') === false) {
            return $buffer;
        }
        if (stripos($cabecera, 'Content-Disposition:') === 0) {
            return $buffer;
        }
    }
    $pos = strripos($buffer, '</body>');
    if ($pos === false) {
        return $buffer;
    }
    $base = rtrim(getenv('CRM_UI_ALTERNA_URL') ?: 'http://localhost:8081', '/');
    $href = htmlspecialchars($base . ($_SERVER['REQUEST_URI'] ?? '/'), ENT_QUOTES, 'UTF-8');
    $boton = '<a id="crm-ui-alterna" href="' . $href . '" title="同じ画面を新デザインで開く" style="position:fixed;right:16px;bottom:16px;z-index:2147483647;'
        . 'display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:999px;background:#d63a3a;color:#fff;'
        . 'font:600 13px/1 system-ui,sans-serif;text-decoration:none;box-shadow:0 4px 14px rgba(0,0,0,.25)">⇄ 新デザイン</a>'
        // Ventanas emergentes (window.open) e iframes (colorbox): sin botón. Se decide en el navegador porque no todas
        // las pantallas normales del legacy tienen #header (p. ej. el inicio de 予約管理)
        . '<script>(function(){try{if(window.opener||window.top!==window.self){var b=document.getElementById("crm-ui-alterna");if(b)b.remove();}}catch(e){}})();</script>';

    return substr($buffer, 0, $pos) . $boton . substr($buffer, $pos);
});
