# Cases all three languages share

The PHP, Go and Rust tests each read these files, so the three give the same answers.

- `amounts.json`: amounts and how `Money` writes them. `amounts.py` works them out with Python's
  `decimal` module, so none of the three languages checks itself. Run `python3 e2e/amounts.py` after
  changing it.
- `phones.json`: every country's example numbers, from Google's libphonenumber for PHP, the
  reference port. Run `php e2e/phones.php` after `composer update` brings new phone data, and look at
  what changed.

The Go and Rust ports of libphonenumber copy Google's phone data later than the PHP port, so a few
countries' numbers come out differently there for a while. Their tests list those countries, and
the reason, near the top. Nothing else may differ.
