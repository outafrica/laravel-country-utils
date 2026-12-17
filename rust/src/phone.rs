//! Phone numbers, with the Rust port of Google's libphonenumber.
//!
//! The Rust port has no carrier names, so unlike PHP and Go there is no `carrier`.

use std::collections::HashMap;
use std::sync::{LazyLock, Mutex};

use phonenumber::metadata::{DATABASE, Descriptor, Metadata};
use phonenumber::{Mode, PhoneNumber, country};
use regex::{Regex, RegexBuilder};

use crate::{Error, country_or_default, find};

/// The longest text read as a phone number, as in Google's libphonenumber.
const MAX_LENGTH: usize = 250;

/// How [`format`] writes a number.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Format {
    /// `+254712345678`
    E164,
    /// `+254 712 345678`
    International,
    /// `0712 345678`
    National,
    /// `tel:+254-712-345678`
    Rfc3966,
}

/// Whether the number is a valid number of the country. A number written with `+` must belong to
/// that country too. `None` means the `COUNTRY_UTILS_DEFAULT_COUNTRY` country.
pub fn is_valid(number: &str, country: Option<&str>) -> Result<bool, Error> {
    let region = region(country)?;
    Ok(parse(number, region).is_some_and(|parsed| valid_for(&parsed, region.as_ref())))
}

/// The number in the format, or `None` if it isn't a valid number. `country` says where a number
/// without `+` is from.
pub fn format(number: &str, country: Option<&str>, format: Format) -> Result<Option<String>, Error> {
    let region = region(country)?;
    let mode = match format {
        Format::E164 => Mode::E164,
        Format::International => Mode::International,
        Format::National => Mode::National,
        Format::Rfc3966 => Mode::Rfc3966,
    };
    Ok(parse(number, region)
        .filter(|parsed| region_of(parsed).is_some())
        .map(|parsed| parsed.format().mode(mode).to_string()))
}

/// The alpha-2 code of the country a number written with `+` belongs to.
pub fn country_of(number: &str) -> Option<String> {
    if number.len() > MAX_LENGTH {
        return None;
    }
    let parsed = phonenumber::parse(None, number).ok()?;
    region_of(&parsed).filter(|region| *region != "001").map(str::to_string)
}

/// Parses the number as written in the region. Like Google's libphonenumber, and unlike the Rust
/// port, a leading country code without "+" is only taken off when that makes the number valid,
/// so Rwanda's "250 123 456" stays a Rwandan number starting 250.
fn parse(number: &str, region: country::Id) -> Option<PhoneNumber> {
    if number.len() > MAX_LENGTH {
        return None;
    }
    let parsed = phonenumber::parse(Some(region), number).ok();
    if parsed.as_ref().is_some_and(|parsed| region_of(parsed).is_some()) || number.trim_start().starts_with('+') {
        return parsed;
    }
    let digits: String = number.chars().filter(char::is_ascii_digit).collect();
    let code = DATABASE.by_id(region.as_ref())?.country_code();
    phonenumber::parse(Some(region), format!("+{code}{digits}"))
        .ok()
        .filter(|whole| valid_for(whole, region.as_ref()))
        .or(parsed)
}

/// The region the number belongs to, worked out as Google's libphonenumber does: the first of the
/// regions sharing its calling code whose leading digits, or else whose patterns, it matches.
fn region_of(number: &PhoneNumber) -> Option<&'static str> {
    let national = number.national().to_string();
    let regions = DATABASE.region(&number.code().value())?;
    if let [only] = regions[..] {
        return known_type(DATABASE.by_id(only)?, &national).then_some(only);
    }
    regions.into_iter().find(|region| {
        let Some(meta) = DATABASE.by_id(*region) else { return false };
        match meta.leading_digits() {
            Some(leading) => leading.find(&national).is_some_and(|found| found.start() == 0),
            None => known_type(meta, &national),
        }
    })
}

/// Whether the number is a valid number of the region, as libphonenumber's isValidNumberForRegion.
fn valid_for(number: &PhoneNumber, region: &str) -> bool {
    DATABASE.by_id(region).is_some_and(|meta| {
        meta.country_code() == number.code().value() && known_type(meta, &number.national().to_string())
    })
}

/// Whether the national number fully matches the region's general pattern and one of its types.
fn known_type(meta: &Metadata, national: &str) -> bool {
    let descriptors = meta.descriptors();
    let types = [
        descriptors.fixed_line(),
        descriptors.mobile(),
        descriptors.toll_free(),
        descriptors.premium_rate(),
        descriptors.shared_cost(),
        descriptors.personal_number(),
        descriptors.voip(),
        descriptors.pager(),
        descriptors.uan(),
        descriptors.voicemail(),
    ];
    matches(descriptors.general(), national)
        && types.into_iter().flatten().any(|descriptor| matches(descriptor, national))
}

/// A whole-number match, as libphonenumber's patterns mean. The Rust port's `Descriptor::is_match`
/// only matches the start, and its patterns stop at the first alternative that matches, so each
/// is compiled again with anchors, once.
fn matches(descriptor: &Descriptor, national: &str) -> bool {
    static WHOLE: LazyLock<Mutex<HashMap<String, Regex>>> = LazyLock::new(Mutex::default);

    let lengths = descriptor.possible_length();
    if !lengths.is_empty() && !lengths.contains(&(national.len() as u16)) {
        return false;
    }
    let pattern = descriptor.national_number().as_str();
    let mut whole = WHOLE.lock().unwrap_or_else(|poisoned| poisoned.into_inner());
    if !whole.contains_key(pattern) {
        match RegexBuilder::new(&format!("^(?:{pattern})$")).ignore_whitespace(true).build() {
            Ok(regex) => whole.insert(pattern.to_string(), regex),
            Err(_) => return false,
        };
    }
    whole[pattern].is_match(national)
}

/// The libphonenumber region for an alpha-2 or alpha-3 code, or the default country.
fn region(country: Option<&str>) -> Result<country::Id, Error> {
    let code = country_or_default(country)?;
    let alpha2 = if code.len() == 3 { find(&code).map(|country| country.iso2.clone()) } else { Some(code.clone()) };
    alpha2
        .and_then(|alpha2| alpha2.parse::<country::Id>().ok())
        .filter(|id| DATABASE.by_id(id.as_ref()).is_some())
        .ok_or(Error::UnknownCountry(code))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn it_checks_a_number_against_its_country() {
        assert_eq!(is_valid("0712345678", Some("KE")), Ok(true));
        assert_eq!(is_valid("+254 712 345678", Some("KEN")), Ok(true));
        assert_eq!(is_valid("071234", Some("KE")), Ok(false));
        assert_eq!(is_valid("not a number", Some("KE")), Ok(false));
        assert_eq!(is_valid("+44 7400 123456", Some("KE")), Ok(false));
        assert_eq!(is_valid("+44 7400 123456", Some("GB")), Ok(true));
    }

    #[test]
    fn it_formats_a_valid_number_in_each_format() {
        let ke = Some("KE");
        assert_eq!(format("0712345678", ke, Format::International), Ok(Some("+254 712 345678".into())));
        assert_eq!(format("0712345678", ke, Format::E164), Ok(Some("+254712345678".into())));
        assert_eq!(format("0712345678", ke, Format::National), Ok(Some("0712 345678".into())));
        assert_eq!(format("0712345678", ke, Format::Rfc3966), Ok(Some("tel:+254-712-345678".into())));
        assert_eq!(format("+447400123456", ke, Format::International), Ok(Some("+44 7400 123456".into())));
        assert_eq!(format("071234", ke, Format::International), Ok(None));
    }

    #[test]
    fn it_tells_the_country_of_an_international_number() {
        assert_eq!(country_of("+254712345678").as_deref(), Some("KE"));
        assert_eq!(country_of("+44 7400 123456").as_deref(), Some("GB"));
        assert_eq!(country_of("0712345678"), None);
        assert_eq!(country_of("+254 1"), None);
    }

    #[test]
    fn numbers_the_rust_port_gets_wrong_are_right() {
        // An Italian landline keeps its leading 0.
        assert_eq!(is_valid("02 1234 5678", Some("IT")), Ok(true));
        assert_eq!(country_of("+39 06 6981 2345").as_deref(), Some("VA"));
        // The Isle of Man shares +44 and its mobile numbers with the UK.
        assert_eq!(country_of("+44 7924 123456").as_deref(), Some("GB"));
        assert_eq!(is_valid("07924 123456", Some("IM")), Ok(true));
        assert_eq!(is_valid("07924 123456", Some("GB")), Ok(true));
        assert_eq!(is_valid("01624 123456", Some("IM")), Ok(false));
        // A Rwandan number that starts with Rwanda's calling code.
        assert_eq!(format("250 123 456", Some("RW"), Format::E164), Ok(Some("+250250123456".into())));
    }

    #[test]
    fn very_long_text_is_not_read() {
        let long = format!("+254712345678{}", " ".repeat(300));
        assert_eq!(is_valid(&long, Some("KE")), Ok(false));
        assert_eq!(country_of(&long), None);
    }

    #[test]
    fn an_unknown_country_is_refused() {
        assert_eq!(is_valid("0712345678", Some("XYZ")), Err(Error::UnknownCountry("XYZ".into())));
        assert_eq!(is_valid("0712345678", Some("")), Err(Error::NoCountry));
    }
}
