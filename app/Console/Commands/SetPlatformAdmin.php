<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetPlatformAdmin extends Command
{
    protected $signature = 'platform:admin {email : Email of an existing user} {--revoke : Remove admin access instead}';

    protected $description = 'Give a user access to the platform settings, or remove it';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user found with this email.');

            return self::FAILURE;
        }

        // Not mass assignable on purpose: no form may ever set it.
        $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();

        $this->info($user->email.($user->is_admin ? ' is now a platform admin.' : ' is no longer a platform admin.'));

        return self::SUCCESS;
    }
}
