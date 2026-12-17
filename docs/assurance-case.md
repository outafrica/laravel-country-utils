# Assurance case

This page argues why Laravel Country Utils meets its security requirements. It covers what the package must guarantee, what it trusts, how the design meets each requirement, and which common weaknesses it counters, with the evidence for each claim. How the parts fit together is in [the architecture](architecture.md).

## Claim

Whatever text an app passes in, the package answers correctly or refuses, in each of the three languages alike, and never runs code, reads files or crashes the app because of that text.

## Security requirements

1. **Untrusted input can't harm the app.** Phone numbers, amounts and codes typed by visitors never run code, read files, use unbounded time or memory, or crash the app with an unexpected error.
2. **Wrong input is refused, not guessed.** An unknown country or currency, or text that is not a number, is an error. A phone number that isn't valid is reported as such.
3. **The same answer everywhere.** PHP, Rust and Go agree, so a number one app accepts isn't refused by another.
4. **The package can be trusted as shipped.** Releases are signed, and the dependencies are checked.

## Trust boundaries

| Trusted | Not trusted |
| --- | --- |
| The app's code and its config | Everything a visitor sends: phone numbers, amounts, country and currency codes |
| `data/countries.json` and the flags, as shipped | |
| The libphonenumber ports, and their data | |

## How the design meets each requirement

**1. Untrusted input can't harm the app**

- The package never runs, includes or opens anything named by its input. Codes are looked up in the list in memory, and a code that isn't two or three letters finds nothing, so `../KE` or a null byte can't reach a file.
- Amounts are read with one anchored pattern in PHP and with plain character checks in Rust and Go. An exponent may move the decimal point at most 400 places, and an amount may ask for at most 20 decimals, so no input makes a huge string. Floats that are not finite are refused.
- Text longer than 250 characters is not read as a phone number, in all three languages. Google's libphonenumber has the same limit, but the ports apply it differently, and Rust's not at all, so the package checks it first. In Rust, the anchored patterns are compiled once each and kept, and Rust's `regex` crate runs in linear time.
- The tests feed each function empty text, text that isn't a number, codes that aren't countries, and values at the limits.

**2. Wrong input is refused, not guessed**

- An unknown country or currency throws `InvalidArgumentException` in PHP, and returns an error in Rust and Go. The earlier package wrote a blank code instead; the tests check that this can't happen.
- A phone number written with `+` is only valid for the country it belongs to, so a foreign number isn't accepted as local.
- A missing default country is an error, not a hidden default.

**3. The same answer everywhere**

- The three libraries share one list, and CI fails if the copies drift.
- Every language passes the same 627 amounts, worked out independently in Python, and the same example phone number for each country. The few known differences in phone data are listed, with the reason, and any other difference fails CI.

**4. The package can be trusted as shipped**

- Releases come only from the release workflow, after every test has passed, through a `release` environment that needs the maintainer's approval.
- Each release is signed with Sigstore, as [SECURITY.md](../SECURITY.md) says how to check.
- CI checks dependencies with `composer audit`, `govulncheck` and `cargo audit`, and scans the code with CodeQL for Go, Rust and the workflows, and Semgrep for PHP.
- Every workflow action is pinned to a commit, and workflows get read-only permissions unless a job needs more.

## Common weaknesses countered

| Weakness | How it is countered |
| --- | --- |
| [CWE-20](https://cwe.mitre.org/data/definitions/20.html) Improper input validation | Codes, amounts and numbers are checked, and refused when wrong |
| [CWE-22](https://cwe.mitre.org/data/definitions/22.html) Path traversal | Input never names a file |
| [CWE-400](https://cwe.mitre.org/data/definitions/400.html) Uncontrolled resource consumption | Limits on exponents and decimals, linear-time patterns in Rust |
| [CWE-1333](https://cwe.mitre.org/data/definitions/1333.html) Inefficient regular expressions | The amount pattern has no nested repetition; Rust's `regex` can't backtrack |
| [CWE-681](https://cwe.mitre.org/data/definitions/681.html) Incorrect conversion between numeric types | Amounts are rounded on their decimal digits, not on binary floats |
| [CWE-1357](https://cwe.mitre.org/data/definitions/1357.html) Reliance on insufficiently trustworthy component | Dependencies are audited on every change and every week |

## Evidence

- The tests in [`tests/`](../tests), [`go/`](../go) and [`rust/`](../rust), and the shared cases in [`e2e/`](../e2e/README.md)
- The CI workflows in [`.github/workflows`](../.github/workflows), and their results on each commit
- PHPStan at level 8, `go vet` and Clippy with warnings as errors
