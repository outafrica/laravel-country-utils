# Contributing

Thanks for helping. Everyone taking part follows the [code of conduct](CODE_OF_CONDUCT.md). How decisions are made is in [GOVERNANCE.md](GOVERNANCE.md), and how the code fits together in [the architecture](docs/architecture.md).

## Reporting

- **Bugs:** open an issue with the versions you use (PHP, Rust or Go, Laravel, this package), what you passed in, what came out, and what you expected.
- **A wrong country, code or currency:** open an issue with a source for the right value, such as ISO 3166 or ISO 4217.
- **Security problems:** don't open an issue. Follow [SECURITY.md](SECURITY.md) and report them privately.

## Sending a change

1. Open an issue first for anything larger than a small fix, so we can agree on the approach.
2. Fork the repository and make a branch from `main`.
3. Make the change in every language it affects. PHP, Rust and Go must keep giving the same answers.
4. Add tests:
   - every fix comes with a test that fails without it;
   - every new behavior comes with tests in each language;
   - a change to how amounts or phone numbers come out also changes the shared cases in [`e2e/`](e2e/README.md).
5. Run the checks below, then open a pull request. Say what changed and why. All CI checks must pass before it is merged.

Commit messages are one short sentence. Put the detail in the pull request.

## Changing the list of countries

Edit `data/countries.json`, then copy it to `go/countries.json` and `rust/countries.json`. The Go module and the Rust crate can't read files outside their own folder once published, so they carry copies, and CI checks that the copies match. A new country needs its flag in `public/flags`, named by its lower-case two-letter code: an SVG from [flag-icons](https://github.com/lipis/flag-icons)'s `flags/4x3`, so every flag has the same 640 by 480 frame. Run `python3 -I .github/check-iso.py` to compare the list with ISO 3166-1 and ISO 4217.

## Coding style

Each language follows its standard style, which CI enforces:

- **PHP:** the Laravel preset of [Laravel Pint](https://laravel.com/docs/pint), based on PSR-12. Run `composer format` to apply it.
- **Go:** `gofmt`.
- **Rust:** `rustfmt`, with the settings in `rust/rustfmt.toml`.

Keep to how the surrounding code is written: short names, comments that say why, and plain English in messages.

## Checks

From the repository's root:

```bash
composer test
composer analyse
composer format -- --test
```

In `go`:

```bash
gofmt -l . && go vet ./... && go test ./...
```

In `rust`:

```bash
cargo fmt --check && cargo clippy --all-targets -- -D warnings && cargo test
```

CI also checks the copies of the list, works the shared amounts out again, measures coverage, and checks dependencies for known vulnerabilities.

## License

By sending a change, you agree that it is published under the [MIT license](LICENSE).
