# Architecture

Laravel Country Utils is three libraries, in PHP, Rust and Go, that read the same data and give the same answers. This page says what each part does and how they are kept in step.

## The parts

| Part | PHP | Rust | Go |
| --- | --- | --- | --- |
| The list of countries | [`Countries`](../src/Countries.php), [`Country`](../src/Country.php) | [`find`, `all`](../rust/src/lib.rs) | [`Find`, `All`](../go/countries.go) |
| Phone numbers | [`Phone`](../src/Phone.php) | [`phone`](../rust/src/phone.rs) | [`phone.go`](../go/phone.go), [its copy of nyaruka/phonenumbers](../go/internal/phonenumbers) |
| Money amounts | [`Money`](../src/Money.php) | [`money`](../rust/src/money.rs) | [`money.go`](../go/money.go) |
| Laravel | [service provider](../src/CountryUtilsServiceProvider.php), facades, [commands](../src/Console), [model](../src/Models/Country.php), [migration](../database/migrations) | | |

## Data

`data/countries.json` is the list. Each country has its two- and three-letter ISO 3166 codes, its English name, its dialling code, its calling code, its ISO 4217 currency with the currency's name and number of decimals, and the file name of its flag in `public/flags`, an SVG 640 by 480. `.github/check-iso.py` compares it with ISO 3166-1 and ISO 4217 each month.

The Go module and the Rust crate are published from their own folders, and neither Go's `embed` nor `cargo publish` can reach a file above them. So each carries a copy, `go/countries.json` and `rust/countries.json`, built into the library. CI fails if a copy differs from `data/countries.json`.

PHP reads the file when first asked, and keeps it for the rest of the request. Nothing needs a database. The `countries` table is there for apps that want to join to it, and `country-utils:seed` fills it from the same file.

## Phone numbers

Each language uses its port of Google's libphonenumber: [giggsey/libphonenumber-for-php](https://github.com/giggsey/libphonenumber-for-php), [phonenumber](https://crates.io/crates/phonenumber) for Rust and, for Go, a copy of [nyaruka/phonenumbers](https://github.com/nyaruka/phonenumbers) in `go/internal/phonenumbers`. The package adds the country codes of the list, alpha-3 included, and the default country from the config or the `COUNTRY_UTILS_DEFAULT_COUNTRY` variable.

### One release of Google's data

Google's libphonenumber is the only source of phone data. The PHP port follows Google's own code most closely and updates first, so its answers are the reference, and its data feeds the other two. The Go and Rust ports carry older copies of Google's data, even at their newest releases, and can't be pointed at newer data in a way that reaches the apps that install this package. So:

1. [`.github/phone-data.php`](../.github/phone-data.php) writes the data of the installed PHP port back out in Google's format: `data/phone/PhoneNumberMetadata.xml`, the rules of every country, and `data/phone/carriers.txt`, the carrier names as `language|prefix|name` lines. `data/phone/VERSION` names the PHP port's release, which `composer.json` asks for as its minimum.
2. Rust embeds copies in `rust/phone/` and loads them with its port's own loader, instead of the data built into the port.
3. Go's copy of its port embeds data that [`cmd/builddata`](../go/internal/phonenumbers/cmd/builddata) builds from the XML. The copy's protobuf package is renamed, so an app can link it beside nyaruka/phonenumbers, and it fixes one formatting mistake of the port: Google reads `$1` in a national prefix rule as the format's first group, which in Argentina is `$2`. The [NOTICE](../NOTICE) lists every change.
4. Carrier names are looked up in Go and Rust as PHP's port looks them up: only for mobile, pager and fixed-line-or-mobile numbers, by the longest prefix, in English when the language has no name, except Chinese, Japanese and Korean.

[`.github/update-phone-data.sh`](../.github/update-phone-data.sh) does all of it for a new release. CI fails if the files aren't what the script writes from the release `composer.json` asks for, and on Mondays if a newer release is out.

A number the data doesn't know yet, from a range a regulator gave out after Google's release, isn't valid. `hasMobileLength` tells whether it has the length of the country's mobile numbers, so an app can warn instead of refusing it.

### The Rust port's mistakes

The Rust port makes three mistakes that the package works around in [`phone.rs`](../rust/src/phone.rs):

1. It reads the national number as an integer when telling which country a number is from, so Italian numbers that start with 0 belong to no country. The package uses the number as written.
2. It accepts a pattern that matches only the start of a number. The package compiles each pattern again, anchored at both ends.
3. It always removes a national number's leading digits when they equal the calling code. Like Google's code, the package keeps them when the number is only valid with them, as with Rwanda's `250 123 456`.

## Money amounts

An amount is written with "," between thousands, "." before the decimals, and the currency code before or after it. It has as many decimals as its currency has in ISO 4217, unless the caller gives a number. It is rounded half away from zero, on the digits as written, not on the binary value a computer holds. So `1.005` becomes `1.01` in every language, where Go's `%.2f` and Rust's `{:.2}` give `1.00`.

To make that work for floats, each language first writes the float the shortest way that reads back as the same float, which all three do alike. Text is taken as written, so an amount from a database's decimal column keeps every digit.

## Keeping the three in step

The tests of each language read the same cases in [`e2e/`](../e2e/README.md):

- **Amounts:** 627, from hand-picked edge cases and random ones, with the answers worked out by Python's `decimal` module, so no language checks itself.
- **Phone numbers:** every country's example numbers, and numbers that show the mobile checks, such as Safaricom's 0180 to 0184, from the PHP port. Nothing may differ.

CI runs these in every language on every change, and every Monday against the newest dependencies.
