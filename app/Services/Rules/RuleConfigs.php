<?php

namespace App\Services\Rules;

use App\Models\RuleConfig;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use Illuminate\Validation\ValidationException;

/** Per-school, versioned rule configuration. Every change creates a new version; flags store the version they used. */
final class RuleConfigs
{
    public static function ensureDefaults(): void
    {
        foreach (config('schoolpulse.rule_defaults') as $key => $def) {
            if (! RuleConfig::where('rule_key', $key)->exists()) {
                RuleConfig::create(['rule_key' => $key, 'version' => 1, 'params' => $def['params'], 'enabled' => true, 'current' => true, 'is_example' => true]);
            }
        }
    }

    /** @return array<string,array{params:array<string,int>,enabled:bool,version:int}> */
    public static function current(): array
    {
        self::ensureDefaults();
        $out = [];
        foreach (RuleConfig::where('current', true)->get() as $c) {
            $out[$c->rule_key] = ['params' => array_map('intval', $c->params), 'enabled' => $c->enabled, 'version' => $c->version, 'id' => $c->id];
        }

        return $out;
    }

    /** @param array<string,mixed> $params */
    public static function update(User $by, string $key, array $params, bool $enabled): RuleConfig
    {
        $ranges = RuleEngine::RANGES[$key] ?? throw ValidationException::withMessages(['rule' => 'Unknown rule']);
        $clean = [];
        foreach ($ranges as $p => [$min, $max]) {
            $v = $params[$p] ?? null;
            if (! is_numeric($v) || (int) $v != $v || $v < $min || $v > $max) {
                throw ValidationException::withMessages(["params.$p" => "Enter a whole number from $min to $max."]);
            }
            $clean[$p] = (int) $v;
        }
        $cur = RuleConfig::where('rule_key', $key)->where('current', true)->first();
        if ($cur && $cur->params == $clean && $cur->enabled === $enabled) {
            return $cur;
        }
        if ($cur) {
            $cur->update(['current' => false]);
        }
        $new = RuleConfig::create([
            'rule_key' => $key, 'version' => ($cur?->version ?? 0) + 1, 'params' => $clean, 'enabled' => $enabled,
            'current' => true, 'is_example' => false, 'changed_by' => $by->id,
        ]);
        AccessLogger::audit($by, 'rule.changed', $key, ['version' => $new->version, 'params' => $clean, 'enabled' => $enabled]);

        return $new;
    }
}
