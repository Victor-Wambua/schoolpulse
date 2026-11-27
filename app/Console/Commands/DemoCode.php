<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Totp;
use Illuminate\Console\Command;

class DemoCode extends Command
{
    protected $signature = 'schoolpulse:demo-code {email}';

    protected $description = 'Print the current TOTP code for a SYNTHETIC demo user (never available in production mode)';

    public function handle(): int
    {
        if (config('schoolpulse.mode') === 'production') {
            $this->error('Disabled in production mode.');

            return self::FAILURE;
        }
        $u = User::where('email', $this->argument('email'))->first();
        if (! $u || ! $u->mfa_secret) {
            $this->error('No such user with two-step enabled.');

            return self::FAILURE;
        }
        $this->line(Totp::code($u->mfa_secret));

        return self::SUCCESS;
    }
}
