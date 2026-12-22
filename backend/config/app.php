<?php

declare(strict_types=1);

/**
 * Devioz Store — Configuración General de la Aplicación
 */

$envVal = static function (string $key, string $default = ''): string {
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }
    $val = getenv($key);
    return ($val !== false && $val !== '') ? (string)$val : $default;
};

$detectedUrl = 'http://localhost/Devioz-Portafolio-de-Proyectos/public';
if (!empty($_SERVER['HTTP_HOST'])) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $detectedUrl = ($isHttps ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
}

return [
    'name' => $envVal('APP_NAME', 'Devioz Store'),
    'env' => $envVal('APP_ENV', 'local'),
    'debug' => filter_var($envVal('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'url' => rtrim($envVal('APP_URL', $detectedUrl), '/'),
    'timezone' => $envVal('APP_TIMEZONE', 'America/Lima'),

    // Valores predeterminados centralizados del Design System Corporativo (OBS-002)
    'appearance_defaults' => [
        'wallpaper' => 'corporate-dark',
        'surface'   => 'dark',
        'accent'    => 'lime',
    ],
    
    // Configuración de subidas (Uploads)
    'upload' => [
        'max_size' => (int)$envVal('UPLOAD_MAX_SIZE', '524288000'), // 500 MB en bytes
        'allowed_types' => explode(',', $envVal('UPLOAD_ALLOWED_TYPES', 'pdf,zip,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,gif,svg,mp3,wav,ogg,webm,m4a,mp4,txt,json')),
        'path' => DEVIOZ_PUBLIC . '/uploads',
        'private_path' => $envVal('UPLOAD_PRIVATE_PATH', DEVIOZ_BACKEND . '/storage/private/uploads'),
    ],

    // Configuración de Inteligencia Artificial para LABVA (Groq + Gemini + Local Fallback)
    'ai' => [
        'groq_api_key' => $envVal('GROQ_API_KEY', ''),
        'groq_model' => $envVal('GROQ_MODEL', 'llama-3.3-70b-versatile'),
        'gemini_api_key' => $envVal('GEMINI_API_KEY', ''),
        'gemini_model' => $envVal('GEMINI_MODEL', 'gemini-1.5-flash'),
    ],
];
