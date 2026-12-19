<?php

namespace Outafrica\CountryUtils\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Outafrica\CountryUtils\Countries;

class SeedCommand extends Command
{
    protected $signature = 'country-utils:seed';

    protected $description = 'Fill the countries table from the list in the package';

    public function handle(Countries $countries): int
    {
        /** @var class-string<Model> $model */
        $model = config('country-utils.model');
        $now = now();
        $rows = array_map(fn ($country) => $country->toArray() + ['created_at' => $now, 'updated_at' => $now], array_values($countries->all()));

        $model::query()->upsert($rows, ['iso2'], ['iso3', 'name', 'phone_code', 'calling_code', 'currency_code', 'currency_name', 'currency_decimals', 'continent', 'region', 'flag', 'updated_at']);
        $this->components->info(count($rows).' countries are in the '.(new $model)->getTable().' table.');

        return self::SUCCESS;
    }
}
