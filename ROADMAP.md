# Roadmap

What Laravel Country Utils plans for the year to December 2027, and what it won't do. Plans change. Changes to this page go through a pull request.

## Planned

**Correct data**

- Add the 30 territories the list lacks, such as Guernsey, Jersey, Réunion and Kosovo. Phone numbers from them already work, but `Countries` can't find them.
- Check the list against ISO 3166 and ISO 4217 every month.
- Give each currency its own number of decimals, as ISO 4217 does, so that yen have none and dinars three.
- Replace the GIF flags with SVG ones from a source whose licence is clear.

**The same answers everywhere**

- Follow each new version of Google's phone data in all three languages, and remove a country from the Go and Rust lists of differences once their ports catch up.
- Send the fixes for the Rust port's mistakes to the `phonenumber` crate, and drop the workarounds once it has them.

**Keeping up with Laravel**

- Support each new release of Laravel PHP within a month of it coming out. The weekly test run shows when one breaks something.

**Trust in the releases**

- Earn the OpenSSF Best Practices passing badge, then silver.

**People**

- Find a second maintainer. See [GOVERNANCE.md](GOVERNANCE.md).

## Not planned

- **Exchange rates or currency conversion.** Amounts are only written, never converted.
- **Translated country names.** Names are in English. Use the codes with a translation library for other languages.
- **Addresses, states or cities.**
