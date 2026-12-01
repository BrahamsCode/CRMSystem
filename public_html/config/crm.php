<?php

/*
 * Configuración propia del CRM (núcleo). Los valores secretos van solo en .env, nunca aquí.
 * Lo que había para las tablas nuevas (menús, campos de clientes…) se quitó con la base legacy:
 * queda en git (commit 8d84c98) como referencia.
 */
return [

    /*
     * Prefecturas (都道府県), en el orden JIS del legacy. Se guardan como texto (大阪府), igual que el legacy.
     */
    'prefectures' => [
        '北海道', '青森県', '岩手県', '宮城県', '秋田県', '山形県', '福島県', '茨城県',
        '栃木県', '群馬県', '埼玉県', '千葉県', '東京都', '神奈川県', '新潟県', '富山県',
        '石川県', '福井県', '山梨県', '長野県', '岐阜県', '静岡県', '愛知県', '三重県',
        '滋賀県', '京都府', '大阪府', '兵庫県', '奈良県', '和歌山県', '鳥取県', '島根県',
        '岡山県', '広島県', '山口県', '徳島県', '香川県', '愛媛県', '高知県', '福岡県',
        '佐賀県', '長崎県', '熊本県', '大分県', '宮崎県', '鹿児島県', '沖縄県',
    ],

    /*
     * Entorno del legacy: STAGE=docker abre los menús de mantenimiento (Common::isDevelopmentAuthorityFromIP).
     * En producción debe quedar vacío.
     */
    'stage' => env('STAGE', ''),

    // Versión que muestra システム管理 (system/version.ini del legacy); vacía = tb_package_master
    'version' => env('CRM_VERSION', '2.2.2'),

    /*
     * Interfaz del panel del personal (fase de UI moderna, Doc/planificacion/fase-ui-moderna.md): 'moderna' (layout
     * nuevo con Tailwind, por defecto) o 'legacy' (cabecera, menú y CSS del legacy). Solo para comparar durante la
     * fase: se quita al cerrarla (paso 2).
     */
    'ui' => env('CRM_UI', 'moderna') === 'legacy' ? 'legacy' : 'moderna',

    /*
     * URL base de la UI anterior (p. ej. http://127.0.0.1:8090): la barra superior moderna enlaza la misma pantalla
     * allí con el botón 旧デザイン. Vacía (por defecto, producción) = sin botón.
     */
    'ui_alterna_url' => env('CRM_UI_ALTERNA_URL'),

    // PDF (App\Support\LegacyPdf, mPDF): fuentes japonesas propias opcionales. Sin archivos, mPDF usa su Sun-ExtA.
    'pdf' => [
        'font_dir' => env('CRM_PDF_FONT_DIR', storage_path('fonts')),
        'fonts' => [
            'ipaexg' => ['R' => 'ipaexg.ttf'],   // IPAexゴシック
            'ipaexm' => ['R' => 'ipaexm.ttf'],   // IPAex明朝
        ],
        'default_font' => env('CRM_PDF_DEFAULT_FONT', ''),
    ],

    /* IP de desarrollo (Constant::DEVELOPMENT_IPS del legacy), separadas por comas */
    'developer_ips' => array_filter(array_map('trim', explode(',', (string) env('CRM_DEVELOPER_IPS', '')))),

    /*
     * Proxies de confianza (balanceador del hosting): '*' o IP/rangos separados por comas. Vacío = ninguno, se usa
     * REMOTE_ADDR como el legacy. Detrás de un proxy hace falta para la IP real (developer_ips, límite de login,
     * tb_login_rireki) y para saber que la petición llegó por HTTPS. Lo aplica NucleoServiceProvider::trustProxies().
     */
    'trusted_proxies' => (string) env('TRUSTED_PROXIES', ''),

    /*
     * Login de soporte del proveedor (system/login.php): usuarios `Relation` y `extsupport`
     * verificados contra el servidor externo; entran como `master` con estas claves internas.
     */
    'support' => [
        'relation_login_pass' => env('RELATION_LOGIN_PASS', ''),
        'support_master_pass' => env('SUPPORT_MASTER_PASS', ''),
        'api_host' => env('CRM_SUPPORT_API_HOST', 'b.g-api.net'),
        'timeout' => 15,
    ],

    /*
     * Llamadas a la API externa de la app y del soporte (g-api.net): App\Support\GApi. Apagado fuera de producción
     * (se mira APP_ENV: app()->isProduction() aún no está disponible al cargar la configuración); apagado solo se registra
     * en el log lo que se habría enviado.
     */
    'gapi' => [
        'enabled' => (bool) env('CRM_GAPI_ENABLED', env('APP_ENV', 'production') === 'production'),
    ],

    /* Avisos por correo al soporte del proveedor (vacío = no se envía) */
    'notify' => [
        // shop_new_register.php: alta de tienda
        'shop_created' => env('CRM_NOTIFY_SHOP_CREATED', 'support@glory.ne.jp'),
        // system/contact: 要望・お問い合わせ de la cabecera (お問合せ); el legacy envía desde y hacia esta dirección
        'contact' => env('CRM_NOTIFY_CONTACT', 'crm@extlink.co.jp'),
    ],

    /* Días que se recuerda el usuario en el login (cookie, casilla ログイン情報を保存) */
    'remember_login_id_days' => 90,

];
