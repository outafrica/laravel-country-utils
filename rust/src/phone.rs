//! Phone numbers, with the Rust port of Google's libphonenumber.
//!
//! The port reads the same release of Google's data as PHP, `phone/PhoneNumberMetadata.xml`,
//! written from PHP's copy, rather than the older copy built into it. Carrier names come from
//! `phone/carriers.txt` and are looked up as PHP looks them up.

use std::borrow::Cow;
use std::collections::HashMap;
use std::sync::{Arc, LazyLock, Mutex};

use phonenumber::country::Source;
use phonenumber::metadata::{Database, Descriptor, Metadata};
use phonenumber::{Mode, PhoneNumber, country};
use regex::{Regex, RegexBuilder};

use crate::{Error, country_or_default, find};

/// The longest text read as a phone number, as in Google's libphonenumber.
const MAX_LENGTH: usize = 250;

/// Google's phone data, the release PHP uses.
static DATABASE: LazyLock<Database> = LazyLock::new(|| {
    Database::parse(include_str!("../phone/PhoneNumberMetadata.xml")).expect("phone/PhoneNumberMetadata.xml is valid")
});

/// The same data without the prefixes dialled inside a country, such as Kenya's 0, so that the port
/// leaves them on: it takes them off too often, so [`parse`] does it.
static WITH_PREFIXES: LazyLock<Database> = LazyLock::new(|| {
    let xml = include_str!("../phone/PhoneNumberMetadata.xml");
    let unused = r#"(?s) nationalPrefix(?:ForParsing|TransformRule)?="[^"]*"|<availableFormats>.*?</availableFormats>"#;
    let xml = Regex::new(unused).expect("the pattern is valid").replace_all(xml, "");
    Database::parse(xml).expect("phone/PhoneNumberMetadata.xml is valid")
});

/// Carrier names by language, then by the calling code and the start of the national number.
static CARRIERS: LazyLock<HashMap<&'static str, HashMap<&'static str, &'static str>>> = LazyLock::new(|| {
    let mut carriers: HashMap<_, HashMap<_, _>> = HashMap::new();
    for line in include_str!("../phone/carriers.txt").lines() {
        let mut fields = line.splitn(3, '|');
        if let (Some(lang), Some(prefix), Some(name)) = (fields.next(), fields.next(), fields.next()) {
            carriers.entry(lang).or_default().insert(prefix, name);
        }
    }
    carriers
});

/// What kind of number it is, as libphonenumber's `PhoneNumberType`, for the kinds used here.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum Kind {
    FixedLine,
    Mobile,
    FixedLineOrMobile,
    Pager,
    Other,
    Unknown,
}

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
    Ok(parse(number, Some(region)).is_some_and(|parsed| valid_for(&parsed, region.as_ref())))
}

/// Whether the number is a valid mobile number of the country. Where a country's mobile and
/// landline numbers look alike, as in the United States, a number of either kind counts.
pub fn is_mobile(number: &str, country: Option<&str>) -> Result<bool, Error> {
    let region = region(country)?;
    Ok(parse(number, Some(region)).is_some_and(|parsed| {
        valid_for(&parsed, region.as_ref())
            && DATABASE.by_id(region.as_ref()).is_some_and(|meta| {
                matches!(kind(meta, &parsed.national().to_string()), Kind::Mobile | Kind::FixedLineOrMobile)
            })
    }))
}

/// Whether the number has the length of the country's mobile numbers, valid or not. Telcos get
/// new ranges before Google's data has them, so a number that isn't valid but has this length may
/// be a new mobile number: warn the user, don't stop them.
pub fn has_mobile_length(number: &str, country: Option<&str>) -> Result<bool, Error> {
    let region = region(country)?;
    let Some(meta) = DATABASE.by_id(region.as_ref()) else { return Ok(false) };
    Ok(parse(number, Some(region)).is_some_and(|parsed| {
        // A number too short or long to be valid keeps a trunk prefix such as Tanzania's 0, as the
        // parser can't take it off. That prefix is not part of the number's length.
        let significant = parsed.national().to_string();
        let length = match meta.national_prefix() {
            Some(prefix) if prefix.starts_with('0') && significant.starts_with(prefix) => {
                significant.len() - prefix.len()
            }
            _ => significant.len(),
        };
        parsed.code().value() == meta.country_code()
            && meta.descriptors().mobile().is_some_and(|mobile| mobile.possible_length().contains(&(length as u16)))
    }))
}

/// The name of the mobile carrier the number was first given to, or `None` if unknown, in the
/// language of the locale, such as "en" (the default). People keep their number when they change
/// carrier, so this is a hint, not a fact.
pub fn carrier(number: &str, country: Option<&str>, locale: Option<&str>) -> Result<Option<String>, Error> {
    let region = region(country)?;
    let Some(parsed) = parse(number, Some(region)) else { return Ok(None) };
    let national = parsed.national().to_string();
    let Some(meta) = region_of(&parsed) else { return Ok(None) };
    if !matches!(kind(meta, &national), Kind::Mobile | Kind::FixedLineOrMobile | Kind::Pager) {
        return Ok(None);
    }
    let key = format!("{}{national}", parsed.code().value());
    let (lang, place) = language(locale.unwrap_or("en"));
    // Chinese has its own file for Taiwan, Hong Kong and Macao.
    let lang =
        if lang == "zh" && matches!(place.as_deref(), Some("TW" | "HK" | "MO")) { "zh_Hant".to_string() } else { lang };
    let mut name = lookup(&lang, &key);
    // As in PHP, a name missing in the language is looked up in English, except for Chinese,
    // Japanese and Korean.
    if name.is_none() && !matches!(lang.as_str(), "zh" | "ja" | "ko") {
        name = lookup("en", &key);
    }
    Ok(name.map(str::to_string))
}

/// The name for the longest start of the key that has one, or `None`.
fn lookup(lang: &str, key: &str) -> Option<&'static str> {
    let names = CARRIERS.get(lang)?;
    (1..=key.len()).rev().find_map(|end| names.get(&key[..end]).copied()).filter(|name| !name.is_empty())
}

/// The language and the region of a locale such as "en", "pt_BR" or "zh-Hant-TW", as PHP's
/// `Locale` reads them.
fn language(locale: &str) -> (String, Option<String>) {
    let mut parts = locale.split(['_', '-']);
    let lang = parts.next().unwrap_or_default().to_ascii_lowercase();
    let place = parts.find(|part| {
        (part.len() == 2 && part.chars().all(|c| c.is_ascii_alphabetic()))
            || (part.len() == 3 && part.chars().all(|c| c.is_ascii_digit()))
    });
    (lang, place.map(str::to_ascii_uppercase))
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
    Ok(parse(number, Some(region))
        .filter(|parsed| region_of(parsed).is_some())
        .map(|parsed| parsed.format_with(&DATABASE).mode(mode).to_string()))
}

/// The alpha-2 code of the country a number written with `+` belongs to.
pub fn country_of(number: &str) -> Option<String> {
    if number.len() > MAX_LENGTH {
        return None;
    }
    region_of(&parse(number, None)?).map(Metadata::id).filter(|region| *region != "001").map(str::to_string)
}

/// Parses the number as written in the region, as Google's libphonenumber does. The Rust port reads
/// the text, but takes a leading calling code without "+", and the prefix dialled inside a country,
/// off too readily, so those are decided here. Without a region only a number with `+` can be read.
fn parse(number: &str, region: Option<country::Id>) -> Option<PhoneNumber> {
    if number.len() > MAX_LENGTH {
        return None;
    }
    let read = |text: &str| phonenumber::parse_with(&WITH_PREFIXES, region, text);
    let home = region.and_then(|region| DATABASE.by_id(region.as_ref()));

    let parsed = read(&with_code_apart(number));
    let unread = parsed.is_err();
    let abroad = matches!(&parsed, Ok(parsed) if matches!(parsed.code().source(), Source::Plus | Source::Idd));
    // The number with nothing taken off but a calling code after "+" or an international prefix.
    let whole = if abroad {
        parsed.ok()?
    } else if number.trim_start().starts_with('+') {
        return None;
    } else {
        read(&format!("+{} {}", home?.country_code(), number.trim_start())).ok()?
    };
    let code = whole.code().value();
    let mut national = whole.national().to_string();
    // An international prefix, such as 00, with no country's number after it.
    if unread && home.is_some_and(|home| calls_abroad(home, &national)) {
        return None;
    }

    // Google's rules for a prefix are those of the calling code's main country, except for a number
    // with no calling code, which follows its own country's.
    let main = || DATABASE.by_code(&code)?.into_iter().next();
    let meta = match home {
        Some(home) if !abroad => match without_calling_code(home, &national) {
            Some(rest) => {
                national = rest;
                main()?
            }
            None => home,
        },
        _ => main()?,
    };
    // A prefix stays on when what is left is too short: it may be a short number that starts so.
    let rest = without_national_prefix(meta, &national);
    if matches!(length(meta, &rest), Length::Possible | Length::TooLong) {
        national = rest;
    }

    let extension = whole.extension().map(|extension| format!(" ext. {}", extension.as_ref())).unwrap_or_default();
    read(&format!("+{code} {national}{extension}")).ok()
}

/// The number with a space after its calling code, if it is written with "+". The port takes all the
/// digits up to the first space or hyphen for the code, so "+254712-345678" would have none it knows.
fn with_code_apart(number: &str) -> Cow<'_, str> {
    let number = number.trim_start();
    let code = number.strip_prefix('+').and_then(|rest| {
        let known = |code: &&str| code.parse().is_ok_and(|code: u16| DATABASE.by_code(&code).is_some());
        (1..=3).filter_map(|length| rest.get(..length)).find(known)
    });
    match code {
        Some(code) => format!("+{code} {}", &number[1 + code.len()..]).into(),
        None => number.into(),
    }
}

/// Whether the digits start with the region's international prefix. As in libphonenumber, a 0 can't
/// follow it, as no calling code starts with one.
fn calls_abroad(meta: &Metadata, digits: &str) -> bool {
    let prefix = meta.international_prefix().and_then(|prefix| regex(&format!("^(?:{})", prefix.as_str())));
    prefix.and_then(|prefix| prefix.find(digits)).is_some_and(|found| !digits[found.end()..].starts_with('0'))
}

/// The digits without the region's calling code, if they were written with it but without "+". By
/// Google's rule they were if only what is left fits the region's numbers, so Rwanda's
/// "250 123 456" stays a Rwandan number starting 250, or if all the digits are too many for one.
fn without_calling_code(meta: &Metadata, digits: &str) -> Option<String> {
    let rest = without_national_prefix(meta, digits.strip_prefix(&meta.country_code().to_string())?);
    let general = meta.descriptors().general();
    let written_with_it =
        (!matches(general, digits) && matches(general, &rest)) || length(meta, digits) == Length::TooLong;
    written_with_it.then_some(rest)
}

/// The digits without the prefix dialled inside the region, such as Kenya's 0, taken off once. It
/// stays if the number fits the region's numbers with it but not without it. In some regions the
/// prefix can hold a carrier's code, or stand for an area code.
fn without_national_prefix(meta: &Metadata, digits: &str) -> String {
    let pattern = meta.national_prefix_for_parsing().map(|regex| regex.as_str()).or(meta.national_prefix());
    let Some(found) =
        pattern.and_then(|pattern| regex(&format!("^(?:{pattern})"))).and_then(|regex| regex.captures(digits))
    else {
        return digits.to_string();
    };
    let mut rest = digits[found[0].len()..].to_string();
    if let Some(rule) = meta.national_prefix_transform_rule().filter(|_| found.iter().last().flatten().is_some()) {
        let mut start = String::new();
        found.expand(rule, &mut start);
        rest.insert_str(0, &start);
    }
    let general = meta.descriptors().general();
    if matches(general, digits) && !matches(general, &rest) { digits.to_string() } else { rest }
}

/// How a national number's length compares with the region's, as libphonenumber's `ValidationResult`.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum Length {
    Possible,
    /// Only dialled within an area, without the area code.
    Local,
    TooShort,
    TooLong,
    /// Between the shortest and the longest, but not a length the region has.
    Other,
}

fn length(meta: &Metadata, national: &str) -> Length {
    let types = types(meta);
    let possible = || types.iter().flat_map(|descriptor| descriptor.possible_length());
    let length = national.len() as u16;
    let (Some(&shortest), Some(&longest)) = (possible().min(), possible().max()) else { return Length::Other };
    if possible().any(|&possible| possible == length) {
        Length::Possible
    } else if types.iter().any(|descriptor| descriptor.possible_local_length().contains(&length)) {
        Length::Local
    } else if length < shortest {
        Length::TooShort
    } else if length > longest {
        Length::TooLong
    } else {
        Length::Other
    }
}

/// The region a valid number belongs to, worked out as Google's libphonenumber does: the first of
/// the regions sharing its calling code whose leading digits, or else whose patterns, it matches.
fn region_of(number: &PhoneNumber) -> Option<&'static Metadata> {
    let national = number.national().to_string();
    // By calling code, as services with no country, such as +800, share the region 001.
    let regions = DATABASE.by_code(&number.code().value())?;
    let region = match regions[..] {
        [only] => Some(only),
        _ => regions.into_iter().find(|meta| match meta.leading_digits() {
            Some(leading) => leading.find(&national).is_some_and(|found| found.start() == 0),
            None => known_type(meta, &national),
        }),
    };
    region.filter(|meta| known_type(meta, &national))
}

/// Whether the number is a valid number of the region, as libphonenumber's isValidNumberForRegion.
fn valid_for(number: &PhoneNumber, region: &str) -> bool {
    DATABASE.by_id(region).is_some_and(|meta| {
        meta.country_code() == number.code().value() && known_type(meta, &number.national().to_string())
    })
}

/// What kind of number the national number is in the region, worked out as libphonenumber's
/// `getNumberType` does.
fn kind(meta: &Metadata, national: &str) -> Kind {
    let descriptors = meta.descriptors();
    if !matches(descriptors.general(), national) {
        return Kind::Unknown;
    }
    let is = |descriptor: Option<&Descriptor>| descriptor.is_some_and(|descriptor| matches(descriptor, national));
    if [
        descriptors.premium_rate(),
        descriptors.toll_free(),
        descriptors.shared_cost(),
        descriptors.voip(),
        descriptors.personal_number(),
    ]
    .into_iter()
    .any(is)
    {
        return Kind::Other;
    }
    if is(descriptors.pager()) {
        return Kind::Pager;
    }
    if is(descriptors.uan()) || is(descriptors.voicemail()) {
        return Kind::Other;
    }
    let same = descriptors
        .fixed_line()
        .zip(descriptors.mobile())
        .is_some_and(|(fixed, mobile)| fixed.national_number().as_str() == mobile.national_number().as_str());
    if is(descriptors.fixed_line()) {
        return if same || is(descriptors.mobile()) { Kind::FixedLineOrMobile } else { Kind::FixedLine };
    }
    // libphonenumber doesn't check the mobile pattern again when it is the fixed-line one.
    if !same && is(descriptors.mobile()) {
        return Kind::Mobile;
    }
    Kind::Unknown
}

/// Whether the national number fully matches the region's general pattern and one of its types.
fn known_type(meta: &Metadata, national: &str) -> bool {
    matches(meta.descriptors().general(), national)
        && types(meta).into_iter().any(|descriptor| matches(descriptor, national))
}

/// The region's kinds of number, those it has.
fn types(meta: &Metadata) -> Vec<&Descriptor> {
    let descriptors = meta.descriptors();
    [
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
    ]
    .into_iter()
    .flatten()
    .collect()
}

/// A whole-number match, as libphonenumber's patterns mean. The Rust port's `Descriptor::is_match`
/// only matches the start, and its patterns stop at the first alternative that matches, so each
/// is compiled again with anchors.
fn matches(descriptor: &Descriptor, national: &str) -> bool {
    let lengths = descriptor.possible_length();
    (lengths.is_empty() || lengths.contains(&(national.len() as u16)))
        && regex(&format!("^(?:{})$", descriptor.national_number().as_str()))
            .is_some_and(|whole| whole.is_match(national))
}

/// The pattern from Google's data, compiled once.
fn regex(pattern: &str) -> Option<Arc<Regex>> {
    static COMPILED: LazyLock<Mutex<HashMap<String, Arc<Regex>>>> = LazyLock::new(Mutex::default);

    let mut compiled = COMPILED.lock().unwrap_or_else(|poisoned| poisoned.into_inner());
    if !compiled.contains_key(pattern) {
        let regex = RegexBuilder::new(pattern).ignore_whitespace(true).build().ok()?;
        compiled.insert(pattern.to_string(), Arc::new(regex));
    }
    compiled.get(pattern).cloned()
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
    fn the_embedded_phone_data_is_the_shared_one() {
        let dir = concat!(env!("CARGO_MANIFEST_DIR"), "/../data/phone/");
        // Only the repository has data/phone/; a published crate doesn't.
        for (name, embedded) in [
            ("PhoneNumberMetadata.xml", include_str!("../phone/PhoneNumberMetadata.xml")),
            ("carriers.txt", include_str!("../phone/carriers.txt")),
            ("VERSION", include_str!("../phone/VERSION")),
        ] {
            if let Ok(shared) = std::fs::read_to_string(format!("{dir}{name}")) {
                assert!(embedded == shared, "copy data/phone/{name} to rust/phone/{name}");
            }
        }
    }

    #[test]
    fn it_tells_a_mobile_number_from_a_landline() {
        assert_eq!(is_mobile("0712 345678", Some("KE")), Ok(true));
        assert_eq!(is_mobile("0182 123456", Some("KE")), Ok(true));
        assert_eq!(is_mobile("020 2012345", Some("KE")), Ok(false));
        assert_eq!(is_mobile("0800 223456", Some("KE")), Ok(false));
        assert_eq!(is_mobile("0190 123456", Some("KE")), Ok(false));
    }

    #[test]
    fn a_number_the_data_does_not_know_yet_can_still_have_a_mobile_length() {
        assert_eq!(is_valid("0190 123456", Some("KE")), Ok(false));
        assert_eq!(has_mobile_length("0190 123456", Some("KE")), Ok(true));
        assert_eq!(has_mobile_length("0712 3456", Some("KE")), Ok(false));
        assert_eq!(has_mobile_length("+44 7400 123456", Some("KE")), Ok(false));
    }

    #[test]
    fn it_names_the_carrier_a_number_was_given_to() {
        assert_eq!(carrier("0712345678", Some("KE"), None), Ok(Some("Safaricom".into())));
        assert_eq!(carrier("0182 123456", Some("KE"), None), Ok(Some("Safaricom".into())));
        assert_eq!(carrier("0733 123456", Some("KE"), Some("en_KE")), Ok(Some("Airtel".into())));
        assert_eq!(carrier("020 2012345", Some("KE"), None), Ok(None));
        assert_eq!(carrier("0190 123456", Some("KE"), None), Ok(None));
    }

    #[test]
    fn a_carrier_name_missing_in_a_language_is_given_in_english() {
        // There is no Swahili file, so English; Chinese never falls back.
        assert_eq!(carrier("0712345678", Some("KE"), Some("sw")), Ok(Some("Safaricom".into())));
        assert_eq!(carrier("0712345678", Some("KE"), Some("zh")), Ok(None));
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
