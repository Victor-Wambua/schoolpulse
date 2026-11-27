<?php

namespace App\Services;

use App\Models\GradingScheme as SchemeModel;
use App\Models\User;
use App\Services\Privacy\AccessLogger;
use Illuminate\Validation\ValidationException;

/**
 * Configurable competency bands (labels, cut-offs, weights) per school.
 * The shipped default is an EXAMPLE scheme and is never presented as official (KNEC/KICD) grading.
 */
final class GradingScheme
{
    public static function current(): SchemeModel
    {
        return SchemeModel::where('current', true)->latest('id')->first() ?? SchemeModel::create([
            'name' => config('schoolpulse.example_scheme.name'), 'is_example' => true, 'current' => true, 'version' => 1,
            'bands' => config('schoolpulse.example_scheme.bands'),
        ]);
    }

    /** @param list<array{label:string,min:float|int,weight:float|int,description?:string}> $bands @return array{label:string,min:float,weight:float,description:string} */
    public static function bandFor(array $bands, float $pct): array
    {
        usort($bands, fn ($a, $b) => $b['min'] <=> $a['min']);
        foreach ($bands as $b) {
            if ($pct >= $b['min']) {
                return $b + ['description' => ''];
            }
        }

        return end($bands) + ['description' => ''];
    }

    /** @param array<int,array<string,mixed>> $bands @return list<array<string,mixed>> */
    public static function validate(array $bands): array
    {
        $clean = [];
        $mins = [];
        foreach ($bands as $i => $b) {
            $label = trim((string) ($b['label'] ?? ''));
            $min = $b['min'] ?? null;
            $w = $b['weight'] ?? null;
            if ($label === '' || mb_strlen($label) > 40) {
                throw ValidationException::withMessages(["bands.$i.label" => 'Each band needs a label (max 40 characters).']);
            }
            if (! is_numeric($min) || $min < 0 || $min > 100) {
                throw ValidationException::withMessages(["bands.$i.min" => 'Lower bound must be 0 to 100.']);
            }
            if (! is_numeric($w) || $w < 0 || $w > 100) {
                throw ValidationException::withMessages(["bands.$i.weight" => 'Weight must be a number from 0 to 100.']);
            }
            if (in_array((float) $min, $mins, true)) {
                throw ValidationException::withMessages(["bands.$i.min" => 'Bands must not overlap: two bands share the same lower bound.']);
            }
            $mins[] = (float) $min;
            $clean[] = ['label' => $label, 'min' => (float) $min, 'weight' => (float) $w, 'description' => mb_substr(trim((string) ($b['description'] ?? '')), 0, 200)];
        }
        if (count($clean) < 2 || count($clean) > 12) {
            throw ValidationException::withMessages(['bands' => 'Use between 2 and 12 bands.']);
        }
        if (! in_array(0.0, $mins, true)) {
            throw ValidationException::withMessages(['bands' => 'One band must start at 0 so every mark maps to a band.']);
        }
        usort($clean, fn ($a, $b) => $b['min'] <=> $a['min']);

        return $clean;
    }

    public static function update(User $by, string $name, array $bands): SchemeModel
    {
        $clean = self::validate($bands);
        $cur = self::current();
        $cur->update(['current' => false]);
        $new = SchemeModel::create(['name' => trim($name) ?: 'School scheme', 'is_example' => false, 'current' => true, 'version' => $cur->version + 1, 'bands' => $clean, 'changed_by' => $by->id]);
        AccessLogger::audit($by, 'grading_scheme.changed', (string) $new->version, ['bands' => count($clean)]);

        return $new;
    }
}
