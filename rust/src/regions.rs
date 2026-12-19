//! Continents and regions, UN M49's groups, as enums.

use std::fmt;
use std::str::FromStr;

use crate::{Country, Error, in_continent, in_region};

/// A continent, one of UN M49's regions. The functions that take a continent take one of these or
/// its name.
#[derive(Clone, Copy, Debug, PartialEq, Eq, Hash, PartialOrd, Ord)]
pub enum Continent {
    #[allow(missing_docs)]
    Africa,
    #[allow(missing_docs)]
    Americas,
    #[allow(missing_docs)]
    Asia,
    #[allow(missing_docs)]
    Europe,
    #[allow(missing_docs)]
    Oceania,
}

impl Continent {
    /// Every continent, alphabetically.
    pub const ALL: [Continent; 5] =
        [Continent::Africa, Continent::Americas, Continent::Asia, Continent::Europe, Continent::Oceania];

    /// The continent's name, such as `Africa`.
    pub const fn as_str(self) -> &'static str {
        match self {
            Continent::Africa => "Africa",
            Continent::Americas => "Americas",
            Continent::Asia => "Asia",
            Continent::Europe => "Europe",
            Continent::Oceania => "Oceania",
        }
    }

    /// The continent's regions, alphabetically.
    pub fn regions(self) -> Vec<Region> {
        Region::ALL.into_iter().filter(|region| region.continent() == self).collect()
    }

    /// The continent's countries, in the order of the list.
    pub fn countries(self) -> Vec<&'static Country> {
        in_continent(self).unwrap_or_default()
    }
}

/// A region, UN M49's most specific group. The functions that take a region take one of these or
/// its name.
#[derive(Clone, Copy, Debug, PartialEq, Eq, Hash, PartialOrd, Ord)]
pub enum Region {
    #[allow(missing_docs)]
    AustraliaAndNewZealand,
    #[allow(missing_docs)]
    Caribbean,
    #[allow(missing_docs)]
    CentralAmerica,
    #[allow(missing_docs)]
    CentralAsia,
    #[allow(missing_docs)]
    EasternAfrica,
    #[allow(missing_docs)]
    EasternAsia,
    #[allow(missing_docs)]
    EasternEurope,
    #[allow(missing_docs)]
    Melanesia,
    #[allow(missing_docs)]
    Micronesia,
    #[allow(missing_docs)]
    MiddleAfrica,
    #[allow(missing_docs)]
    NorthernAfrica,
    #[allow(missing_docs)]
    NorthernAmerica,
    #[allow(missing_docs)]
    NorthernEurope,
    #[allow(missing_docs)]
    Polynesia,
    #[allow(missing_docs)]
    SouthAmerica,
    #[allow(missing_docs)]
    SouthEasternAsia,
    #[allow(missing_docs)]
    SouthernAfrica,
    #[allow(missing_docs)]
    SouthernAsia,
    #[allow(missing_docs)]
    SouthernEurope,
    #[allow(missing_docs)]
    WesternAfrica,
    #[allow(missing_docs)]
    WesternAsia,
    #[allow(missing_docs)]
    WesternEurope,
}

impl Region {
    /// Every region, alphabetically.
    pub const ALL: [Region; 22] = [
        Region::AustraliaAndNewZealand,
        Region::Caribbean,
        Region::CentralAmerica,
        Region::CentralAsia,
        Region::EasternAfrica,
        Region::EasternAsia,
        Region::EasternEurope,
        Region::Melanesia,
        Region::Micronesia,
        Region::MiddleAfrica,
        Region::NorthernAfrica,
        Region::NorthernAmerica,
        Region::NorthernEurope,
        Region::Polynesia,
        Region::SouthAmerica,
        Region::SouthEasternAsia,
        Region::SouthernAfrica,
        Region::SouthernAsia,
        Region::SouthernEurope,
        Region::WesternAfrica,
        Region::WesternAsia,
        Region::WesternEurope,
    ];

    /// The region's name, such as `Eastern Africa`.
    pub const fn as_str(self) -> &'static str {
        match self {
            Region::AustraliaAndNewZealand => "Australia and New Zealand",
            Region::Caribbean => "Caribbean",
            Region::CentralAmerica => "Central America",
            Region::CentralAsia => "Central Asia",
            Region::EasternAfrica => "Eastern Africa",
            Region::EasternAsia => "Eastern Asia",
            Region::EasternEurope => "Eastern Europe",
            Region::Melanesia => "Melanesia",
            Region::Micronesia => "Micronesia",
            Region::MiddleAfrica => "Middle Africa",
            Region::NorthernAfrica => "Northern Africa",
            Region::NorthernAmerica => "Northern America",
            Region::NorthernEurope => "Northern Europe",
            Region::Polynesia => "Polynesia",
            Region::SouthAmerica => "South America",
            Region::SouthEasternAsia => "South-eastern Asia",
            Region::SouthernAfrica => "Southern Africa",
            Region::SouthernAsia => "Southern Asia",
            Region::SouthernEurope => "Southern Europe",
            Region::WesternAfrica => "Western Africa",
            Region::WesternAsia => "Western Asia",
            Region::WesternEurope => "Western Europe",
        }
    }

    /// The continent the region is in.
    pub const fn continent(self) -> Continent {
        match self {
            Region::EasternAfrica
            | Region::MiddleAfrica
            | Region::NorthernAfrica
            | Region::SouthernAfrica
            | Region::WesternAfrica => Continent::Africa,
            Region::Caribbean | Region::CentralAmerica | Region::NorthernAmerica | Region::SouthAmerica => {
                Continent::Americas
            }
            Region::CentralAsia
            | Region::EasternAsia
            | Region::SouthEasternAsia
            | Region::SouthernAsia
            | Region::WesternAsia => Continent::Asia,
            Region::EasternEurope | Region::NorthernEurope | Region::SouthernEurope | Region::WesternEurope => {
                Continent::Europe
            }
            Region::AustraliaAndNewZealand | Region::Melanesia | Region::Micronesia | Region::Polynesia => {
                Continent::Oceania
            }
        }
    }

    /// The region's countries, in the order of the list.
    pub fn countries(self) -> Vec<&'static Country> {
        in_region(self).unwrap_or_default()
    }
}

impl AsRef<str> for Continent {
    fn as_ref(&self) -> &str {
        self.as_str()
    }
}

impl AsRef<str> for Region {
    fn as_ref(&self) -> &str {
        self.as_str()
    }
}

impl fmt::Display for Continent {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.write_str(self.as_str())
    }
}

impl fmt::Display for Region {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.write_str(self.as_str())
    }
}

impl FromStr for Continent {
    type Err = Error;

    /// Reads a continent's name in any case, such as `africa`.
    fn from_str(name: &str) -> Result<Self, Error> {
        let wanted = name.trim();
        Continent::ALL
            .into_iter()
            .find(|continent| continent.as_str().eq_ignore_ascii_case(wanted))
            .ok_or_else(|| Error::UnknownContinent(name.to_string()))
    }
}

impl FromStr for Region {
    type Err = Error;

    /// Reads a region's name in any case, such as `eastern africa`.
    fn from_str(name: &str) -> Result<Self, Error> {
        let wanted = name.trim();
        Region::ALL
            .into_iter()
            .find(|region| region.as_str().eq_ignore_ascii_case(wanted))
            .ok_or_else(|| Error::UnknownRegion(name.to_string()))
    }
}
