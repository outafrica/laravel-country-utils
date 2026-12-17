//! Money amounts written with their ISO 4217 code, such as `KES 1,250.50`, as Laravel PHP and Go write them.

use crate::{Error, all, country_or_default, find};

/// Where [`format`] puts the currency code.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Default)]
pub enum Position {
    #[default]
    Before,
    After,
}

/// An amount: a number, or text such as `"1250.5"`. A float is read the shortest way that reads
/// back the same, so `0.1` is `0.1`, not `0.1000000000000000055`.
pub trait Amount {
    fn to_text(&self) -> String;
}

impl Amount for str {
    fn to_text(&self) -> String {
        self.trim().to_string()
    }
}

impl Amount for String {
    fn to_text(&self) -> String {
        self.trim().to_string()
    }
}

impl<T: Amount + ?Sized> Amount for &T {
    fn to_text(&self) -> String {
        (**self).to_text()
    }
}

macro_rules! numbers {
    ($($type:ty),*) => {$(
        impl Amount for $type {
            fn to_text(&self) -> String {
                self.to_string()
            }
        }
    )*};
}

numbers!(f32, f64, i8, i16, i32, i64, i128, isize, u8, u16, u32, u64, u128, usize);

/// Writes the amount with its currency code. With no `currency`, the currency of `country` is
/// used; with neither, that of the `COUNTRY_UTILS_DEFAULT_COUNTRY` country. With no `decimals`,
/// the currency's ISO 4217 minor units are used, such as 0 for `JPY`, and 2 for a currency no
/// country in the list uses.
pub fn format(
    amount: impl Amount,
    currency: Option<&str>,
    country: Option<&str>,
    decimals: Option<u32>,
    position: Position,
) -> Result<String, Error> {
    let code = match currency {
        Some(currency) => {
            let code = currency.trim().to_ascii_uppercase();
            if code.len() != 3 || !code.bytes().all(|byte| byte.is_ascii_uppercase()) {
                return Err(Error::UnknownCurrency(currency.to_string()));
            }
            code
        }
        None => {
            let code = country_or_default(country)?;
            find(&code).ok_or(Error::UnknownCountry(code.clone()))?.currency_code.clone()
        }
    };
    let decimals = decimals.or_else(|| decimals_of(&code)).unwrap_or(2);
    let number = number(amount, decimals)?;
    Ok(match position {
        Position::Before => format!("{code} {number}"),
        Position::After => format!("{number} {code}"),
    })
}

/// The ISO 4217 minor units of a currency that a country in the list uses, such as 0 for `JPY`.
pub fn decimals_of(currency: &str) -> Option<u32> {
    let code = currency.trim().to_ascii_uppercase();
    all().iter().find(|country| country.currency_code == code).map(|country| country.currency_decimals)
}

/// The amount rounded half away from zero, with `,` between thousands and `.` before decimals.
pub fn number(amount: impl Amount, decimals: u32) -> Result<String, Error> {
    if decimals > 20 {
        return Err(Error::TooManyDecimals(decimals));
    }
    let text = amount.to_text();
    let (negative, whole, fraction) = digits(&text).ok_or_else(|| Error::NotANumber(text.clone()))?;
    let decimals = decimals as usize;

    let mut fraction = fraction.into_bytes();
    fraction.resize(decimals + 1, b'0');
    let mut kept: Vec<u8> = whole.into_bytes();
    kept.extend_from_slice(&fraction[..decimals]);
    if fraction[decimals] >= b'5' {
        increment(&mut kept);
    }
    let split = kept.len() - decimals;
    let whole = String::from_utf8(kept[..split].to_vec()).unwrap();
    let whole = match whole.trim_start_matches('0') {
        "" => "0",
        whole => whole,
    };
    let fraction = String::from_utf8(kept[split..].to_vec()).unwrap();

    let mut grouped = String::new();
    for (i, digit) in whole.chars().enumerate() {
        if i > 0 && (whole.len() - i) % 3 == 0 {
            grouped.push(',');
        }
        grouped.push(digit);
    }
    let text = if decimals > 0 { format!("{grouped}.{fraction}") } else { grouped };
    let zero = text.chars().all(|c| matches!(c, '0' | '.' | ','));
    Ok(if negative && !zero { format!("-{text}") } else { text })
}

/// The sign, whole digits and decimal digits of text such as `-1.5e3`.
fn digits(text: &str) -> Option<(bool, String, String)> {
    let (sign, rest) = match text.as_bytes().first()? {
        b'-' => (true, &text[1..]),
        b'+' => (false, &text[1..]),
        _ => (false, text),
    };
    let (mantissa, exponent) = match rest.find(['e', 'E']) {
        Some(at) => (&rest[..at], Some(&rest[at + 1..])),
        None => (rest, None),
    };
    let (whole, fraction) = mantissa.split_once('.').unwrap_or((mantissa, ""));
    if (whole.is_empty() && fraction.is_empty()) || !(whole.bytes().chain(fraction.bytes()).all(|b| b.is_ascii_digit()))
    {
        return None;
    }
    let exponent: i64 = match exponent {
        Some(exponent) => {
            let unsigned = exponent.strip_prefix(['+', '-']).unwrap_or(exponent);
            if unsigned.is_empty() || !unsigned.bytes().all(|b| b.is_ascii_digit()) || unsigned.len() > 6 {
                return None;
            }
            exponent.parse().ok()?
        }
        None => 0,
    };
    let digits = format!("{whole}{fraction}");
    let point = whole.len() as i64 + exponent;
    if !(-400..=400).contains(&point) {
        return None;
    }
    if point <= 0 {
        return Some((sign, "0".into(), format!("{}{digits}", "0".repeat((-point) as usize))));
    }
    let point = point as usize;
    let digits = format!("{digits:0<point$}");
    Some((sign, digits[..point].to_string(), digits[point..].to_string()))
}

fn increment(digits: &mut Vec<u8>) {
    for digit in digits.iter_mut().rev() {
        if *digit == b'9' {
            *digit = b'0';
        } else {
            *digit += 1;
            return;
        }
    }
    digits.insert(0, b'1');
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn it_writes_the_currency_of_a_code_or_a_country() {
        assert_eq!(format(1000, Some("usd"), None, Some(2), Position::Before), Ok("USD 1,000.00".into()));
        assert_eq!(format(2000, None, Some("DEU"), Some(2), Position::Before), Ok("EUR 2,000.00".into()));
        assert_eq!(format(2000.5, None, Some("GB"), Some(2), Position::After), Ok("2,000.50 GBP".into()));
        assert_eq!(format(1234.5, Some("JPY"), None, Some(0), Position::Before), Ok("JPY 1,235".into()));
        assert_eq!(format(10, None, Some("XX"), Some(2), Position::Before), Err(Error::UnknownCountry("XX".into())));
        assert_eq!(format(10, Some("$"), None, Some(2), Position::Before), Err(Error::UnknownCurrency("$".into())));
    }

    #[test]
    fn each_currency_has_its_own_decimals_unless_told_otherwise() {
        assert_eq!(format(1234.5, Some("JPY"), None, None, Position::Before), Ok("JPY 1,235".into()));
        assert_eq!(format(1234.5, None, Some("KW"), None, Position::Before), Ok("KWD 1,234.500".into()));
        assert_eq!(format(1.5, Some("CLF"), None, None, Position::Before), Ok("CLF 1.50".into()));
        assert_eq!(format(1234.5, Some("JPY"), None, Some(2), Position::Before), Ok("JPY 1,234.50".into()));
        assert_eq!(decimals_of(" jpy "), Some(0));
        assert_eq!(decimals_of("CLF"), None);
    }

    #[test]
    fn it_rounds_the_amount_as_written() {
        let cases = [
            (number(0, 2), "0.00"),
            (number(1234567.891, 2), "1,234,567.89"),
            (number(1.005, 2), "1.01"),
            (number(-2.5, 0), "-3"),
            (number(999.995, 2), "1,000.00"),
            (number(-0.001, 2), "0.00"),
            (number("12345678901234567890.125", 2), "12,345,678,901,234,567,890.13"),
            (number(1.5e-7, 8), "0.00000015"),
            (number(1e21, 0), "1,000,000,000,000,000,000,000"),
            (number(".5", 0), "1"),
            (number("7", 3), "7.000"),
        ];
        for (actual, expected) in cases {
            assert_eq!(actual, Ok(expected.to_string()));
        }
    }

    #[test]
    fn text_that_is_not_a_number_is_refused() {
        for text in ["", "1,000", "abc", "1e", "--1", "NaN", "1e999"] {
            assert!(number(text, 2).is_err(), "{text}");
        }
        assert!(number(f64::NAN, 2).is_err());
        assert!(number(f64::INFINITY, 2).is_err());
    }
}
