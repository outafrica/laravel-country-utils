<?php

namespace Outafrica\CountryUtils\Tests;

use Illuminate\Support\Facades\File;
use Outafrica\CountryUtils\Models\Country;
use PHPUnit\Framework\Attributes\Test;

class CommandsTest extends TestCase
{
    #[Test]
    public function seeding_fills_the_table_and_can_run_again(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->artisan('country-utils:seed')->assertSuccessful()->expectsOutputToContain('245 countries');
        Country::query()->where('iso2', 'KE')->update(['name' => 'Changed']);
        $this->artisan('country-utils:seed')->assertSuccessful();

        $this->assertSame(245, Country::query()->count());
        $kenya = Country::query()->where('iso2', 'KE')->firstOrFail();
        $this->assertSame('Kenya', $kenya->name);
        $this->assertSame('KES', $kenya->currency_code);
        $this->assertSame(2, (int) $kenya->currency_decimals);
        $this->assertSame(0, (int) Country::query()->where('iso2', 'JP')->value('currency_decimals'));
        $this->assertSame(['Africa', 'Eastern Africa'], [$kenya->continent, $kenya->region]);
        $this->assertSame(61, Country::query()->where('continent', 'Africa')->count());
        $this->assertStringEndsWith('/vendor/country-utils/flags/ke.svg', $kenya->flagUrl());
    }

    #[Test]
    public function the_table_name_comes_from_the_config(): void
    {
        config(['country-utils.table' => 'nations']);
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->artisan('country-utils:seed')->assertSuccessful();

        $this->assertSame(245, \DB::table('nations')->count());
    }

    #[Test]
    public function publishing_keeps_a_config_the_user_changed(): void
    {
        $config = config_path('country-utils.php');
        $flags = public_path('vendor/country-utils/flags');
        File::delete($config);
        File::deleteDirectory($flags);

        try {
            $this->artisan('country-utils:publish')->assertSuccessful();
            $this->assertFileExists($config);
            $this->assertFileExists($flags.'/ke.svg');

            File::put($config, '<?php return ["default_country" => "KE"];');
            $this->artisan('country-utils:publish')->assertSuccessful();
            $this->assertStringContainsString('"KE"', File::get($config));

            $this->artisan('country-utils:publish', ['--force' => true])->assertSuccessful();
            $this->assertStringContainsString('COUNTRY_UTILS_DEFAULT_COUNTRY', File::get($config));
        } finally {
            File::delete($config);
            File::deleteDirectory($flags);
            File::delete(glob(database_path('migrations/*_countries_table.php')) ?: []);
        }
    }
}
