<?php
// Demo site only (wp-content/mu-plugins/00-demo.php, scripts/demo.sh): local mail capture. Not shipped in any zip.

// No mail leaves the machine: each wp_mail() is written to wp-content/zavyn-mail/ (scripts/demo/mail/ on the host).
add_filter('pre_wp_mail', static function ($short, array $atts): bool {
    $dir = WP_CONTENT_DIR . '/zavyn-mail';
    $to = implode(', ', (array) $atts['to']);
    $file = $dir . '/' . gmdate('Ymd-His') . '-' . substr(md5(uniqid('', true)), 0, 6) . '.txt';
    file_put_contents($file, "To: $to\nSubject: {$atts['subject']}\n\n{$atts['message']}\n");
    return true;
}, 10, 2);
