<?php

namespace App\Console\Commands;

use App\Models\Intervention;
use App\Models\School;
use App\Models\User;
use App\Notifications\OverdueReview;
use App\Support\Tenant;
use Illuminate\Console\Command;

class RemindOverdue extends Command
{
    protected $signature = 'schoolpulse:remind-overdue';

    protected $description = 'Notify case owners whose review date has passed (once per day, no learner details in the message)';

    public function handle(): int
    {
        $n = 0;
        foreach (School::where('active', true)->get() as $school) {
            Tenant::run($school->id, function () use (&$n) {
                foreach (Intervention::where('status', 'open')->where('review_on', '<', today())->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<', today()))->get() as $i) {
                    $owner = User::find($i->owner_id);
                    if ($owner && $owner->active) {
                        $owner->notify(new OverdueReview($i->public_id));
                        $i->update(['last_reminded_at' => now()]);
                        $n++;
                    }
                }
            });
        }
        $this->info("Reminders created: $n");

        return self::SUCCESS;
    }
}
