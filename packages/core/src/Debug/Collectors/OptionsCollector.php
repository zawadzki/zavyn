<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug\Collectors;

final class OptionsCollector
{
    /**
     * @param array<int,array{
     *   module:string,
     *   option:string,
     *   defaults:array<string,mixed>
     * }> $specs
     *
     * @return array<string,array<string,mixed>>
     */
    public static function collect(array $specs): array
    {
        $out = [];

        foreach ($specs as $spec) {
            $module   = (string) ($spec['module'] ?? '');
            $option   = (string) ($spec['option'] ?? '');
            $defaults = (array) ($spec['defaults'] ?? []);

            if ($module === '' || $option === '') {
                continue;
            }

            $raw = get_option($option, null);

            $rawArr = is_array($raw) ? $raw : [];
            $merged = array_merge($defaults, $rawArr);

            $out[$module] = [
                'option'  => $option,
                'exists'  => $raw !== null,
                'raw'     => $rawArr,
                'merged'  => $merged,
                'diff'    => self::diffAssocRecursive($defaults, $merged),
            ];
        }

        return $out;
    }

    /** @return array<string,mixed> */
    private static function diffAssocRecursive(array $defaults, array $merged): array
    {
        $diff = [];

        foreach ($merged as $k => $v) {
            if (!array_key_exists($k, $defaults)) {
                $diff[$k] = $v; // unknown key
                continue;
            }

            $d = $defaults[$k];

            if (is_array($d) && is_array($v)) {
                $sub = self::diffAssocRecursive($d, $v);
                if ($sub !== []) {
                    $diff[$k] = $sub;
                }
                continue;
            }

            if ($v !== $d) {
                $diff[$k] = $v;
            }
        }

        return $diff;
    }
}
