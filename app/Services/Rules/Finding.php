<?php

namespace App\Services\Rules;

final class Finding
{
    /** @param list<string> $points */
    public function __construct(
        public readonly string $rule,
        public readonly string $sub,
        public readonly array $points,
        public readonly string $threshold,
        public readonly string $evidence,
    ) {}

    public function hash(): string
    {
        return hash('sha256', $this->rule.'|'.$this->sub.'|'.$this->evidence);
    }
}
