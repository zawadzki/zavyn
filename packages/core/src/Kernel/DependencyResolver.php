<?php
declare(strict_types=1);

namespace Zavyn\Core\Kernel;

final class DependencyResolver
{
    /**
     * @param array<string, Manifest> $manifests
     * @return array<string, ModuleStatus>
     */
    public function resolve(array $manifests): array
    {
        // Base disables from manifest/options/filters
        $disabled = $this->baseDisables($manifests);

        $changed = true;
        while ($changed) {
            $changed = false;

            foreach ($manifests as $id => $m) {
                if (isset($disabled[$id])) {
                    continue;
                }

                foreach ($m->requires as $req) {
                    // missing required module entirely
                    if (!isset($manifests[$req])) {
                        $disabled[$id] = 'requires-missing:' . $req;
                        $changed = true;
                        break;
                    }

                    // required module is disabled
                    if (isset($disabled[$req])) {
                        $disabled[$id] = 'requires-disabled:' . $req;
                        $changed = true;
                        break;
                    }
                }
            }
        }

        // Build effective statuses
        $out = [];
        foreach ($manifests as $id => $_m) {
            if (isset($disabled[$id])) {
                $out[$id] = new ModuleStatus(
                    id: $id,
                    state: ModuleState::INACTIVE,
                    reason: $disabled[$id],
                );
            } else {
                $out[$id] = new ModuleStatus(
                    id: $id,
                    state: ModuleState::ACTIVE,
                    reason: null,
                );
            }
        }

        return $out;
    }

    /**
     * Base disables (no dependency propagation).
     *
     * Rules:
     * A) manifest enabled=false
     * B) option zavyn_modules[module_id]=false
     * C) filter zavyn/kernel/disabled_modules
     *
     * @param array<string, Manifest> $manifests
     * @return array<string, string> id => reason
     */
    private function baseDisables(array $manifests): array
    {
        $disabled = [];

        // A) manifest-level enabled=false
        foreach ($manifests as $id => $m) {
            if ($m->enabled === false) {
                $disabled[$id] = 'manifest-disabled';
            }
        }

        // B) DB option: zavyn_modules[module_id]=false disables
        $opt = get_option('zavyn_modules', []);
        if (is_array($opt)) {
            foreach ($opt as $id => $enabled) {
                if ($enabled === false || $enabled === 0 || $enabled === '0') {
                    $disabled[(string) $id] = 'disabled-by-option';
                }
            }
        }

        // C) filter-based disables
        $filterDisabled = apply_filters('zavyn/kernel/disabled_modules', []);
        foreach ((array) $filterDisabled as $k => $v) {
            if (is_int($k)) {
                $disabled[(string) $v] = 'disabled-by-filter';
            } else {
                $disabled[(string) $k] = (string) $v;
            }
        }

        return $disabled;
    }
}
