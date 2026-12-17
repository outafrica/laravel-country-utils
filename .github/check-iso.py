"""Checks data/countries.json against ISO 3166-1 and ISO 4217, and says what changed.

ISO 4217 comes from SIX, which keeps the standard's list. ISO 3166-1 comes from Debian's
iso-codes, because ISO sells its own copy. Give two paths to check saved copies instead:

    python3 -I .github/check-iso.py [iso_3166-1.json list-one.xml]
"""

import json
import sys
import unicodedata
import urllib.request
import xml.etree.ElementTree as ET
from pathlib import Path

ISO_3166 = 'https://salsa.debian.org/iso-codes-team/iso-codes/-/raw/main/data/iso_3166-1.json'
ISO_4217 = 'https://www.six-group.com/dam/download/financial-information/data-center/iso-currrency/lists/list-one.xml'

# Codes the list has though ISO 3166-1 doesn't assign them, because phone numbers come from them.
NOT_ISO = {'AC': 'ASC', 'TA': 'TAA', 'XK': 'XKX'}
# Places ISO 3166-1 has that have no phone numbers of their own, so the list leaves them out.
LEFT_OUT = {'AQ', 'BV', 'GS', 'HM', 'PN', 'TF', 'UM'}


def fetch(url: str) -> bytes:
    request = urllib.request.Request(url, headers={'User-Agent': 'laravel-country-utils iso check'})
    with urllib.request.urlopen(request, timeout=60) as response:
        return response.read()


def plain(text: str) -> str:
    return ''.join(c for c in unicodedata.normalize('NFKD', text.upper()) if c.isalnum())


def main() -> int:
    if len(sys.argv) == 3:
        iso3166, iso4217 = Path(sys.argv[1]).read_bytes(), Path(sys.argv[2]).read_bytes()
    else:
        iso3166, iso4217 = fetch(ISO_3166), fetch(ISO_4217)

    territories = {c['alpha_2']: c for c in json.loads(iso3166)['3166-1']}
    currencies: dict[str, tuple[str, str]] = {}
    by_place: dict[str, set[str]] = {}
    root = ET.fromstring(iso4217)
    for entry in root.iter('CcyNtry'):
        code = entry.findtext('Ccy')
        if code:
            currencies[code] = ((entry.findtext('CcyNm') or '').strip(), entry.findtext('CcyMnrUnts') or '')
            by_place.setdefault(plain(entry.findtext('CtryNm') or ''), set()).add(code)

    countries = json.loads((Path(__file__).parent.parent / 'data/countries.json').read_text())
    problems = []
    listed = {c['iso2'] for c in countries}

    for country in countries:
        iso2, iso3, code = country['iso2'], country['iso3'], country['currency_code']
        if iso2 in NOT_ISO:
            if iso3 != NOT_ISO[iso2]:
                problems.append(f'{iso2}: alpha-3 is {iso3}, not {NOT_ISO[iso2]}')
            if iso2 in territories:
                problems.append(f'{iso2}: ISO 3166-1 now assigns it; move it out of NOT_ISO')
        elif iso2 not in territories:
            problems.append(f'{iso2}: ISO 3166-1 no longer has it')
        elif territories[iso2]['alpha_3'] != iso3:
            problems.append(f"{iso2}: alpha-3 is {iso3}, ISO 3166-1 says {territories[iso2]['alpha_3']}")

        if code not in currencies:
            problems.append(f'{iso2}: ISO 4217 no longer has {code}')
            continue
        name, units = currencies[code]
        if country['currency_name'] != name:
            problems.append(f"{iso2}: {code} is called {country['currency_name']!r}, ISO 4217 says {name!r}")
        if str(country['currency_decimals']) != units:
            problems.append(f"{iso2}: {code} has {country['currency_decimals']} decimals, ISO 4217 says {units}")
        place = territories.get(iso2, {})
        for label in (place.get('name'), place.get('official_name'), place.get('common_name')):
            used = by_place.get(plain(label or ''))
            if used:
                if code not in used:
                    problems.append(f"{iso2}: uses {code}, ISO 4217 lists {', '.join(sorted(used))} for {label}")
                break

    for iso2 in sorted(set(territories) - listed - LEFT_OUT):
        problems.append(f"{iso2}: ISO 3166-1 has {territories[iso2]['name']}, the list doesn't")

    published = root.get('Pblshd', 'an unknown date')
    if problems:
        print(f'The list differs from ISO 3166-1 and ISO 4217 (published {published}):')
        print('\n'.join(f'- {problem}' for problem in problems))
        return 1
    print(f'{len(countries)} countries match ISO 3166-1 and ISO 4217 (published {published}).')
    return 0


if __name__ == '__main__':
    sys.exit(main())
