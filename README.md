# Laravel Country Utils

Countries, phone numbers and money amounts for Laravel apps in PHP, Rust and Go. All three read the same list of 215 countries, and check and write phone numbers and amounts the same way.

This is a community package. It is not made or endorsed by Laravel.

## What it does

- **Countries:** find a country by its two- or three-letter ISO code, with its name, dialling code, currency and flag. No database needed.
- **Phone numbers:** check that a number belongs to a country, write it in international, national, E.164 or `tel:` form, tell which country a `+` number is from, and, in PHP and Go, name the mobile carrier it was first given to. Uses Google's [libphonenumber](https://github.com/google/libphonenumber).
- **Money:** write an amount with its currency code, such as `KES 1,250.50`, rounded half away from zero as the amount is written, so `1.005` becomes `1.01` in every language.
- **A countries table**, if you want to join to countries in the database, and the flags as images.

## What you need

- **PHP:** Laravel 12 or 13, on PHP 8.3 or later
- **Rust:** Rust 1.99 or later
- **Go:** Go 1.27 or later

## PHP

```bash
composer require outafrica/laravel-country-utils
```

Laravel finds the package by itself. Set the country used when none is given, if you have one, in `.env`:

```dotenv
COUNTRY_UTILS_DEFAULT_COUNTRY=KE
```

```php
use Outafrica\CountryUtils\Facades\Countries;
use Outafrica\CountryUtils\Facades\Money;
use Outafrica\CountryUtils\Facades\Phone;

$kenya = Countries::get('KE');     // or 'KEN'; find() returns null instead of throwing
$kenya->name;                      // 'Kenya'
$kenya->currencyCode;              // 'KES'
$kenya->callingCode;               // '+254'
$kenya->flagUrl();                 // 'https://your.app/vendor/country-utils/flags/ke.gif'

Phone::isValid('0712 345678', 'KE');              // true
Phone::format('0712345678');                      // '+254 712 345678', in the default country
Phone::format('0712345678', 'KE', 'E164');        // '+254712345678'
Phone::countryOf('+44 7400 123456');              // 'GB'
Phone::carrier('0712345678', 'KE');               // 'Safaricom'

Money::format(1250.5, 'USD');                     // 'USD 1,250.50'
Money::format(1250.5, country: 'DE');             // 'EUR 1,250.50'
Money::format('1250.5', decimals: 0, position: 'after');  // '1,251 KES', in the default country
```

The classes behind the facades are `Countries`, `Phone` and `Money`, so you can inject them instead. An unknown country or currency throws an `InvalidArgumentException`, and a number that isn't valid gives `null`, so a mistake never prints a half-empty value.

To change the defaults, such as the phone format or the number of decimals, publish the config, with the flags and the migration:

```bash
php artisan country-utils:publish
```

Publishing again keeps a config you changed, unless you add `--force`. The flags go to `public/vendor/country-utils/flags`.

To have the countries in a table, run the migration, then fill it. Running it again updates the rows:

```bash
php artisan migrate
php artisan country-utils:seed
```

The table and the model are set in the config, if you want your own.

## Rust

```toml
[dependencies]
laravel-country-utils = "0.1"
```

```rust
use laravel_country_utils::{find, money, phone};

let kenya = find("KE").unwrap();
assert_eq!(kenya.currency_code, "KES");

assert_eq!(phone::is_valid("0712 345678", Some("KE")), Ok(true));
assert_eq!(phone::format("0712345678", Some("KE"), phone::Format::International), Ok(Some("+254 712 345678".into())));
assert_eq!(phone::country_of("+44 7400 123456").as_deref(), Some("GB"));

assert_eq!(money::format(1250.5, Some("USD"), None, 2, money::Position::Before), Ok("USD 1,250.50".into()));
```

`None` for the country means the one in the `COUNTRY_UTILS_DEFAULT_COUNTRY` environment variable. The Rust port of libphonenumber has no carrier names, so there is no `carrier` in Rust.

## Go

```bash
go get github.com/outafrica/laravel-country-utils/go
```

```go
import countryutils "github.com/outafrica/laravel-country-utils/go"

kenya, _ := countryutils.Find("KE")
kenya.CurrencyCode // "KES"

countryutils.IsValidPhone("0712 345678", "KE")                       // true, nil
countryutils.FormatPhone("0712345678", "KE", countryutils.E164)      // "+254712345678", nil
countryutils.CountryOfPhone("+44 7400 123456")                       // "GB"
countryutils.Carrier("0712345678", "KE", "en")                       // "Safaricom", nil

countryutils.FormatMoney(1250.5, countryutils.Money{Currency: "USD", Decimals: 2}) // "USD 1,250.50", nil
```

An empty country means the one in `COUNTRY_UTILS_DEFAULT_COUNTRY`. A number that isn't valid gives `""`.

## The same answers in every language

The tests in each language read the same cases in [`e2e/`](e2e/README.md): 627 amounts worked out with Python's `decimal` module, and every country's example phone numbers from Google's libphonenumber for PHP.

The Go and Rust ports of libphonenumber copy Google's phone data some weeks after the PHP port. Until they catch up, a few countries' numbers are grouped differently there, and some carriers have older names. Their tests list those countries. The Rust package also corrects three mistakes of its port: it reads Italian numbers that start with 0, matches whole numbers rather than their start when telling which country a number is from, and keeps a national number that begins with the calling code, such as Rwanda's `250 123 456`.

## Flags

The flags are small images of each country's flag, named by ISO code, such as `ke.gif`. They come from an earlier version of this package. Check that their source suits your use before you rely on them.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md). Report security problems privately, as [SECURITY.md](SECURITY.md) says. How the parts fit together is in [the architecture](docs/architecture.md).

## License

MIT. See [LICENSE](LICENSE).
