//! The cases in e2e/ that PHP and Go must pass too.

use laravel_country_utils::{money, phone};
use serde::Deserialize;
use serde_json::Value;

fn read<T: for<'de> Deserialize<'de>>(name: &str) -> Option<T> {
    let path = format!("{}/../e2e/{name}", env!("CARGO_MANIFEST_DIR"));
    // Only the repository has e2e/; a published crate doesn't.
    let text = std::fs::read_to_string(path).ok()?;
    Some(serde_json::from_str(&text).unwrap())
}

#[derive(Deserialize)]
struct AmountCase {
    amount: Value,
    decimals: u32,
    expected: String,
}

#[test]
fn amounts_are_written_as_python_decimal_writes_them() {
    let Some(cases) = read::<Vec<AmountCase>>("amounts.json") else { return };
    let mut wrong = Vec::new();
    for case in cases {
        let got = match &case.amount {
            Value::String(text) => money::number(text.as_str(), case.decimals),
            Value::Number(number) => money::number(number.as_f64().unwrap(), case.decimals),
            other => panic!("{other}"),
        };
        if got.as_deref() != Ok(case.expected.as_str()) {
            wrong.push(format!("{} with {} decimals: {got:?}, want {}", case.amount, case.decimals, case.expected));
        }
    }
    assert!(wrong.is_empty(), "{}", wrong.join("\n"));
}

#[derive(Deserialize)]
struct PhoneCase {
    number: String,
    country: String,
    valid: bool,
    mobile: bool,
    mobile_length: bool,
    e164: Option<String>,
    international: Option<String>,
    national: Option<String>,
    rfc3966: Option<String>,
    country_of: Option<String>,
    carrier: Option<String>,
}

#[test]
fn phone_numbers_match_libphonenumber() {
    let Some(cases) = read::<Vec<PhoneCase>>("phones.json") else { return };
    let mut wrong = Vec::new();
    for case in cases {
        let at = format!("{} in {}", case.number, case.country);
        let country = Some(case.country.as_str());
        if phone::is_valid(&case.number, country) != Ok(case.valid) {
            wrong.push(format!("{at}: valid should be {}", case.valid));
        }
        if phone::is_mobile(&case.number, country) != Ok(case.mobile) {
            wrong.push(format!("{at}: mobile should be {}", case.mobile));
        }
        if phone::has_mobile_length(&case.number, country) != Ok(case.mobile_length) {
            wrong.push(format!("{at}: mobile length should be {}", case.mobile_length));
        }
        let Some(e164) = &case.e164 else {
            let got = phone::format(&case.number, country, phone::Format::E164);
            if got != Ok(None) {
                wrong.push(format!("{at}: {got:?}, but the number isn't valid"));
            }
            continue;
        };
        for (format, want) in [
            (phone::Format::E164, &case.e164),
            (phone::Format::International, &case.international),
            (phone::Format::National, &case.national),
            (phone::Format::Rfc3966, &case.rfc3966),
        ] {
            let got = phone::format(&case.number, country, format);
            if got.as_ref().ok().and_then(|got| got.as_ref()) != want.as_ref() {
                wrong.push(format!("{at}: {got:?}, want {want:?}"));
            }
        }
        if phone::country_of(e164) != case.country_of {
            wrong.push(format!("{e164}: country {:?}, want {:?}", phone::country_of(e164), case.country_of));
        }
        let carrier = phone::carrier(&case.number, country, None);
        if carrier.as_ref().ok() != Some(&case.carrier) {
            wrong.push(format!("{at}: carrier {carrier:?}, want {:?}", case.carrier));
        }
    }
    assert!(wrong.is_empty(), "{} differences:\n{}", wrong.len(), wrong.join("\n"));
}

#[derive(Deserialize)]
struct ContinentCase {
    call: String,
    name: Option<String>,
    expected: Option<Vec<String>>,
    #[serde(default)]
    error: bool,
    continent: Option<String>,
    region: Option<String>,
}

#[test]
fn continents_and_regions_are_un_m49s() {
    let Some(cases) = read::<Vec<ContinentCase>>("continents.json") else { return };
    let codes = |list: Vec<&laravel_country_utils::Country>| list.iter().map(|c| c.iso2.clone()).collect::<Vec<_>>();
    let mut wrong = Vec::new();
    for case in cases {
        let name = case.name.as_deref();
        if case.call == "country" {
            let country = laravel_country_utils::find(name.unwrap()).unwrap();
            if Some(&country.continent) != case.continent.as_ref() || Some(&country.region) != case.region.as_ref() {
                wrong.push(format!("{name:?}: {} {}", country.continent, country.region));
            }
            continue;
        }
        let got: Result<Vec<String>, _> = match case.call.as_str() {
            "continents" => Ok(laravel_country_utils::continents().into_iter().map(String::from).collect()),
            "regions" => laravel_country_utils::regions(name).map(|r| r.into_iter().map(String::from).collect()),
            "in_continent" => laravel_country_utils::in_continent(name.unwrap()).map(codes),
            "in_region" => laravel_country_utils::in_region(name.unwrap()).map(codes),
            other => panic!("unknown call {other}"),
        };
        match (got, case.error) {
            (Err(_), true) => {}
            (Ok(got), false) if Some(&got) == case.expected.as_ref() => {}
            (got, _) => wrong.push(format!("{} {name:?}: {got:?}", case.call)),
        }
    }
    assert!(wrong.is_empty(), "{}", wrong.join("\n"));
}
