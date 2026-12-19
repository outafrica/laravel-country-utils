# Data sources

Every source of data country-utils ships is listed here. A source is used only once its status is
**approved** by the maintainer.

## Phone numbers: Google's libphonenumber

- **Status:** approved by the maintainer as the single source of phone data, 2026-12-18.
- **What:** Google's phone number metadata and carrier names (https://github.com/google/libphonenumber),
  as shipped in the PHP package giggsey/libphonenumber-for-php, which PHP uses directly.
- **How Go and Rust get it:** `.github/phone-data.php` writes PHP's data back out in Google's
  format, to `data/phone/` (`PhoneNumberMetadata.xml` and `carrier/<language>/<code>.txt`). Rust
  loads those files; Go's copy of its port is rebuilt from them. So all three answer from the same
  release of Google's data.
- **Licence:** Apache License 2.0, Google's and the PHP package's. The files ship with that
  licence and a NOTICE.
- **Rhythm:** Google releases every few weeks and the PHP package follows within days. Dependabot
  proposes the PHP update; the same pull request reruns the converter and the Go rebuild, and CI
  fails until it does.
- **Why one copy:** the Go and Rust ports (nyaruka/phonenumbers, phonenumber) carry their own,
  older data, even at their newest releases (Rust 9.0.33, Go from July 2026, PHP 9.0.45 on
  2026-12-18). On that day Go and Rust rejected Safaricom's 0180 to 0184, which PHP accepted.

### Where the data is behind

Regulators assign new ranges, and Google's data catches up a few weeks later. A number of the right
length for its country that the data doesn't know yet answers with a warning, never as invalid.

### Considered and not used

- **Communications Authority of Kenya, Telecommunication Numbering Plan for Kenya** (December
  2026, CA/SRM/S&N/NNP/DEC/2026). The regulator's own plan, but slower than Google's data: on
  2026-12-18 it didn't yet list Safaricom's 0180 to 0184. Using regulators' plans would also mean
  keeping our own ranges for every country. Not used (maintainer, 2026-12-18).

## Continents and regions: the UN's M49

- **Status:** approved by the maintainer, 2026-12-19.
- **What:** the United Nations Statistics Division's Standard country or area codes for statistical
  use (M49), as its overview table shows them
  (https://unstats.un.org/unsd/methodology/m49/overview/). A country's continent is M49's region
  (Africa, Americas, Asia, Europe, Oceania); its region is M49's intermediate region where there is
  one, such as Eastern Africa or South America, and its sub-region otherwise, such as Northern
  America or Western Asia.
- **Not in M49 on their own:** Ascension Island (`AC`) and Tristan da Cunha (`TA`) take Saint
  Helena's groups, as they are part of Saint Helena, Ascension and Tristan da Cunha; Kosovo (`XK`)
  takes Serbia's; Taiwan (`TW`) is given Asia and Eastern Asia, where it is.
- **How it was read:** from the table on that page, on 2026-12-19, into `data/countries.json` and
  its copies. M49's own files aren't shipped.
- **Licence:** only the group each country is in is used, with credit to the United Nations
  Statistics Division here and in the README; none of UNSD's text or files is copied.
- **Rhythm:** M49's groups rarely change. There is no automatic check; read the table again if UNSD
  announces a change.
