<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];

$headline = isset($data['text']) ? (string) $data['text'] : '';
$tag      = isset($data['tag']) ? (string) $data['tag'] : 'h2';
$id       = isset($data['id']) ? (string) $data['id'] : '';

if ($headline === '') return;
?>
<<?= esc_html($tag); ?> id="<?= esc_attr($id); ?>">
<?= esc_html($headline); ?>
</<?= esc_html($tag); ?>>
