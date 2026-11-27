<?php

namespace App\Services\Ai;

use App\Models\Student;
use App\Models\User;

/**
 * Optional LLM path. OFF by default and never called by tests or the seeded app.
 * Prompt contains NO name, admission number, UPI, school name or guardian detail: only a pseudonym and aggregate figures.
 */
final class LlmDraftGenerator
{
    public static function enabled(): bool
    {
        return (bool) config('schoolpulse.llm.enabled') && config('schoolpulse.llm.adapter') !== null;
    }

    public static function buildPrompt(Student $s, User $by): string
    {
        $f = DraftGenerator::facts($s, $by);
        $lines = ['Write a short, neutral, factual summary for a teacher about Learner A. Do not rank, label, predict or recommend sanctions. Use only these facts.'];
        $a = $f['att'];
        $lines[] = "Attendance this term: present {$a['P']}, late {$a['L']}, unexcused absent {$a['A']}, excused absent {$a['E']} of {$a['days']} days.";
        foreach ($f['rows'] as $subject => $r) {
            $lines[] = "{$subject}: current average ".($r['cur'] ?? 'n/a').'%, previous '.($r['prev'] ?? 'n/a').'%.';
        }
        foreach ($f['flags'] as $fl) {
            $lines[] = "School rule {$fl->rule_key} suggested a review.";
        }

        return implode("\n", $lines);
    }

    /** @return array{body:string,sources:list<string>} */
    public static function generate(Student $s, User $by): array
    {
        if (! self::enabled()) {
            throw new \DomainException('LLM assistance is disabled.');
        }
        $adapter = app(config('schoolpulse.llm.adapter'));
        $text = OutputGuard::assertClean($adapter->complete(self::buildPrompt($s, $by)));

        return ['body' => "Draft for teacher review (language-model generated).\n\n".$text, 'sources' => ['De-identified aggregates: attendance, results, rule ids']];
    }
}
