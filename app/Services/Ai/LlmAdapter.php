<?php

namespace App\Services\Ai;

/**
 * Optional language-model adapter. DEFAULT OFF: no implementation ships and none is called by the app or tests.
 * Prompts are built from de-identified, minimal data (see LlmDraftGenerator). Output must pass OutputGuard.
 */
interface LlmAdapter
{
    public function complete(string $prompt): string;
}
