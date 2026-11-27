<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Term;
use Carbon\CarbonImmutable;

/** Resolves the current academic year / term for the active tenant. */
final class SchoolContext
{
    public static function year(): ?AcademicYear
    {
        return AcademicYear::where('current', true)->latest('id')->first();
    }

    public static function term(?CarbonImmutable $on = null): ?Term
    {
        $on ??= CarbonImmutable::today();
        $year = self::year();
        if (! $year) {
            return null;
        }
        $terms = Term::where('academic_year_id', $year->id)->orderBy('seq')->get();

        return $terms->first(fn ($t) => $on->between($t->starts_on, $t->ends_on))
            ?? $terms->filter(fn ($t) => $t->starts_on->lte($on))->last()
            ?? $terms->first();
    }

    public static function previousTerm(Term $term): ?Term
    {
        return Term::where('academic_year_id', $term->academic_year_id)->where('seq', '<', $term->seq)->orderByDesc('seq')->first();
    }
}
