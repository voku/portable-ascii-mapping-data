# portable-ascii-mapping-data

The Unicode transliteration banks (`x000` … `x1f1`) for
[`voku/portable-ascii`](https://github.com/voku/portable-ascii) (`ASCII::to_transliterate()`),
as a separate package so that applications that do not need them can leave them out.

PHP >= 7.1, no extensions or other dependencies.

```php
$bank = \Voku\PortableAsciiMappingData\BankMap::load('x020'); // [0 => ' ', 1 => ' ', ...]
```

Each bank maps the 256 code points `U+xx00` … `U+xxFF` to ASCII. The files in `data/` are
plain PHP array literals, so with OPcache loading them costs no CPU. A valid bank without
data returns `[]`, a malformed identifier throws an `InvalidArgumentException`, and a
damaged installation (missing data file) throws a `RuntimeException`. A caller's changes to
a returned array do not affect later loads.

## Leaving the banks out

portable-ascii requires this package, so a normal installation always contains it. An
application that has the `intl` extension, or does not use `ASCII::to_transliterate()`, can
drop it in its root `composer.json`:

```json
{
    "replace": {
        "voku/portable-ascii-mapping-data": "*"
    }
}
```

Without this package, `ASCII::to_transliterate()` uses intl's `Transliterator` for the
characters the banks would have handled, and replaces anything left with `$unknown` (`'?'`
by default; without `intl`, every non-ASCII character that has no other mapping). The output
is different but reasonable; it is not identical to the bank tables. `ASCII::to_ascii()`,
`to_slugify()` and the language maps are not affected: they live in portable-ascii itself.

## Updating the data

The bank files are their own source. Edit `data/xNNN.php`, then:

```sh
composer install
php build/generate.php   # rewrites the banks as minified literals
composer check-data      # fails if a bank is not in generated form
composer test            # exact key/value/order contract
```

A change to a bank changes `tests/fixtures/*.json` on purpose; update them in the same
review. `PROVENANCE.json` records where the banks came from.

CI tests PHP 7.1, 7.4, 8.4 and 8.5, the exact arrays, mutation isolation, the missing-file
guard and the exported archive. `build/`, `tests/` and CI files are not part of the
Composer package.
