# Changelog

## 0.1.0 (2026-12-17)

The first version as one package for PHP, Rust and Go. It replaces `outafrica/country-utils`, which was never published.

- Finds 215 countries by two- or three-letter ISO code, with their name, dialling code, currency and flag, from one list that PHP, Rust and Go share
- Checks and writes phone numbers with Google's libphonenumber, tells which country a `+` number is from, and names the carrier in PHP and Go
- Writes money amounts with their currency code, rounded half away from zero as written, the same in all three languages
- In PHP: `Countries`, `Phone` and `Money` facades, a config read from `.env`, a migration and a command to fill a countries table, and the flags to publish
- Refuses an unknown country or currency instead of writing a blank
- Names the flags by ISO code, such as `ke.gif`
- Corrects three mistakes of the Rust phone library: Italian numbers starting with 0, telling the country of numbers whose calling code is shared, and national numbers that begin with the calling code
