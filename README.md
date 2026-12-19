# Laravel Country Utils

[![OpenSSF Best Practices](https://www.bestpractices.dev/projects/18287/badge)](https://www.bestpractices.dev/projects/18287)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/outafrica/laravel-country-utils/badge)](https://scorecard.dev/viewer/?uri=github.com/outafrica/laravel-country-utils)

Countries, phone numbers and money amounts for Laravel apps in PHP, Rust and Go. All three read the same list of 245 countries and territories, and check and write phone numbers and amounts the same way.

This is a community package. It is not made or endorsed by Laravel.

## What it does

- **Countries:** find a country by its two- or three-letter ISO code, with its name, dialling code, currency, continent, region and flag, and list the countries of a continent or region. No database needed.
- **Phone numbers:** check that a number belongs to a country and whether it is a mobile number, write it in international, national, E.164 or `tel:` form, tell which country a `+` number is from, and name the mobile carrier it was first given to. Uses Google's [libphonenumber](https://github.com/google/libphonenumber) data, the same release in all three languages.
- **Money:** write an amount with its currency code, such as `KES 1,250.50`, with as many decimals as the currency has in ISO 4217, rounded half away from zero as the amount is written, so `1.005` becomes `1.01` in every language.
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
use Outafrica\CountryUtils\Continent;
use Outafrica\CountryUtils\Facades\Countries;
use Outafrica\CountryUtils\Facades\Money;
use Outafrica\CountryUtils\Facades\Phone;
use Outafrica\CountryUtils\Region;

$kenya = Countries::get('KE');     // or 'KEN'; find() returns null instead of throwing
$kenya->name;                      // 'Kenya'
$kenya->currencyCode;              // 'KES'
$kenya->callingCode;               // '+254'
$kenya->currencyDecimals;          // 2
$kenya->continent;                 // 'Africa'
$kenya->region;                    // 'Eastern Africa'
$kenya->flagUrl();                 // 'https://your.app/vendor/country-utils/flags/ke.svg'

Countries::continents();           // ['Africa', 'Americas', 'Asia', 'Europe', 'Oceania']
Countries::regions(Continent::Africa);       // ['Eastern Africa', 'Middle Africa', 'Northern Africa', ...]
Countries::inContinent(Continent::Africa);   // the 61 countries of Africa, keyed by code, in the list's order
Countries::inRegion(Region::EasternAfrica);  // Kenya, Tanzania, Uganda and 18 more
Region::EasternAfrica->continent();          // Continent::Africa
Continent::Africa->regions();                // [Region::EasternAfrica, Region::MiddleAfrica, ...]
Region::from($kenya->region);                // Region::EasternAfrica

Phone::isValid('0712 345678', 'KE');              // true
Phone::isMobile('020 2012345', 'KE');              // false, a Nairobi landline
Phone::hasMobileLength('0190 123456', 'KE');       // true, though no telco has 019 yet
Phone::format('0712345678');                      // '+254 712 345678', in the default country
Phone::format('0712345678', 'KE', 'E164');        // '+254712345678'
Phone::countryOf('+44 7400 123456');              // 'GB'
Phone::carrier('0712345678', 'KE');               // 'Safaricom'

Money::format(1250.5, 'USD');                     // 'USD 1,250.50'
Money::format(1250.5, country: 'DE');             // 'EUR 1,250.50'
Money::format(1250.5, 'JPY');                     // 'JPY 1,251', as yen have no decimals
Money::format(1250.5, 'KWD');                     // 'KWD 1,250.500', as dinars have three
Money::format('1250.5', decimals: 0, position: 'after');  // '1,251 KES', in the default country
```

An amount gets as many decimals as its currency has in ISO 4217, unless you give `decimals` or set `money.decimals` in the config. A currency no country in the list uses, such as `CLF`, gets two.

`hasMobileLength` is for numbers the data doesn't know yet. Telcos get new ranges some weeks before Google's data has them, so a number that isn't valid but has the length of the country's mobile numbers may be a new one: warn the user rather than stopping them.

Continents and regions are the United Nations' M49 groups. The `Continent` and `Region` enums name every one, so a typo fails before it runs and an editor can find every use. A name works too, in any case; one that isn't a continent or region throws an `InvalidArgumentException`.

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
laravel-country-utils = "0.5"
```

```rust
use laravel_country_utils::{find, in_continent, in_region, money, phone, regions, Continent, Region};

let kenya = find("KE").unwrap();
assert_eq!(kenya.currency_code, "KES");
assert_eq!((kenya.continent.as_str(), kenya.region.as_str()), ("Africa", "Eastern Africa"));
assert_eq!(in_continent(Continent::Africa).unwrap().len(), 61);
assert!(in_region(Region::EasternAfrica).unwrap().contains(&kenya));
assert!(in_region("eastern africa").unwrap().contains(&kenya)); // a name works too, in any case
assert_eq!(Region::EasternAfrica.continent(), Continent::Africa);
assert_eq!(kenya.region.parse::<Region>().unwrap(), Region::EasternAfrica);
assert_eq!(regions(Some("Americas")).unwrap(), ["Caribbean", "Central America", "Northern America", "South America"]);

assert_eq!(phone::is_valid("0712 345678", Some("KE")), Ok(true));
assert_eq!(phone::is_mobile("020 2012345", Some("KE")), Ok(false));
assert_eq!(phone::has_mobile_length("0190 123456", Some("KE")), Ok(true));
assert_eq!(phone::carrier("0712345678", Some("KE"), None), Ok(Some("Safaricom".into())));
assert_eq!(phone::format("0712345678", Some("KE"), phone::Format::International), Ok(Some("+254 712 345678".into())));
assert_eq!(phone::country_of("+44 7400 123456").as_deref(), Some("GB"));

assert_eq!(money::format(1250.5, Some("USD"), None, None, money::Position::Before), Ok("USD 1,250.50".into()));
assert_eq!(money::format(1250.5, Some("JPY"), None, None, money::Position::Before), Ok("JPY 1,251".into()));
assert_eq!(money::format(1250.5, Some("JPY"), None, Some(2), money::Position::Before), Ok("JPY 1,250.50".into()));
```

`None` for the country means the one in the `COUNTRY_UTILS_DEFAULT_COUNTRY` environment variable, `None` for the decimals the currency's own, and `None` for the carrier's locale English.

## Go

```bash
go get github.com/outafrica/laravel-country-utils/go
```

```go
import countryutils "github.com/outafrica/laravel-country-utils/go"

kenya, _ := countryutils.Find("KE")
kenya.CurrencyCode // "KES"
kenya.Continent    // "Africa"
kenya.Region       // "Eastern Africa"

countryutils.Continents()               // [Africa Americas Asia Europe Oceania]
countryutils.Regions(countryutils.Africa)            // [Eastern Africa Middle Africa ...], nil; "" for every region
countryutils.InContinent(countryutils.Africa)        // the 61 countries of Africa, nil
countryutils.InRegion(countryutils.EasternAfrica)    // Kenya, Tanzania, Uganda and 18 more, nil
countryutils.EasternAfrica.Continent()               // countryutils.Africa
countryutils.InRegion(countryutils.Region(name))     // a name from elsewhere, in any case

countryutils.IsValidPhone("0712 345678", "KE")                       // true, nil
countryutils.IsMobilePhone("020 2012345", "KE")                      // false, nil
countryutils.HasMobilePhoneLength("0190 123456", "KE")               // true, nil
countryutils.FormatPhone("0712345678", "KE", countryutils.E164)      // "+254712345678", nil
countryutils.CountryOfPhone("+44 7400 123456")                       // "GB"
countryutils.Carrier("0712345678", "KE", "en")                       // "Safaricom", nil

countryutils.FormatMoney(1250.5, countryutils.Money{Currency: "USD"})                             // "USD 1,250.50", nil
countryutils.FormatMoney(1250.5, countryutils.Money{Currency: "JPY"})                             // "JPY 1,251", nil
countryutils.FormatMoney(1250.5, countryutils.Money{Currency: "JPY", Decimals: countryutils.Places(2)}) // "JPY 1,250.50", nil
```

An empty country means the one in `COUNTRY_UTILS_DEFAULT_COUNTRY`, and nil `Decimals` the currency's own. A number that isn't valid gives `""`.

## The same answers in every language

The tests in each language read the same cases in [`e2e/`](e2e/README.md): 627 amounts worked out with Python's `decimal` module, every country's example phone numbers from Google's libphonenumber for PHP, and the continents and regions of the UN's M49 table.

All three answer from the same release of Google's phone data, the one PHP's [libphonenumber-for-php](https://github.com/giggsey/libphonenumber-for-php) ships, named in [`data/phone/VERSION`](data/phone/VERSION). The Go and Rust ports of libphonenumber carry older copies of their own, so country-utils writes PHP's data out in Google's format, in [`data/phone/`](data/phone), and Rust loads it while Go uses country-utils' own copy of its port, built from it. In a PHP app, Composer may install a newer release than Go and Rust carry, never an older one. Carrier names are looked up the same way in all three. The Rust package also corrects three mistakes of its port: it reads Italian numbers that start with 0, matches whole numbers rather than their start when telling which country a number is from, and keeps a national number that begins with the calling code, such as Rwanda's `250 123 456`.

## The list

The list has the 242 countries and territories of ISO 3166-1 that have phone numbers of their own, and three more that phone numbers come from though ISO 3166-1 doesn't assign them a code: Ascension Island (`AC`, `ASC`), Tristan da Cunha (`TA`, `TAA`) and Kosovo (`XK`, `XKX`). It leaves out Antarctica and six other places with no phone numbers.

Each country's continent and region are the United Nations' [M49](https://unstats.un.org/unsd/methodology/m49/overview/) groups. The continent is M49's region: Africa, the Americas, Asia, Europe or Oceania. The region is the most specific group M49 gives, so Kenya is in Eastern Africa, Brazil in South America and the United States in Northern America. M49 doesn't list four places on their own: Ascension Island and Tristan da Cunha take Saint Helena's groups, Kosovo takes Serbia's, and Taiwan is in Eastern Asia.

Each currency's code, name and decimals are those of ISO 4217. Once a month a check compares the list with the current ISO 3166-1 and ISO 4217, so a new currency or a changed code shows up.

## Flags

Every flag is an SVG of the same size, 640 by 480 (4:3), named by ISO code, such as `ke.svg`. They come from [flag-icons](https://github.com/lipis/flag-icons) 7.9.0, under the MIT licence in `public/flags/LICENSE`. Ascension Island and Tristan da Cunha have their own flags, not Saint Helena's.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md). Report security problems privately, as [SECURITY.md](SECURITY.md) says. How the parts fit together is in [the architecture](docs/architecture.md).

## License

MIT. See [LICENSE](LICENSE).
