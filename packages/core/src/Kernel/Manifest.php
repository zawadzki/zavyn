<?php
declare(strict_types=1);

namespace Zavyn\Core\Kernel;

final class Manifest
{
    /**
     * @param list<string> $requires
     * @param list<string> $optional
     * @param list<string> $requiresAny
     * @param list<string> $provides
     * @param list<string> $tags
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly ?string $description,
        public readonly ?string $package,
        public readonly ?string $version,
        /** @var class-string|null */
        public readonly ?string $moduleClass,
        public readonly int $priority,
        public readonly array $requires,
        public readonly array $optional,
        public readonly array $requiresAny,
        public readonly array $provides,
        public readonly ?bool $enabled,
        public readonly array $tags,
        public readonly ?string $source,
    ) {}

    public static function fromArray(array $a, ?string $source = null): self
    {
        $id = (string)($a['id'] ?? '');
        if ($id === '') {
            throw new \InvalidArgumentException('Manifest missing "id"');
        }

        return new self(
            id: $id,
            name: (string)($a['name'] ?? $id),
            description: isset($a['description']) ? (string)$a['description'] : null,
            package: isset($a['package']) ? (string)$a['package'] : null,
            version: isset($a['version']) ? (string)$a['version'] : null,
            moduleClass: isset($a['module']) ? (string)$a['module'] : null,
            priority: (int)($a['priority'] ?? 50),
            requires: self::listOfStrings($a['requires'] ?? []),
            optional: self::listOfStrings($a['optional'] ?? []),
            requiresAny: self::listOfStrings($a['requiresAny'] ?? []),
            provides: self::listOfStrings($a['provides'] ?? []),
            enabled: array_key_exists('enabled', $a) ? (bool)$a['enabled'] : null,
            tags: self::listOfStrings($a['tags'] ?? []),
            source: $source,
        );
    }

    public static function stub(string $id, string $moduleClass, int $priority = 50): self
    {
        return new self(
            id: $id,
            name: $id,
            description: null,
            package: null,
            version: null,
            moduleClass: $moduleClass,
            priority: $priority,
            requires: [],
            optional: [],
            requiresAny: [],
            provides: [],
            enabled: null,
            tags: [],
            source: null,
        );
    }

    /** @return list<string> */
    private static function listOfStrings(mixed $v): array
    {
        $arr = is_array($v) ? $v : [];
        $out = [];
        foreach ($arr as $x) {
            if ($x === null) continue;
            $s = trim((string)$x);
            if ($s !== '') $out[] = $s;
        }
        return array_values(array_unique($out));
    }
}
