"""Writes e2e/amounts.json: amounts and how each must be written, worked out with Python's decimal
module so that none of the three languages checks itself. Run: python3 e2e/amounts.py"""

import json
import random
from decimal import ROUND_HALF_UP, Decimal
from pathlib import Path


def expected(text, decimals):
    rounded = Decimal(text).quantize(Decimal(1).scaleb(-decimals), rounding=ROUND_HALF_UP)
    if rounded == 0:
        rounded = abs(rounded)
    return f'{rounded:,.{decimals}f}'


rng = random.Random(2026)
cases = []
for _ in range(400):
    whole = rng.choice([0, rng.randint(0, 999), rng.randint(0, 10**7), rng.randint(0, 10**15)])
    fraction = rng.choice(['', '5', '05', '005', '995', '0049', str(rng.randint(0, 10**6))])
    text = (rng.choice(['', '-']) + str(whole) + ('.' + fraction if fraction else ''))
    cases.append({'amount': text, 'decimals': rng.randint(0, 4)})
for _ in range(200):
    # Floats go through each language as a float, written the shortest way that reads back the same.
    value = round(rng.uniform(-1e6, 1e6), rng.randint(0, 6))
    cases.append({'amount': value, 'decimals': rng.randint(0, 4)})
for value in [0.1, 0.5, 1.005, 2.675, 1.45, 8.345, 1e-7, 123456789.125, 0.0]:
    for decimals in (0, 1, 2):
        cases.append({'amount': value, 'decimals': decimals})

for case in cases:
    text = repr(case['amount']) if isinstance(case['amount'], float) else case['amount']
    case['expected'] = expected(text, case['decimals'])

path = Path(__file__).with_name('amounts.json')
path.write_text(json.dumps(cases, indent=1) + '\n')
print(f'{len(cases)} amounts in {path}')
