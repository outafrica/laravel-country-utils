<?php

namespace Outafrica\CountryUtils;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Outafrica\CountryUtils\Console\PublishCommand;
use Outafrica\CountryUtils\Console\SeedCommand;

class CountryUtilsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/country-utils.php', 'country-utils');

        $this->app->singleton(Countries::class);
        $this->app->singleton(Phone::class, fn (Application $app) => new Phone(
            $app->make(Countries::class),
            self::text(config('country-utils.default_country')),
            (string) config('country-utils.phone.format', 'INTERNATIONAL'),
            (string) config('country-utils.phone.carrier_locale', 'en'),
        ));
        $this->app->singleton(Money::class, fn (Application $app) => new Money(
            $app->make(Countries::class),
            self::text(config('country-utils.default_country')),
            is_numeric($decimals = config('country-utils.money.decimals')) ? (int) $decimals : null,
            (string) config('country-utils.money.code_position', 'before'),
        ));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/country-utils.php' => config_path('country-utils.php')], 'country-utils-config');
        $this->publishes([__DIR__.'/../public/flags' => public_path((string) config('country-utils.flags_path', 'vendor/country-utils/flags'))], 'country-utils-flags');
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'country-utils-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([PublishCommand::class, SeedCommand::class]);
        }
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
