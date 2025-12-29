<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class JsonPolicy
{
    /**
     * @param mixed $value
     * @return list<string> errors
     */
    public static function validate(mixed $value): array
    {
        // Encode once
        $json = wp_json_encode($value);

        if (!is_string($json) || $json === '' || $json === 'null') {
            return ['Payload is not JSON-serializable (wp_json_encode failed).'];
        }

        return [];
    }
}
