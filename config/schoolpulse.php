<?php

return [
    'mode' => env('APP_MODE', 'demo'), // demo | staging | production
    'demo_password' => env('DEMO_PASSWORD'), // synthetic demo users only (seeder)

    // Roles. Platform admin has no student-data access. "teacher" is split into class/subject teacher by assignments.
    'staff_roles' => ['school_admin', 'head', 'deputy', 'teacher', 'case_manager', 'auditor'],
    'mfa_roles' => ['platform_admin', 'school_admin', 'head', 'deputy', 'teacher', 'case_manager', 'auditor'],

    'idle_timeout_minutes' => (int) env('SESSION_LIFETIME', 30),
    'break_glass_minutes' => 60,
    'min_cell_size' => 5, // aggregate views hide groups smaller than this

    'go_live_gate' => [
        'legal_review' => env('GOLIVE_LEGAL_REVIEW', false),
        'guardian_consent_process' => env('GOLIVE_GUARDIAN_CONSENT_PROCESS', false),
        'dpo_appointed' => env('GOLIVE_DPO_APPOINTED', false),
        'retention_approved' => env('GOLIVE_RETENTION_APPROVED', false),
        'pentest' => env('GOLIVE_PENTEST', false),
    ],

    'llm' => [
        'enabled' => filter_var(env('SCHOOLPULSE_LLM_ENABLED', false), FILTER_VALIDATE_BOOLEAN), // default OFF
        'adapter' => null, // class-string implementing App\Services\Ai\LlmAdapter, never configured by default
    ],

    // EXAMPLE thresholds. Not research-validated; each school must set and review its own.
    'rule_defaults' => [
        'R1' => ['name' => 'Repeated unexcused absence', 'params' => ['window' => 10, 'count' => 3]],
        'R2' => ['name' => 'Low attendance this term', 'params' => ['pct' => 90, 'min_days' => 10]],
        'R3' => ['name' => 'Falling marks in a subject', 'params' => ['drop' => 20]],
        'R4' => ['name' => 'Missed assessments', 'params' => ['count' => 2]],
        'R5' => ['name' => 'Low results in a subject, repeatedly', 'params' => ['cut' => 35]],
        'R6' => ['name' => 'Change in overall term average', 'params' => ['delta' => 15, 'min_results' => 3]],
    ],

    // EXAMPLE grading scheme. Not official. Verify against official KNEC/KICD documents before use.
    'example_scheme' => [
        'name' => 'Example scheme - verify against official KNEC/KICD documents before use',
        'bands' => [
            ['label' => 'Band 4', 'min' => 75, 'weight' => 4, 'description' => 'Working well beyond the expected level'],
            ['label' => 'Band 3', 'min' => 50, 'weight' => 3, 'description' => 'Working at the expected level'],
            ['label' => 'Band 2', 'min' => 30, 'weight' => 2, 'description' => 'Getting close to the expected level'],
            ['label' => 'Band 1', 'min' => 0, 'weight' => 1, 'description' => 'Needs more support to reach the expected level'],
        ],
    ],

    'retention_defaults' => [ // placeholders, NOT approved; confirm with counsel
        'attendance' => 7, 'marks' => 7, 'notes' => 7, 'messages' => 2, 'access_logs' => 3, 'documents' => 7, 'flags' => 2,
    ],
];
