<?php
declare(strict_types=1);

namespace Zavyn\Core;

use Closure;
use ReflectionFunction;
use Throwable;
use Zavyn\Core\Module\ModuleInterface;
use Zavyn\Core\Kernel\DependencyResolver;
use Zavyn\Core\Kernel\Manifest;
use Zavyn\Core\Kernel\ModuleState;
use Zavyn\Core\Kernel\ModuleStatus;
use Zavyn\Core\Kernel\ModuleRegistry;

final class Kernel
{
    public const STATE_NEW      = 'new';
    public const STATE_INIT     = 'init';
    public const STATE_REGISTER = 'register';
    public const STATE_BOOT     = 'boot';
    public const STATE_READY    = 'ready';

    private static ?self $instance = null;

    private string $state = self::STATE_NEW;

    /** @var array<string, Manifest> */
    private array $manifests = [];

    /** @var array<string, class-string<ModuleInterface>> */
    private array $modules = [];

    /** @var array<string, string> */
    private array $disabled = [];

    /** @var array<int, array{ts: float, level: string, msg: string, ctx: array<string,mixed>}> */
    private array $events = [];

    /** @var array<string, mixed> */
    private array $meta = [];

    /** @var array<string, ModuleStatus> */
    private array $statuses = [];

    private function __construct() {}

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public static function boot(): void
    {
        self::instance()->run();
    }

    private function run(): void
    {
        if ($this->state !== self::STATE_NEW) return;

        $this->setMeta('boot_started_at', microtime(true));
        $this->transition(self::STATE_INIT);

        // Allow integrations to adjust providers/options before we collect manifests.
        do_action('zavyn/kernel/init', $this);

        $this->collectManifests();

        // Back-compat: old registration hook.
        $this->transition(self::STATE_REGISTER);
        do_action('zavyn/kernel/register_modules');
        ModuleRegistry::markBooted();

        $this->transition(self::STATE_BOOT);
        $this->resolveAndBoot();

        $this->transition(self::STATE_READY);
        $this->setMeta('boot_finished_at', microtime(true));
        do_action('zavyn/kernel/ready', $this);
        $this->bootModules();
    }

    public function state(): string { return $this->state; }

    /** @return array<string, Manifest> */
    public function manifests(): array { return $this->manifests; }

    /** @return array<string, class-string<ModuleInterface>> */
    public function modules(): array { return $this->modules; }

    /** @return array<string, string> */
    public function disabledModules(): array { return $this->disabled; }

    /** @return array<int, array{ts: float, level: string, msg: string, ctx: array<string,mixed>}> */
    public function events(): array { return $this->events; }

    /** @return array<string,mixed> */
    public function meta(): array { return $this->meta; }

    public function setMeta(string $key, mixed $value): void { $this->meta[$key] = $value; }

    public function pushMeta(string $key, mixed $value): void
    {
        $arr = $this->meta[$key] ?? [];
        if (!is_array($arr)) $arr = [];
        $arr[] = $value;
        $this->meta[$key] = $arr;
    }

    /** @return array<string, ModuleStatus> */
    public function statuses(): array { return $this->statuses; }

    public function setMetaHook(string $moduleId, string $type, string $tag, int $priority, callable $cb, int $args): void
    {
        $this->meta['hooks'] ??= [];
        $this->meta['hooks'][$moduleId] ??= [];

        $this->meta['hooks'][$moduleId][] = [
            'type'     => $type,
            'tag'      => $tag,
            'priority' => $priority,
            'cb'       => $this->stringifyCallback($cb),
            'args'     => $args,
        ];
    }

    /**
     * Back-compat/manual registration.
     * @param class-string<ModuleInterface> $module
     */
    public function addModule(string $id, string $module, int $priority = 50): void
    {
        if ($this->state !== self::STATE_INIT && $this->state !== self::STATE_REGISTER) {
            $this->log('warn', 'Module registered after register phase', ['id' => $id, 'module' => $module]);
            return;
        }
        if (!is_subclass_of($module, ModuleInterface::class)) {
            $this->log('error', 'Module must implement ModuleInterface', ['id' => $id, 'module' => $module]);
            return;
        }

        $this->modules[$id] = $module;
        $this->manifests[$id] ??= Manifest::stub($id, $module, $priority);
    }

    public function disable(string $id, string $reason = 'disabled'): void
    {
        $this->disabled[$id] ??= $reason;
    }

    // ---------------- internals ----------------
    private function bootModules(): void
    {
        $ordered = $this->topoSortWithPriority($this->activeManifests());
        $this->setMeta('boot_order', array_map(fn($m) => $m->id, $ordered));

        foreach ($ordered as $m) {
            $id = $m->id;

            if (isset($this->disabled[$id])) {
                continue;
            }

            if (!$m->moduleClass || !class_exists($m->moduleClass)) {
                continue;
            }

            try {
                do_action('zavyn/kernel/before_module_boot', $id, $m, $this);
                do_action('zavyn/kernel/before_module_runtime_boot', $id, $m, $this);

                $m->moduleClass::boot();

                $this->log('info', 'Module runtime booted', ['id' => $id, 'class' => $m->moduleClass]);

                if (isset($this->disabled[$id])) {
                    $this->log('info', 'Module skipped (disabled)', ['id' => $id, 'reason' => $this->disabled[$id]]);
                    continue;
                }

                do_action('zavyn/kernel/after_module_boot', $id, $m, $this);
                do_action('zavyn/kernel/after_module_runtime_boot', $id, $m, $this);
            } catch (Throwable $e) {
                $this->disable($id, 'runtime-boot-error');
                $this->log('error', 'Module runtime boot failed', ['id' => $id, 'error' => $e->getMessage()]);
            }
        }
    }

    private function transition(string $to): void
    {
        $from = $this->state;
        $this->state = $to;
        $this->log('info', 'Kernel state transition', ['from' => $from, 'to' => $to]);
        do_action('zavyn/kernel/state', $from, $to, $this);
    }

    private function log(string $level, string $msg, array $ctx = []): void
    {
        $this->events[] = [
            'ts'    => microtime(true),
            'level' => $level,
            'msg'   => $msg,
            'ctx'   => $ctx,
        ];
    }

    private function collectManifests(): void
    {
        // Providers can be:
        // - a directory path (we scan for zavyn.manifest.php)
        // - a single file path (returns array)
        // - a callable returning array(s)
        $providers = apply_filters('zavyn/kernel/manifests', []);

        $this->setMeta(
            'manifest_providers',
            array_values(array_map(fn($p) => $this->stringifyProvider($p), (array) $providers))
        );
        $this->setMeta('manifest_files', []);

        foreach ((array)$providers as $provider) {
            try {
                $this->ingestProvider($provider);
            } catch (Throwable $e) {
                $this->log('error', 'Manifest provider failed', [
                    'provider' => $this->stringifyProvider($provider),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // If a manifest has module class, ensure modules map is in sync:
        foreach ($this->manifests as $id => $m) {
            if ($m->moduleClass) {
                $this->modules[$id] = $m->moduleClass;
            }
        }

        $this->log('info', 'Collected manifests', ['count' => count($this->manifests)]);
    }

    private function ingestProvider(mixed $provider): void
    {
        // Callable providers are allowed, but they must return manifest ARRAYS
        if (is_callable($provider)) {
            $result = $provider();

            // If callable returns provider paths (files/dirs), ingest them as providers
            if (is_array($result)) {
                $allStrings = true;
                foreach ($result as $x) {
                    if (!is_string($x)) { $allStrings = false; break; }
                }

                if ($allStrings) {
                    $paths = array_values(array_filter(array_map(
                        static fn($s) => wp_normalize_path((string) $s),
                        $result
                    )));
                    sort($paths, SORT_STRING);

                    foreach ($paths as $p) {
                        // Only recurse into real paths; ignore junk
                        if (is_dir($p) || is_file($p)) {
                            $this->ingestProvider($p);
                        }
                    }
                    return;
                }
            }

            // Otherwise treat callable result as manifest items
            $this->ingestManifestItems($result, 'callable');
            return;
        }

        if (!is_string($provider)) {
            $this->log('warn', 'Unknown manifest provider type', ['provider' => $provider]);
            return;
        }

        // Directory provider: scan for */zavyn.manifest.php
        if (is_dir($provider)) {
            $pattern = rtrim($provider, '/') . '/*/zavyn.manifest.php';
            $files = glob($pattern) ?: [];
            sort($files, SORT_STRING);

            foreach ($files as $file) {
                if (!is_readable($file)) continue;

                $this->pushMeta('manifest_files', $file);

                $items = require $file;
                $this->ingestManifestItems($items, $file);
            }
            return;
        }

        // Single file provider
        if (is_file($provider)) {
            if (!is_readable($provider)) {
                $this->log('warn', 'Manifest provider file not readable', ['provider' => $provider]);
                return;
            }

            $this->pushMeta('manifest_files', $provider);

            $items = require $provider;
            $this->ingestManifestItems($items, $provider);
            return;
        }

        $this->log('warn', 'Manifest provider path not found', ['provider' => $provider]);
    }

    private function ingestManifestItems(mixed $items, ?string $source = null): void
    {
        if (!is_array($items)) {
            $this->log('warn', 'Manifest did not return array', ['source' => $source]);
            return;
        }

        $list = array_is_list($items) ? $items : [$items];

        foreach ($list as $raw) {
            if (!is_array($raw)) continue;
            $m = Manifest::fromArray($raw, $source);
            if (isset($this->manifests[$m->id])) {
                $prev = $this->manifests[$m->id];
                $this->log('warn', 'Manifest overridden', [
                    'id' => $m->id,
                    'prev_source' => $prev->source ?? null,
                    'new_source'  => $m->source ?? null,
                ]);
            }
            $this->manifests[$m->id] = $m;
        }
    }

    private function resolveAndBoot(): void
    {
        $this->applyDisableRules();

        $active = $this->activeManifests();
        $ordered = $this->topoSortWithPriority($active);
        $this->setMeta('register_order', array_map(fn($m) => $m->id, $ordered));

        foreach ($ordered as $m) {
            $id = $m->id;
            if (isset($this->disabled[$id])) continue;

            if (!$m->moduleClass) {
                $this->log('info', 'Manifest has no module class (meta-only)', ['id' => $id]);
                continue;
            }

            if (!class_exists($m->moduleClass)) {
                $this->disable($id, 'missing-module-class');
                $this->log('error', 'Module class missing', ['id' => $id, 'class' => $m->moduleClass]);
                continue;
            }

            if (!is_subclass_of($m->moduleClass, ModuleInterface::class)) {
                $this->disable($id, 'invalid-module-interface');
                $this->log('error', 'Module must implement ModuleInterface', ['id' => $id, 'class' => $m->moduleClass]);
                continue;
            }

            try {
                do_action('zavyn/kernel/before_module_register', $id, $m, $this);
                do_action('zavyn/kernel/before_boot_module', $id, $m, $this);

                $m->moduleClass::register();

                $this->log('info', 'Module register phase complete', ['id' => $id, 'class' => $m->moduleClass]);

                if (isset($this->disabled[$id])) {
                    $this->log('info', 'Module skipped (disabled)', ['id' => $id, 'reason' => $this->disabled[$id]]);
                    continue;
                }

                do_action('zavyn/kernel/after_module_register', $id, $m, $this);
                do_action('zavyn/kernel/after_boot_module', $id, $m, $this);
            } catch (Throwable $e) {
                $this->disable($id, 'boot-error');
                $this->log('error', 'Module boot failed', ['id' => $id, 'error' => $e->getMessage()]);
            }
        }
    }

    /** @return array<string, Manifest> */
    private function activeManifests(): array
    {
        $out = [];
        foreach ($this->manifests as $id => $m) {
            if (isset($this->disabled[$id])) continue;
            $out[$id] = $m;
        }
        return $out;
    }

    private function applyDisableRules(): void
    {
        // User toggles
        $toggles = get_option('zavyn_modules', []);
        if (is_array($toggles)) {
            foreach ($toggles as $id => $enabled) {
                if ($enabled === false) {
                    $this->disable((string) $id, 'disabled-by-user');
                }
            }
        }

        // Dependency rules
        $resolver = new DependencyResolver();
        $this->statuses = $resolver->resolve($this->manifests);
        foreach ($this->statuses as $id => $st) {
            if ($st->state === ModuleState::INACTIVE) {
                $this->disable($id, $st->reason ?? 'inactive');
            }
        }
    }

    private function stringifyCallback(callable $cb): string
    {
        if (is_array($cb) && count($cb) === 2) {
            [$a, $b] = $cb;
            $left = is_object($a) ? get_class($a) : (string) $a;
            return $left . '::' . (string) $b;
        }

        if (is_string($cb)) {
            return $cb;
        }

        if ($cb instanceof \Closure) {
            try {
                $r = new \ReflectionFunction($cb);
                $file = $r->getFileName();
                $line = $r->getStartLine();

                return is_string($file)
                    ? ('closure@' . basename($file) . ':' . (int) $line)
                    : 'closure';
            } catch (\ReflectionException) {
                return 'closure';
            }
        }

        if (is_object($cb) && method_exists($cb, '__invoke')) {
            return get_class((object) $cb) . '::__invoke';
        }

        return 'callable';
    }

    private function stringifyProvider(mixed $provider): string
    {
        if (is_string($provider)) return $provider;
        if (is_array($provider)) return 'array-provider';
        if ($provider instanceof Closure) return $this->stringifyCallback($provider);
        if (is_object($provider)) return get_class($provider);
        return gettype($provider);
    }

    /**
     * @param array<string, Manifest> $manifests
     * @return list<Manifest>
     */
    private function topoSortWithPriority(array $manifests): array
    {
        $inDegree = [];
        $edges = [];

        foreach ($manifests as $id => $m) {
            $inDegree[$id] ??= 0;
            $edges[$id] ??= [];

            foreach ($m->requires as $req) {
                if (!isset($manifests[$req])) continue;
                $edges[$req][] = $id;
                $inDegree[$id] = ($inDegree[$id] ?? 0) + 1;
            }
        }

        $queue = [];
        foreach ($inDegree as $id => $deg) {
            if ($deg === 0) $queue[] = $id;
        }

        $sortQueue = function () use (&$queue, $manifests): void {
            usort($queue, static function (string $a, string $b) use ($manifests): int {
                $pa = $manifests[$a]->priority;
                $pb = $manifests[$b]->priority;
                return $pa === $pb ? strcmp($a, $b) : ($pa <=> $pb);
            });
        };
        $sortQueue();

        $out = [];
        while ($queue) {
            $id = array_shift($queue);
            $out[] = $manifests[$id];

            foreach ($edges[$id] as $to) {
                $inDegree[$to]--;
                if ($inDegree[$to] === 0) {
                    $queue[] = $to;
                    $sortQueue();
                }
            }
        }

        if (count($out) !== count($manifests)) {
            $this->log('error', 'Dependency cycle detected', ['ids' => array_keys($manifests)]);
            $out = array_values($manifests);
            usort($out, static fn(Manifest $x, Manifest $y): int =>
            $x->priority === $y->priority ? strcmp($x->id, $y->id) : ($x->priority <=> $y->priority)
            );
        }

        return $out;
    }

    public function isDisabled(string $id): bool
    {
        return isset($this->disabled[$id]);
    }
}
