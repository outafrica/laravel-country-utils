//! Countries, phone numbers and money amounts for Laravel Rust.
//!
//! The list of countries is the same file Laravel PHP and Go use, and phone numbers and amounts
//! come out the same in all three languages. See the [README](https://github.com/outafrica/laravel-country-utils).
//!
//! ```
//! let kenya = laravel_country_utils::find("KE").unwrap();
//! assert_eq!(kenya.currency_code, "KES");
//! ```

use std::sync::LazyLock;

use serde::{Deserialize, Serialize};

pub mod money;
pub mod phone;
mod regions;

pub use regions::{Continent, Region};

/// One country of the shared list.
#[derive(Debug, Clone, PartialEq, Eq, Serialize, Deserialize)]
pub struct Country {
    /// ISO 3166-1 alpha-2, such as `KE`.
    pub iso2: String,
    /// ISO 3166-1 alpha-3, such as `KEN`.
    pub iso3: String,
    pub name: String,
    /// The dialling code, with the area code where the country shares a calling code, such as `+1-268`.
    pub phone_code: String,
    /// The international calling code alone, such as `+1`.
    pub calling_code: String,
    /// ISO 4217, such as `KES`.
    pub currency_code: String,
    pub currency_name: String,
    /// The currency's ISO 4217 minor units: 2 for `KES`, 0 for `JPY`, 3 for `KWD`.
    pub currency_decimals: u32,
    /// The UN M49 region: `Africa`, `Americas`, `Asia`, `Europe` or `Oceania`.
    pub continent: String,
    /// The most specific UN M49 group, such as `Eastern Africa` or `South America`.
    pub region: String,
    /// The flag's file name in the package's `public/flags`, such as `ke.svg`.
    pub flag: String,
}

/// The variable that names the country used when none is given, as in Laravel PHP's
/// `country-utils.default_country`.
pub const DEFAULT_COUNTRY: &str = "COUNTRY_UTILS_DEFAULT_COUNTRY";

static COUNTRIES: LazyLock<Vec<Country>> =
    LazyLock::new(|| serde_json::from_str(include_str!("../countries.json")).expect("countries.json is valid"));

/// Every country, in the order of the list.
pub fn all() -> &'static [Country] {
    &COUNTRIES
}

/// The country with this ISO 3166 alpha-2 or alpha-3 code, in any case.
pub fn find(code: &str) -> Option<&'static Country> {
    let code = code.trim().to_ascii_uppercase();
    match code.len() {
        2 => all().iter().find(|country| country.iso2 == code),
        3 => all().iter().find(|country| country.iso3 == code),
        _ => None,
    }
}

/// The continents, UN M49's regions, in alphabetical order: Africa, Americas, Asia, Europe and
/// Oceania.
pub fn continents() -> Vec<&'static str> {
    names(all().iter(), |country| &country.continent)
}

/// The regions, alphabetically: all of them, or a continent's, such as `Eastern Africa` for Africa.
/// For a [`Continent`], [`Continent::regions`] gives them as [`Region`]s.
pub fn regions(continent: Option<&str>) -> Result<Vec<&'static str>, Error> {
    Ok(match continent {
        None => names(all().iter(), |country| &country.region),
        Some(continent) => names(in_continent(continent)?.into_iter(), |country| &country.region),
    })
}

/// The countries of a continent, such as [`Continent::Africa`] or `africa` in any case, in the order
/// of the list.
pub fn in_continent(continent: impl AsRef<str>) -> Result<Vec<&'static Country>, Error> {
    let continent = continent.as_ref();
    within(continent, |country| &country.continent).ok_or_else(|| Error::UnknownContinent(continent.to_string()))
}

/// The countries of a region, such as [`Region::EasternAfrica`] or `eastern africa` in any case, in
/// the order of the list.
pub fn in_region(region: impl AsRef<str>) -> Result<Vec<&'static Country>, Error> {
    let region = region.as_ref();
    within(region, |country| &country.region).ok_or_else(|| Error::UnknownRegion(region.to_string()))
}

fn names(countries: impl Iterator<Item = &'static Country>, name: fn(&Country) -> &String) -> Vec<&'static str> {
    let mut names: Vec<&'static str> = countries.map(|country| name(country).as_str()).collect();
    names.sort_unstable();
    names.dedup();
    names
}

fn within(wanted: &str, name: fn(&Country) -> &String) -> Option<Vec<&'static Country>> {
    let key = wanted.trim().to_lowercase();
    let found: Vec<_> = all().iter().filter(|country| name(country).to_lowercase() == key).collect();
    (!found.is_empty()).then_some(found)
}

/// Why a country, phone number or amount could not be found or handled.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Error {
    /// No country was given, and `COUNTRY_UTILS_DEFAULT_COUNTRY` isn't set.
    NoCountry,
    /// The code is not a country's.
    UnknownCountry(String),
    /// No country is in a continent of this name.
    UnknownContinent(String),
    /// No country is in a region of this name.
    UnknownRegion(String),
    /// The text is not an ISO 4217 currency code.
    UnknownCurrency(String),
    /// The text is not a number, or is too large.
    NotANumber(String),
    /// More than 20 decimals were asked for.
    TooManyDecimals(u32),
}

impl std::fmt::Display for Error {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        match self {
            Error::NoCountry => write!(f, "give a country, or set {DEFAULT_COUNTRY}"),
            Error::UnknownCountry(code) => write!(f, "there is no country with the code `{code}`"),
            Error::UnknownContinent(name) => write!(f, "there is no continent called `{name}`"),
            Error::UnknownRegion(name) => write!(f, "there is no region called `{name}`"),
            Error::UnknownCurrency(code) => write!(f, "`{code}` is not an ISO 4217 currency code"),
            Error::NotANumber(text) => write!(f, "`{text}` is not a number"),
            Error::TooManyDecimals(decimals) => write!(f, "{decimals} decimals is more than 20"),
        }
    }
}

impl std::error::Error for Error {}

/// The given code, or the default country's, upper-cased.
fn country_or_default(country: Option<&str>) -> Result<String, Error> {
    let code = match country {
        Some(code) => code.trim().to_string(),
        None => std::env::var(DEFAULT_COUNTRY).unwrap_or_default().trim().to_string(),
    };
    if code.is_empty() {
        return Err(Error::NoCountry);
    }
    Ok(code.to_ascii_uppercase())
}

#[cfg(test)]
mod tests {
    #[test]
    fn the_enums_name_every_continent_and_region_in_the_list() {
        let continents: Vec<_> = Continent::ALL.iter().map(|c| c.as_str()).collect();
        let regions: Vec<_> = Region::ALL.iter().map(|r| r.as_str()).collect();
        assert_eq!(continents, super::continents());
        assert_eq!(regions, super::regions(None).unwrap());
        for country in all() {
            let region: Region = country.region.parse().unwrap();
            assert_eq!(region.continent().as_str(), country.continent, "{}", country.iso2);
        }
        for continent in Continent::ALL {
            let names: Vec<_> = continent.regions().iter().map(|r| r.as_str()).collect();
            assert_eq!(names, super::regions(Some(continent.as_str())).unwrap());
        }
    }

    #[test]
    fn an_enum_finds_the_same_countries_as_its_name() {
        for continent in Continent::ALL {
            assert_eq!(in_continent(continent).unwrap(), in_continent(continent.as_str()).unwrap());
            assert_eq!(continent.countries(), in_continent(continent.as_str()).unwrap());
        }
        for region in Region::ALL {
            assert_eq!(in_region(region).unwrap(), in_region(region.as_str()).unwrap());
        }
        assert_eq!(Region::EasternAfrica.continent(), Continent::Africa);
        assert_eq!("eastern africa".parse::<Region>(), Ok(Region::EasternAfrica));
        assert!("Atlantis".parse::<Continent>().is_err());
    }

    use super::*;

    #[test]
    fn the_embedded_list_is_the_shared_one() {
        let shared = std::fs::read_to_string(concat!(env!("CARGO_MANIFEST_DIR"), "/../data/countries.json"));
        // Only the repository has data/countries.json; a published crate doesn't.
        if let Ok(shared) = shared {
            assert_eq!(include_str!("../countries.json"), shared, "copy data/countries.json to rust/countries.json");
        }
    }

    #[test]
    fn every_country_has_two_unique_codes_and_a_currency() {
        assert_eq!(all().len(), 245);
        let mut iso3: Vec<_> = all().iter().map(|country| country.iso3.as_str()).collect();
        iso3.sort();
        iso3.dedup();
        assert_eq!(iso3.len(), 245);
        for country in all() {
            assert_eq!(country.iso2.len(), 2);
            assert_eq!(country.currency_code.len(), 3);
            assert!([0, 2, 3].contains(&country.currency_decimals));
            assert!(country.phone_code.starts_with(&country.calling_code));
            assert!(country.flag.starts_with(&country.iso2.to_ascii_lowercase()));
        }
    }

    #[test]
    fn it_finds_a_country_by_either_code_in_any_case() {
        let kenya = find("KE").unwrap();
        assert_eq!(kenya.iso3, "KEN");
        assert_eq!(kenya.calling_code, "+254");
        assert_eq!(find(" ken "), Some(kenya));
        assert_eq!(find("deu").unwrap().name, "Germany");
        for code in ["", "K", "XX", "XXX", "KENY", "../KE"] {
            assert_eq!(find(code), None, "{code}");
        }
    }

    #[test]
    fn the_territories_that_phone_numbers_come_from_are_countries_too() {
        for code in ["AC", "AX", "GG", "JE", "RE", "TA", "XK", "YT"] {
            assert!(find(code).is_some(), "{code}");
        }
        assert_eq!(find("XK").unwrap().iso3, "XKX");
        assert_eq!(find("HR").unwrap().currency_code, "EUR");
    }
}
