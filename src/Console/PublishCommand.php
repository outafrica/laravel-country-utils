<?php

namespace Outafrica\CountryUtils\Console;

use Illuminate\Console\Command;

class PublishCommand extends Command
{
    protected $signature = 'country-utils:publish {--force : Overwrite a config file you have already published}';

    protected $description = 'Publish the Country Utils config, migration and flags';

    public function handle(): int
    {
        // The config is the user's to change, so it is only replaced when asked.
        $this->call('vendor:publish', ['--tag' => 'country-utils-config', '--force' => (bool) $this->option('force')]);
        $this->call('vendor:publish', ['--tag' => 'country-utils-migrations']);
        // Flags come from the package, so new versions replace them.
        $this->call('vendor:publish', ['--tag' => 'country-utils-flags', '--force' => true]);

        return self::SUCCESS;
    }
}
