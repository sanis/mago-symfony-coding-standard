# Mago Symfony coding standard

The [Symfony coding standard](https://symfony.com/doc/current/contributing/code/standards.html)
for [Mago](https://mago.carthage.software): a formatter and linter configuration,
and an extension with the rules Mago does not have.

**It does not replace PHP-CS-Fixer yet.** Most of the rules in Symfony's set are
covered only in part or not at all; the numbers are under [Coverage](#coverage).

## Install

Needs PHP 8.1 or later and Mago 1.69.1 or a later 1.x release. The package is
not on Packagist yet:

```sh
composer config repositories.mago-symfony vcs https://github.com/sanis/mago-symfony-coding-standard
composer require --dev "sanis/mago-symfony-coding-standard:dev-main" carthage-software/mago
```

## Set up

Create `mago.toml` next to your `composer.json`:

```toml
extends = "vendor/sanis/mago-symfony-coding-standard/config/mago.toml"

# The lowest PHP version your project supports.
php-version = "8.2"

[source]
paths = ["src", "tests"]
includes = ["vendor"]
```

The preset sets up the formatter, loads the extension and turns on the lint
rules that stand for something in the Symfony standard. It switches off every
other rule Mago runs by default. Turn any of them back on in your own file.

Symfony wants Yoda conditions. To write `$value === null` instead:

```toml
[linter.rules]
yoda-conditions = { enabled = false }
```

`extends` adds to lists and does not replace them, so switch off single rules
rather than the preset's `integrations`.

## Run

```sh
vendor/bin/mago lint --fix      # repeat until it applies nothing
vendor/bin/mago format
```

Mago skips fixes that overlap, such as two on one docblock, so one run of
`lint --fix` may not be enough. Some fixes, such as replacing function aliases,
need `--potentially-unsafe`, as PHP-CS-Fixer's risky rules need `--allow-risky`.

In CI:

```sh
vendor/bin/mago format --check
vendor/bin/mago lint --minimum-fail-level note
```

The `--minimum-fail-level note` flag is what makes CI fail on everything the
preset reports; without it, only issues of level `error` do.

## Coverage

<!-- coverage:start, written by `composer docs` -->

PHP-CS-Fixer's `@Symfony` and `@Symfony:risky` sets resolve to 189 rules.

| Coverage | Rules |
| --- | --- |
| done | 53 (36 by the formatter, 3 by built-in Mago rules, 14 by this extension) |
| partial | 31 (28 by the formatter, 3 by built-in Mago rules) |
| needs an extension rule | 102 (73 with nothing yet, 29 covered in part) |
| not possible | 3 |

Not run: 122 upstream cases written for PHP older than 8.1, 1 whose code PHP 8.5 cannot parse, and the upstream tests for `short_open_tag`, which would depend on the machine's `php.ini`.

Of the 49 requirements on Symfony's coding standard page: 3 done, 9 partial, 9 reported without a fix, 20 needing an extension rule (17 with nothing yet, 3 covered in part), 8 not possible.

Rule by rule: [docs/rules](docs/rules) and [docs/symfony-page.md](docs/symfony-page.md).

<!-- coverage:end -->

A rule counts as **done** only when PHP-CS-Fixer's own test cases, run with
Symfony's options, come out as PHP-CS-Fixer writes them:

- A lint fix has to give exactly the expected code, and leave that code alone.
- The formatter lays out a whole file, so a small test snippet can hardly match
  byte for byte. A formatter case passes when the input and the expected code
  format to the same result and PHP-CS-Fixer's rule finds nothing to change in
  it. This is weaker than an exact match.

Every case that does not pass is listed with its cause in
[tests/Compatibility/known-failures](tests/Compatibility/known-failures), and
the tests fail when a listed case starts to pass.

## Limitations

Seen when the preset runs over Symfony's own components:

- The formatter puts parentheses around a `return` expression written over
  several lines, around assignments in conditions, and to show precedence.
- It moves some comments: between imports, before `else`, and after the last
  parameter of a signature.
- It may break a call over more lines than you wrote.

Elsewhere:

- `mago format` drops a final `?>` that ends a `use`, `namespace` or `const`
  declaration without `;`, and adds no `;`, which leaves invalid code.
- With `--potentially-unsafe`, fixes can change what code does:
  `no-alias-function` and `str-contains` or `str-starts-with` also rewrite calls
  to a namespace's own function of that name, `str-starts-with` rewrites
  `strpos() == 0`, and `prefer-self` replaces the class name inside closures
  (`A::class`, `A::X`, `new A()`, `A::f()`) even where they may be rebound.
- `yoda-conditions` also swaps comparisons with arrays and function calls that
  PHP-CS-Fixer leaves, so the plain fix can change behaviour when the call
  changes the other side, as in `$a[0] === f($a)`. It misses comparisons such as
  `foo() === 1`.
- `no-redundant-use` removes an import and leaves the blank lines around it.
- The naming rules report abstract `*TestCase` classes, which Symfony exempts
  from the `Abstract` prefix.
- Some rules need a newer `php-version`; [docs/rules](docs/rules) says which.

Nine built-in rules stay off because their fixes damage code:

- `no-is-null` can drop parentheses the code needs.
- `braced-string-interpolation` rewrites `"$name"`.
- `no-redundant-string-concat` joins strings split over lines.
- `no-protected-in-final` can cause a fatal error when a used trait declares the
  same property.
- `use-compound-assignment` can cause one on string offsets, and runs `$a[$i++]`
  once instead of twice.
- `no-redundant-else` moves a function or class declared in the `else` up a
  level, where PHP declares it before the condition is checked.
- `prefer-self-return-type` can cause a fatal error when a closure is rebound.
- `use-specific-assertions` rewrites a test class's own `assertSame()` and drops
  assertion messages.
- `no-short-opening-tag` turns `<?echo` into `<?phpecho`, which does not run.

## Companion extensions

- [FriendsOfMago/mago-symfony](https://github.com/FriendsOfMago/mago-symfony)
  adds static analysis for the container, console and configuration. It has no
  style rules.
- [FriendsOfMago/mago-phpunit](https://github.com/FriendsOfMago/mago-phpunit)
  adds PHPUnit types and lint rules. Its `strict-assertions` and
  `assertion-style` rules are not part of Symfony's standard.

## Development

```sh
composer install
composer check                  # formatting, lint, PHPStan and all tests
composer compat -- phpdoc_order # the harness for some rules, or all without a name
composer docs                   # rewrite docs/ and the numbers above
```

The harness needs PHP 8.5 and PHP-CS-Fixer installed from source, which
`composer install` does.

To port a rule:

1. Add `src/Rule/<Name>Rule.php`. The extension finds it by itself. Its code is
   `symfony/` followed by the PHP-CS-Fixer rule name.
2. In `map/fixers/<group>.php`, change the entry to `Entry::extension(...)`.
3. Run `composer compat -- --update <fixer>`, then replace each `TODO` in its
   list of known failures with the cause.
4. Run `composer docs`.

Rules of different groups share no file, apart from the generated numbers in
this README. On a conflict there, take either side and run `composer docs`.

## License

[MIT](LICENSE). Ported code keeps its notice in
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
