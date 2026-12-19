<?php

namespace Outafrica\CountryUtils;

/**
 * The continents, UN M49's regions. The Countries methods that take a continent take one of these
 * or its name.
 */
enum Continent: string
{
    case Africa = 'Africa';
    case Americas = 'Americas';
    case Asia = 'Asia';
    case Europe = 'Europe';
    case Oceania = 'Oceania';

    /**
     * The continent's regions, alphabetically.
     *
     * @return list<Region>
     */
    public function regions(): array
    {
        return array_values(array_filter(Region::cases(), fn (Region $region) => $region->continent() === $this));
    }
}
