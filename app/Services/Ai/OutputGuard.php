<?php

namespace App\Services\Ai;

/** Refuses drafts that rank, label, punish or decide. Applied to every generator's output. */
final class OutputGuard
{
    private const FORBIDDEN = [
        'rank', 'ranked', 'ranking', 'top of the class', 'bottom of the class', 'worst', 'best student', 'failing', 'failure', 'lazy', 'stupid', 'dull',
        'punish', 'punishment', 'discipline', 'expel', 'expelled', 'exclude', 'excluded', 'suspend', 'suspended', 'detention', 'sanction', 'repeat the year', 'must repeat',
        'at risk', 'problem student', 'will drop out', 'will fail', 'predict',
    ];

    /** @return list<string> violations */
    public static function violations(string $text): array
    {
        $t = mb_strtolower($text);
        $out = [];
        foreach (self::FORBIDDEN as $w) {
            if (preg_match('/\b'.preg_quote($w, '/').'\b/u', $t)) {
                $out[] = $w;
            }
        }

        return $out;
    }

    public static function assertClean(string $text): string
    {
        if ($v = self::violations($text)) {
            throw new \DomainException('Draft rejected by output guard: '.implode(', ', $v));
        }

        return $text;
    }
}
