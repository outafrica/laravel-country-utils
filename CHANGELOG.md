# Changelog

## 0.5.1 (2026-12-22)

- Rust reads a number typed without `+` that starts with its own country's calling code as PHP and Go do. It took the code off too readily, so it refused a whole Norwegian mobile number starting 47, such as `47 03 42 51`, and took South Africa's landline `278175404` for a mobile number. Numbers starting `00` with too few digits, such as `0023168362` in Liberia, are no longer valid either
- Needs libphonenumber for PHP 9.0.46 or later, and Go and Rust answer from the same data. Norwegian mobile numbers are written in pairs, `40 61 23 45` rather than `406 12 345`; many French and a few Israeli and Malaysian ranges name a different carrier; and landlines of Saint Barthélemy and Saint Martin, such as `+590 590 27 12 34`, now give Guadeloupe as their country. It also has the fix for a slow search in long text (GHSA-3cvc-gvcf-v335), which country-utils doesn't use
- Rust takes the prefix dialled inside a country off by Google's rule, as PHP and Go do. It could take it off twice, so it accepted `00712 345678` in Kenya, with a 0 too many. It also refused `+254712-345678`, with a hyphen before any space, and wrote some numbers that aren't valid as if they were
- Tests the mobile numbers of every country and territory in every language, from Google's data: a number for each network Google names and one in a range it names none for, with and without the calling code, a landline, and a digit short and too many where those aren't valid

## 0.5.0 (2026-12-19)

- `Continent` and `Region` enums name every continent and region, so code can't misspell one and an editor finds every use. `inContinent`, `inRegion` and `regions` take them; each region gives its continent, each continent its regions, and both their countries. A test fails if they ever differ from the data
- PHP and Rust still take a name, in any case. In Go, `InContinent`, `InRegion` and `Regions` now take a `Continent` or `Region`: quoted names still compile, but a `string` variable needs `countryutils.Continent(name)`
- Tests Burundi's mobile networks: Lumitel, Leo, Onatel and Smart Mobile, an unassigned range, a landline and wrong lengths

## 0.4.0 (2026-12-19)

- Gives each country its continent and region, the United Nations' M49 groups, such as Africa and Eastern Africa, and lists the countries of a continent or region. In PHP `$country->continent`, `$country->region`, `Countries::continents()`, `regions()`, `inContinent()` and `inRegion()`; in Rust `continents`, `regions`, `in_continent` and `in_region`; in Go `Continents`, `Regions`, `InContinent` and `InRegion`
- A new migration adds `continent` and `region` columns to the countries table, and `country-utils:seed` fills them. Run `php artisan country-utils:publish` and `php artisan migrate`, then seed again

## 0.3.1 (2026-12-18)

- `hasMobileLength` no longer counts a trunk prefix such as Tanzania's 0 when a number is too short or long to be valid, so `0754 12345` isn't taken for a Tanzanian mobile number of a new range. It affected 53 countries, including Tanzania, Uganda and South Sudan, but not Kenya. In Rust `has_mobile_length`, in Go `HasMobilePhoneLength`
- Tests Tanzania's five mobile networks, a number of a range no one has yet, a landline, a toll-free number and wrong lengths in every language

## 0.3.0 (2026-12-18)

- Go and Rust answer from the same release of Google's phone data as PHP, libphonenumber-for-php 9.0.45, so they accept the numbers PHP accepts, such as Safaricom's 0180 to 0184. Go uses country-utils' own copy of nyaruka/phonenumbers, built from that data, and Rust loads it instead of its port's older copy
- Adds `isMobile`, to tell a mobile number from a landline or toll-free number, and `hasMobileLength`, for a number the data doesn't know yet that has the length of the country's mobile numbers. In Rust `is_mobile` and `has_mobile_length`, in Go `IsMobilePhone` and `HasMobilePhoneLength`
- Rust names the carrier a number was given to, with `phone::carrier`, and Go names carriers as PHP does: only for mobile numbers, in English when the language has none
- Go formats Argentine numbers as Google does
- Credits Google's data (Apache License 2.0) and nyaruka/phonenumbers (MIT) in NOTICE

## 0.2.2 (2026-12-17)

- Needs libphonenumber for PHP 9.0.45 or later, Google's phone data of December 2026, so apps get the newest number ranges and carriers
- Tests the example phone numbers of the 30 territories added in 0.2.0 in every language

## 0.2.1 (2026-12-17)

- Signs the `v<version>` and `go/v<version>` tags with gitsign in the release workflow. SECURITY.md says how to check them
- Shows the OpenSSF Best Practices and Scorecard badges in the README, and names 0.2.x as the version that gets security fixes

## 0.2.0 (2026-12-17)

Changes that break 0.1: amounts now get their currency's decimals unless told otherwise, `decimals` in Rust's `money::format` is an `Option`, and `Money.Decimals` in Go is a `*int`.

- Adds 30 territories that phone numbers come from, such as Guernsey, Jersey, Réunion, Ascension Island and Kosovo, for 245 in all
- Writes each amount with its currency's ISO 4217 decimals, such as none for yen and three for Kuwaiti dinars, unless you give a number; `Country` has `currencyDecimals`, with a migration that adds the column
- Updates currencies to ISO 4217: Bulgaria and Croatia use the euro, and Curaçao, Eswatini, Mauritania, São Tomé and Príncipe, Sierra Leone and Zimbabwe have their current codes. Currency names are ISO 4217's
- Replaces the GIF flags with SVG ones of one size, 640 by 480, from flag-icons under the MIT licence, named such as `ke.svg`
- Checks the list against ISO 3166-1 and ISO 4217 each month

## 0.1.0 (2026-12-17)

The first version as one package for PHP, Rust and Go. It replaces `outafrica/country-utils`, which was never published.

- Finds 215 countries by two- or three-letter ISO code, with their name, dialling code, currency and flag, from one list that PHP, Rust and Go share
- Checks and writes phone numbers with Google's libphonenumber, tells which country a `+` number is from, and names the carrier in PHP and Go
- Writes money amounts with their currency code, rounded half away from zero as written, the same in all three languages
- In PHP: `Countries`, `Phone` and `Money` facades, a config read from `.env`, a migration and a command to fill a countries table, and the flags to publish
- Refuses an unknown country or currency instead of writing a blank
- Names the flags by ISO code, such as `ke.gif`
- Corrects three mistakes of the Rust phone library: Italian numbers starting with 0, telling the country of numbers whose calling code is shared, and national numbers that begin with the calling code
