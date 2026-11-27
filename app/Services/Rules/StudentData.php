<?php

namespace App\Services\Rules;

/**
 * Plain input for the rule engine (no database access inside rules).
 *
 * attendance: list of ['date' => 'Y-m-d', 'status' => 'P|L|A|E'] for the CURRENT term, ascending by date.
 * results:    list of ['id' => int, 'subject' => string, 'name' => string, 'date' => 'Y-m-d',
 *             'term' => 'current'|'previous', 'pct' => float|null, 'status' => 'scored|absent|excused|missing'], ascending by date.
 */
final class StudentData
{
    /** @param list<array<string,mixed>> $attendance @param list<array<string,mixed>> $results */
    public function __construct(public readonly array $attendance = [], public readonly array $results = []) {}
}
