<?php
// Smoke test autoloader at wp-content/vendor/autoload.php. Stands in for Composer's: the repo's vendor/
// uses symlinks that do not resolve inside the container.
spl_autoload_register(static function (string $class): void {
    $map = [
        'Zavyn\\Core\\'           => WP_CONTENT_DIR . '/mu-plugins/zavyn-core/src/',
        'Zavyn\\Security\\'       => WP_CONTENT_DIR . '/mu-plugins/zavyn-security/src/',
        'Zavyn\\AdminTheme\\'     => WP_CONTENT_DIR . '/mu-plugins/zavyn-admin-theme/src/',
        'Zavyn\\ContentBuilder\\' => WP_CONTENT_DIR . '/plugins/zavyn-content-builder/src/',
    ];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});
