<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Privacy\Retention;
use App\Support\Tenant;
use Illuminate\Console\Command;

class Purge extends Command
{
    protected $signature = 'schoolpulse:purge {--dry-run : Report counts only} {--school= : School code}';

    protected $description = 'Apply APPROVED retention policies (unapproved placeholders are never enforced; legal holds are respected)';

    public function handle(): int
    {
        foreach (School::when($this->option('school'), fn ($q, $c) => $q->where('code', $c))->get() as $school) {
            $res = Tenant::run($school->id, fn () => Retention::run(null, (bool) $this->option('dry-run')));
            $this->line($school->code.': '.json_encode($res).($this->option('dry-run') ? ' (dry run)' : ''));
        }

        return self::SUCCESS;
    }
}
