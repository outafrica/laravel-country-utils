# Security

Please report security problems privately. Do not open a public issue.

On GitHub, open this repository's **Security** tab and choose **Report a vulnerability**. Include the versions you use and the steps to reproduce the problem.

## What happens next

1. **Within 7 days:** the maintainer confirms the report, and says whether it is a vulnerability.
2. **Within 30 days:** a fix is ready, or the maintainer explains why it takes longer and what to do meanwhile. The fix is prepared in a private GitHub security advisory, with you invited to check it.
3. **On release:** the fix ships in a new patch version for PHP, Rust and Go together. The advisory is published, with a CVE when the problem is serious, and the release notes name it.

You are credited by name in the advisory and the release notes, unless you ask not to be. Please keep the problem private until the fix is released.

## Supported versions

| Version | Security fixes |
| --- | --- |
| Latest 0.3.x | Yes |
| Older versions | No. Update to the latest |

Before 1.0, only the latest release gets fixes. [CHANGELOG.md](CHANGELOG.md) lists what each version changes. How the package is built to be secure is in the [assurance case](docs/assurance-case.md).

## What to be careful of

- **A valid phone number is not a verified one.** The package says a number could belong to a country, not that it exists or that the person owns it. Send a code to check that.
- **The carrier is a hint.** People keep their number when they change carrier, so don't use it to decide anything that matters.
- **Phone data changes.** Countries add and change number ranges. Update the package, and with it Google's phone data, to keep up.

## Verifying a release

Each release is signed with [Sigstore](https://www.sigstore.dev/) by the release workflow, with no key stored anywhere. The signature says which commit and workflow run made the file. Check it with the [GitHub CLI](https://cli.github.com/):

- **Rust:** download the crate that crates.io serves, and check it:

  ```bash
  curl -sSfLO https://static.crates.io/crates/laravel-country-utils/laravel-country-utils-0.5.1.crate
  gh attestation verify laravel-country-utils-0.5.1.crate --repo outafrica/laravel-country-utils
  ```

- **PHP and Go:** Composer and Go install from the release's tag. Each GitHub release has the same files as `laravel-country-utils-<version>.tar.gz`. Check it, and compare it with what you installed:

  ```bash
  gh release download v0.5.1 --repo outafrica/laravel-country-utils --pattern '*.tar.gz'
  gh attestation verify laravel-country-utils-0.5.1.tar.gz --repo outafrica/laravel-country-utils
  ```

- **Tags:** from the first release after 0.2.0, the `v<version>` and `go/v<version>` tags are signed by the release workflow with [gitsign](https://github.com/sigstore/gitsign), so they show who made them and that they haven't moved. GitHub doesn't list them as verified, since it doesn't know Sigstore's certificates. Check one with gitsign itself, in a clone of the repository:

  ```bash
  git fetch --tags
  gitsign verify-tag --certificate-identity https://github.com/outafrica/laravel-country-utils/.github/workflows/release.yml@refs/heads/main \
    --certificate-oidc-issuer https://token.actions.githubusercontent.com v<version>
  ```

- **Go** also checks every module it downloads against the public [checksum database](https://sum.golang.org/) itself, so a changed tag is refused.

A valid signature comes from the workflow `.github/workflows/release.yml` on `main` in this repository.
