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
        foreach ($manifests as $id => $m) {
            if (isset($disabled[$id])) {
                $out[$id] = new ModuleStatus(
                    id: $id,
                    state: ModuleState::INACTIVE,
                    reason: $disabled[$id],
                );
                continue;
            }

            $warnings = [];
            $missing = [];

            // optional deps
            $missingOptional = $this->missingOptional($m, $manifests);
            if ($missingOptional) {
                $warnings[] = 'optional-missing:' . implode(',', $missingOptional);
            }

            // requiresAny deps
            $missingAny = $this->missingRequiresAny($m, $manifests);
            if ($missingAny !== null) {
                $missing = $missingAny;
                $warnings[] = 'requires-any-missing:' . implode(',', $missingAny);

                $out[$id] = new ModuleStatus(
                    id: $id,
                    state: ModuleState::DEGRADED,
                    reason: 'requires-any-missing',
                    missing: $missing,
                    warnings: $warnings,
                );
                continue;
            }

            $out[$id] = new ModuleStatus(
                id: $id,
                state: ModuleState::ACTIVE,
                reason: null,
                missing: [],
                blockedBy: [],
                conflicts: [],
                warnings: $warnings,
            );
        }

        return $out;
    }

    /**
     * @param array<string, Manifest> $manifests
     * @return list<string>
     */
    private function missingOptional(Manifest $m, array $manifests): array
    {
        if (!$m->optional) return [];

        $missing = [];
        foreach ($m->optional as $opt) {
            if (!$this->isSatisfied($opt, $manifests)) {
                $missing[] = $opt;
            }
        }
        return $missing;
    }

    /**
     * If requiresAny list exists and none are satisfied, returns missing candidates.
     * Otherwise, returns null.
     *
     * @param array<string, Manifest> $manifests
     * @return list<string>|null
     */
    private function missingRequiresAny(Manifest $m, array $manifests): ?array
    {
        if (!$m->requiresAny) return null;

        foreach ($m->requiresAny as $dep) {
            if ($this->isSatisfied($dep, $manifests)) {
                return null;
            }
        }

        // None satisfied, return candidates
        return $m->requiresAny;
    }

    /**
     * A dependency token is satisfied if:
     * - it's an internal module id present
     * - OR it's provided by any manifest via provides[]
     * - OR it's an external capability detected at runtime (acf/scf, etc.)
     *
     * @param array<string, Manifest> $manifests
     */
    private function isSatisfied(string $token, array $manifests): bool
    {
        // internal module id exists
        if (isset($manifests[$token])) {
            return true;
        }

        // provided by any manifest
        foreach ($manifests as $mx) {
            if (in_array($token, $mx->provides, true)) {
                return true;
            }
        }

        // external capabilities
        return $this->externalSatisfied($token);
    }

    private function externalSatisfied(string $token): bool
    {
        // Allow integrations to override/declare external capabilities
        $map = apply_filters('zavyn/kernel/external_provides', []);
        if (is_array($map) && array_key_exists($token, $map)) {
            return (bool) $map[$token];
        }

        return match ($token) {
            'acf' => function_exists('acf_add_local_field_group') || class_exists('ACF'),
            'scf' => class_exists('\\SCF\\SCF') || class_exists('SCF'),
            default => false,
        };
    }

    /**
     * Base disables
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
