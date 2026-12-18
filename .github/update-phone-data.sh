#!/usr/bin/env bash
# Brings Google's phone data, as giggsey/libphonenumber-for-php ships it, to PHP, Go and Rust.
#
#   .github/update-phone-data.sh            the release composer.json asks for
#   .github/update-phone-data.sh 9.0.46     move to that release
#
# Then look at what changed in e2e/phones.json, run the tests in all three languages, and commit
# everything it changed. Needs PHP, Composer and Go.
set -euo pipefail
cd "$(dirname "$0")/.."

if [ $# -gt 0 ]; then
    composer require --no-update "giggsey/libphonenumber-for-php:^$1"
fi
wanted=$(php -r 'echo ltrim(json_decode(file_get_contents("composer.json"), true)["require"]["giggsey/libphonenumber-for-php"], "^");')
composer update --no-interaction --no-progress --with-all-dependencies
installed=$(composer show giggsey/libphonenumber-for-php --format=json | php -r 'echo ltrim(json_decode(stream_get_contents(STDIN), true)["versions"][0], "v");')
if [ "$installed" != "$wanted" ]; then
    echo "composer installed giggsey/libphonenumber-for-php $installed, not $wanted: run with $installed" >&2
    exit 1
fi

php .github/phone-data.php
for name in PhoneNumberMetadata.xml carriers.txt VERSION LICENSE; do
    cp "data/phone/$name" "rust/phone/$name"
done
for name in carriers.txt VERSION LICENSE; do
    cp "data/phone/$name" "go/phone/$name"
done
(cd go && go run ./internal/phonenumbers/cmd/builddata ../data/phone)
php e2e/phones.php
