# Cases all three languages share

The PHP, Go and Rust tests each read these files, so the three give the same answers.

- `amounts.json`: amounts and how `Money` writes them. `amounts.py` works them out with Python's
  `decimal` module, so none of the three languages checks itself. Run `python3 e2e/amounts.py` after
  changing it.
- `phones.json`: every country's example numbers, and numbers that show the mobile checks, such
  as Safaricom's 0180 to 0184 and a landline, from Google's libphonenumber for PHP.
  `.github/update-phone-data.sh` writes it again with the phone data; look at what changed.
- `continents.json`: the continents and regions, the countries of some of them, names that aren't
  one, and the places M49 doesn't list on its own, from the UN's M49 table.

All three languages read the same release of Google's phone data, in `data/phone/`, so nothing may
differ.
