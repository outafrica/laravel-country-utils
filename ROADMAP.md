# Roadmap

What Laravel Country Utils plans for the year to December 2027, and what it won't do. Plans change. Changes to this page go through a pull request.

## Planned

**Correct data**

- Fix the list within a month whenever the monthly ISO check finds that ISO 3166-1 or ISO 4217 has changed.
- Follow new releases of flag-icons when a flag changes.

**The same answers everywhere**

- Follow each new version of Google's phone data in all three languages, and remove a country from the Go and Rust lists of differences once their ports catch up.
- Send the fixes for the Rust port's mistakes to the `phonenumber` crate, and drop the workarounds once it has them.

**Keeping up with Laravel**

- Support each new release of Laravel PHP within a month of it coming out. The weekly test run shows when one breaks something.

**Trust in the releases**

- Earn the OpenSSF Best Practices silver badge, now that the passing one is earned.

**People**

- Find a second maintainer. See [GOVERNANCE.md](GOVERNANCE.md).

## Not planned

- **Exchange rates or currency conversion.** Amounts are only written, never converted.
- **Translated country names.** Names are in English. Use the codes with a translation library for other languages.
- **Addresses, states or cities.**
