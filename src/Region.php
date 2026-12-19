<?php

namespace Outafrica\CountryUtils;

/**
 * The regions, UN M49's most specific groups. The Countries methods that take a region take one of
 * these or its name.
 */
enum Region: string
{
    case AustraliaAndNewZealand = 'Australia and New Zealand';
    case Caribbean = 'Caribbean';
    case CentralAmerica = 'Central America';
    case CentralAsia = 'Central Asia';
    case EasternAfrica = 'Eastern Africa';
    case EasternAsia = 'Eastern Asia';
    case EasternEurope = 'Eastern Europe';
    case Melanesia = 'Melanesia';
    case Micronesia = 'Micronesia';
    case MiddleAfrica = 'Middle Africa';
    case NorthernAfrica = 'Northern Africa';
    case NorthernAmerica = 'Northern America';
    case NorthernEurope = 'Northern Europe';
    case Polynesia = 'Polynesia';
    case SouthAmerica = 'South America';
    case SouthEasternAsia = 'South-eastern Asia';
    case SouthernAfrica = 'Southern Africa';
    case SouthernAsia = 'Southern Asia';
    case SouthernEurope = 'Southern Europe';
    case WesternAfrica = 'Western Africa';
    case WesternAsia = 'Western Asia';
    case WesternEurope = 'Western Europe';

    /**
     * The continent the region is in.
     */
    public function continent(): Continent
    {
        return match ($this) {
            self::EasternAfrica, self::MiddleAfrica, self::NorthernAfrica, self::SouthernAfrica, self::WesternAfrica => Continent::Africa,
            self::Caribbean, self::CentralAmerica, self::NorthernAmerica, self::SouthAmerica => Continent::Americas,
            self::CentralAsia, self::EasternAsia, self::SouthEasternAsia, self::SouthernAsia, self::WesternAsia => Continent::Asia,
            self::EasternEurope, self::NorthernEurope, self::SouthernEurope, self::WesternEurope => Continent::Europe,
            self::AustraliaAndNewZealand, self::Melanesia, self::Micronesia, self::Polynesia => Continent::Oceania,
        };
    }
}
