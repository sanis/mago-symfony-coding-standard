# Mago Symfony coding standard

This package configures [Mago](https://mago.carthage.software)'s formatter
and linter for the [Symfony coding standard](https://symfony.com/doc/current/contributing/code/standards.html).
The extension adds lint rules and
[optional static checks](#optional-static-checks).

**It does not replace PHP-CS-Fixer yet.** Some of the rules in Symfony's set are
still covered only in part or not at all; the numbers are under
[Coverage](#coverage).

## Install

Needs PHP 8.3 or later and Mago 1.74.0 or a later 1.x release. Code written for
an older PHP version can still be checked: set `php-version` to it and run Mago
with PHP 8.3 or later. Composer refuses the package when the PHP version it
resolves for, `config.platform.php` if set and otherwise the one it runs on, is
below 8.3.

```sh
composer require --dev sanis/mago-symfony-coding-standard carthage-software/mago
```

Before 1.0, a minor release can add rules or change what a rule reports, so new
findings can appear after an update.

## Upgrading

Version 0.3.0 raises the [minimum Mago version](#install).

`mago format` now removes the trailing comma after the last argument of a
multiline call where earlier versions added one. To keep these commas, set
`trailing-comma-in-arguments = true` under `[formatter]` in your project's
`mago.toml`.

The formatter no longer adds parentheses around an assignment inside a condition.

Regenerate baselines that list `class-name` for a missing `Abstract` prefix.
The preset now reports it as `symfony/abstract_class_prefix` and exempts `*TestCase`.

The extension host is now called `symfony-coding-standard`, not `symfony`, the
name mago-symfony's README gives its own. If your `mago.toml` has an
`[extension-hosts.symfony]` table for this package, such as for an option,
rename it to `[extension-hosts.symfony-coding-standard]`. Otherwise:

- Without `config/companions/mago-symfony.toml`, Mago stops: the host has no
  command, or its command runs this package's extension a second time.
- With it, the table merges into mago-symfony's host, so its settings apply to
  mago-symfony. An option of this package set there is silently ignored, a
  command for this package's worker makes Mago stop, and `workers` above 1
  replaces mago-symfony's `workers = 1`, which causes false errors in
  `mago analyze`.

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
other rule Mago runs by default, except the two that report a format-ignore
marker with no effect. It also leaves off the extension's rules that Symfony's
own code often does not follow, and the one whose requirement is about Symfony's
own repository; [docs/symfony-page.md](docs/symfony-page.md) says which. Turn any
rule that is off back on in your own file.

The preset lets the formatter omit redundant parentheses in arithmetic and
bitwise expressions and turns off the extra blank line before dangling
comments.

The formatter leaves imports in their order: `symfony/ordered_imports` sorts
them, as PHP-CS-Fixer does, when `mago lint --fix` runs.

`symfony/declare_strict_types`, which removes `declare(strict_types=1)` as
`@Symfony:risky` does, is off too: it changes how scalar arguments are coerced.
To turn it on:

```toml
[linter.rules]
"symfony/declare_strict_types" = { enabled = true }
```

Symfony wants Yoda conditions. To write `$value === null` instead:

```toml
[linter.rules]
"symfony/yoda_style" = { enabled = false }
```

`extends` adds to lists and does not replace them, so switch off single rules
rather than the preset's `integrations`.

### PHP migration

To enable the extra lint rules from PHP-CS-Fixer's `@PHP8x1Migration` through
`@PHP8x5Migration`, including their risky sets, replace the `extends` line in
[Set up](#set-up) with this list. Keep the files in this order so the migration
preset can turn on `explicit-octal`.

```toml
extends = [
    "vendor/sanis/mago-symfony-coding-standard/config/mago.toml",
    "vendor/sanis/mago-symfony-coding-standard/config/php-migration.toml",
]
```

Keep `php-version` at the lowest version your project supports. Shared rules
keep Symfony's options. The migration preset leaves the formatter unchanged.

Check [the migration rules](docs/sets/php-migration.md) for PHP version
requirements, coverage and risks before applying fixes. Review changes to
`??` and `??=` even when you run `mago lint --fix` without `--potentially-unsafe`.

### PHPUnit migration

The PHPUnit migration rules are off by default. To enable them, extend both
files in your project's `mago.toml`.

```toml
extends = [
    "vendor/sanis/mago-symfony-coding-standard/config/mago.toml",
    "vendor/sanis/mago-symfony-coding-standard/config/phpunit-migration.toml",
]
```

The preset covers the assertion changes from `@PHPUnit9x1Migration:risky`,
the static data providers from
`@PHPUnit10x0Migration:risky` and `@PHPUnit11x0Migration:risky`, and Symfony's
conversion of annotations to attributes. The preset fixes the target
versions and has no `target` or `keep_annotations` option.

Even plain `mago lint --fix` replaces supported annotations with attributes.
These require PHPUnit 10 or later. Check the [PHPUnit migration rules](docs/sets/phpunit-migration.md)
for newer coverage attributes and omitted fixers. If your oldest supported
runner lacks an attribute the rule would emit, disable the rule or exclude
the paths that need annotations before applying fixes.

```toml
[linter.rules]
"symfony/php_unit_attributes" = { enabled = false }
# Or, to keep annotations only in src/Test/:
# "symfony/php_unit_attributes" = { enabled = true, exclude = ["src/Test/"] }
```

Assertion changes and static providers require `--potentially-unsafe`.
Run `mago lint --fix --potentially-unsafe` until it applies no more fixes.
Symfony's `test` prefix takes precedence over converting `@test` to `#[Test]`.
Attributes start fully qualified. A second pass shortens them where an
existing import allows it. Review overridden assertions and providers that
use `$this` before running the migrated suite.

### Optional static checks

These checks run in `vendor/bin/mago analyze`. They are outside the Symfony
standard, off by default and never apply fixes. To enable all six, extend both presets.

```toml
extends = [
    "vendor/sanis/mago-symfony-coding-standard/config/mago.toml",
    "vendor/sanis/mago-symfony-coding-standard/config/static-checks.toml",
]
```

To select individual plugins, omit `static-checks.toml` and add their
names to `[analyzer].plugins`. Each page gives the setting and limitations.

- [Invalid regular expressions](docs/analysis/invalid-pattern.md)
- [Discarded function results](docs/analysis/unused-result.md)
- [Missing generic arguments](docs/analysis/missing-arguments.md)
- [Unreachable catch clauses](docs/analysis/already-caught.md)
- [Invalid date text](docs/analysis/invalid-date.md)
- [Invalid constant arguments](docs/analysis/invalid-argument.md)

### Options

Set rule options as quoted strings in the worker's environment. An unknown
`SYMFONY_CS_` variable or an invalid value stops the worker at startup.

| Variable | Values | Default |
| --- | --- | --- |
| `SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED` | `"true"` or `"false"` | `"false"` |
| `SYMFONY_CS_HEADER_COMMENT_HEADER` | Header text without comment markers | Unset |
| `SYMFONY_CS_HEADER_COMMENT_VALIDATOR` | A regular expression with delimiters, matched against the text inside the comment | Unset |
| `SYMFONY_CS_HEADER_COMMENT_COMMENT_TYPE` | `"comment"` or `"PHPDoc"` | `"comment"` |
| `SYMFONY_CS_HEADER_COMMENT_LOCATION` | `"after_open"` or `"after_declare_strict"` | `"after_declare_strict"` |
| `SYMFONY_CS_HEADER_COMMENT_SEPARATE` | Blank lines on `"both"` sides, `"top"`, `"bottom"` or `"none"` | `"both"` |

Set `allow_mixed` to keep `@param mixed $value` when the parameter has no native
type. Removing the tag can trigger PHPStan's `missingType.parameter`.

To write a file header, supply the text and enable `symfony/header_comment`.
The rule handles files containing only a single `<?php` block, optionally
preceded by a shebang (`#!`).

TOML drops the first newline immediately after the opening `"""`. The example
keeps the blank line inside the header.

```toml
[extension-hosts.symfony-coding-standard.environment]
SYMFONY_CS_NO_SUPERFLUOUS_PHPDOC_TAGS_ALLOW_MIXED = "true"
SYMFONY_CS_HEADER_COMMENT_HEADER = """
This file is part of the Acme package.

(c) Acme Developers

For the full copyright and license information, please view the LICENSE
file that was distributed with this source code."""

[linter.rules]
"symfony/header_comment" = { enabled = true }
```

With missing or blank text the worker skips registration. If you enable the
rule anyway, Mago warns that no enabled extension registers it. A validator
can keep a matching header's extra lines even when the header moves across
`declare(strict_types=1);`. As in PHP-CS-Fixer, the first comment at the
chosen location can be replaced. Review the first run for unrelated comments.

Use `symfony/license_header` for a presence check alone. Leave it off when
`symfony/header_comment` writes your header.

## Run

```sh
vendor/bin/mago lint --fix      # repeat until it applies nothing
vendor/bin/mago format
```

Mago skips fixes that overlap, such as two on one docblock, so one run of
`lint --fix` may not be enough. Some fixes, such as replacing function aliases,
need `--potentially-unsafe`, as PHP-CS-Fixer's risky rules need `--allow-risky`.
`mago format` can also uncover something for `mago lint`, so repeat both commands
until `lint` reports nothing.

In CI:

```sh
vendor/bin/mago format --check
vendor/bin/mago lint --minimum-fail-level note
```

The `--minimum-fail-level note` flag makes CI fail on every lint finding.
By default, only errors fail the command.

If you enable the [optional static checks](#optional-static-checks), add
`vendor/bin/mago analyze --minimum-fail-level warning` to CI so analyzer
warnings also fail the build.

## Coverage

<!-- coverage:start, written by `composer docs` -->

PHP-CS-Fixer's `@Symfony` and `@Symfony:risky` sets resolve to 191 rules.

| Coverage | Rules |
| --- | --- |
| done | 175 (48 by the formatter alone, 5 by this extension then the formatter, 4 by built-in Mago rules, 118 by this extension) |
| partial | 12 (10 by the formatter alone, 1 by built-in Mago rules, 1 by this extension) |
| needs an extension rule | 1 (0 with nothing yet, 1 covered in part) |
| not possible | 3 |

Not run: 122 upstream cases written for PHP older than 8.1, 1 whose code PHP 8.5 cannot parse, and the upstream tests for `short_open_tag`, which would depend on the machine's `php.ini`.

Of the 49 requirements on Symfony's coding standard page: 8 done, 19 partial, 14 reported without a fix, 0 needing an extension rule (0 with nothing yet, 0 covered in part), 8 not possible.

Rule by rule: [docs/rules](docs/rules) and [docs/symfony-page.md](docs/symfony-page.md).

The optional [file header rule](docs/sets/header.md) uses the text you configure.

[php-migration](docs/sets/php-migration.md) adds 9 rules (7 done, 1 partial, 1 needs an extension rule).

[phpunit-migration](docs/sets/phpunit-migration.md) adds 4 rules (4 done, 5 omitted).

<!-- coverage:end -->

A rule counts as **done** when it fixes code and passes every upstream case
the harness runs with the selected options. The harness takes the expected
output from the upstream test or runs PHP-CS-Fixer with those options.
The [PHPUnit migration notes](docs/sets/phpunit-migration.md) explain where
the harness combines fixes or corrects upstream assertion names.

- For rules checked by lint alone, the fix must leave the expected code
  alone. The extension must produce that code byte for byte. A built-in fix
  can differ if PHP-CS-Fixer's rule leaves the result alone.
- For formatter rules, the harness formats both the input and the expected
  code. PHP-CS-Fixer's rule must leave both results alone. They can still
  differ, for example in where a comment ends up.
  The Notes column of each rule table counts these cases.
- Where a rule helps the formatter, the harness fixes both snippets before
  formatting. The rule must then report nothing and a second round must leave
  the result alone. If the rule never changes either pass and Mago alone needs
  a second pass, the harness checks that the third pass changes nothing.

The compatibility tests record each failing case and its cause. They fail
when a listed case starts to pass.

## Limitations

Seen when the preset runs over Symfony's own components:

- The formatter puts parentheses around a `return` expression written over
  several lines and around some nested operations such as the multiplication
  in `$a + ($b * 2)`.
- It can move a block comment after the last parameter of a signature.
  A line comment after the last parameter stays on that line, with a comma
  before it.
- It may break a call over more lines than you wrote. Symfony's
  [`trailing_comma_in_multiline` rule](docs/rules/arrays.md) leaves trailing
  commas in calls alone. See [Upgrading](#upgrading) for how to keep them
  with Mago.

Elsewhere:

- Mago 1.74.0 adds a second pair of parentheses around an assignment used
  directly as an object or array. For example, `($a = f())->b` becomes
  `(($a = f()))->b`. This leaves the behaviour unchanged. To avoid the extra
  pair, set `parentheses-around-assignment-operand = true` under `[formatter]`
  in your project's `mago.toml`.
- Mago 1.74.0 preserves a comment already aligned with the closing brace
  before `else`. If a comment before `} else` or `} elseif` is indented with
  the preceding statement, Mago can leave it there. PHP-CS-Fixer aligns it
  with the closing brace.
- With several line comments before a lone `;` or a run of block comments after
  a constructor call, Mago 1.74.0 can need another `mago format` before
  `format --check` passes.
- With `--potentially-unsafe`, fixes can change what code does: the rules that
  rewrite function calls do not know the functions and constants a namespace
  declares in other files, and `symfony/modern_serialization_methods` renames
  `__sleep` without changing what it returns, though `__serialize` has to return
  the data. One fix without that flag shares the first risk: the `shell_exec()`
  that `symfony/backtick_to_shell_exec` writes reaches a `shell_exec` that the
  namespace declares in another file.
- As PHP-CS-Fixer, `pow((int) $a, 2)` becomes `(int) $a** 2` and `is_null($a).'x'`
  becomes `null === $a.'x'`, and both then give another result. With a comparison
  after it, as in `is_null($a).'x' === '1'`, the second does not parse.
- As PHP-CS-Fixer, `strlen($a) === 0` becomes `$a === ''` and `strlen($a) > 0`
  becomes `$a !== ''`, which give another result where `$a` is `null`, `false`
  or an object whose string is empty.
- As PHP-CS-Fixer, `$s[0] = $s[0] . $a` becomes `$s[0] .= $a`, a fatal error
  where `$s` is a string; `\M_PI` is written even where the namespace declares its
  own `M_PI`; and `foo() ? foo() : $a` becomes `foo() ?: $a`, which calls `foo()`
  once. These need `--potentially-unsafe`.
- Unlike PHP-CS-Fixer, the rules write no unqualified function or constant name
  that a declaration or an import in the same file would take over, and they add
  parentheses or leave a call alone where another operator would split what they
  write.
- As PHP-CS-Fixer, `sprintf($a)` becomes `$a`, which differs where `$a` holds a
  `%`, `sprintf(1)` becomes the number `1`, and a function that takes its
  argument by reference now gets the variable itself.
- As PHP-CS-Fixer, `symfony/non_printable_character` removes a zero-width
  character from a variable name, so the code then uses another variable. This
  needs `--potentially-unsafe`.
- As PHP-CS-Fixer, an `fopen()` mode that names two ways to open a file is
  sorted like any other: `rc` becomes `cr`, which opens the file differently.
- With `--potentially-unsafe`, `symfony/php_unit_test_annotation` renames test
  methods, abstract ones included, as PHP-CS-Fixer: a subclass that implements
  one under the old name without a docblock then no longer does.
- The [Symfony rules](docs/rules) and [PHP migration rules](docs/sets/php-migration.md)
  list which rules need a newer `php-version`.
- The extension's worker uses up to 1 GB for very large files. Mago ends the
  run when a single file exceeds the host's request timeout. Exclude very
  large generated files or raise `request-timeout-ms` (default `30000`) under
  `[extension-hosts.symfony-coding-standard]`.

Six built-in rules stay off because their fixes damage code:

- `no-is-null` adds no parentheses where a following `->` or `[` needs them, so
  `is_null($a)->p` becomes `null === $a->p`.
- `braced-string-interpolation` rewrites `"$name"`.
- `no-redundant-else` moves the `else` out of a loop or `if` whose body is the
  whole `if`, written without braces.
- `no-protected-in-final`, with `--potentially-unsafe`, can cause a fatal error
  when a used trait declares the same property.
- `use-compound-assignment`, with `--potentially-unsafe`, can cause one on string
  offsets, and runs `$a[$i++]` once instead of twice.
- `prefer-self-return-type`, with `--potentially-unsafe`, can cause a fatal error
  when a closure is rebound.

## Symfony applications

The optional `symfony-app` preset checks an application against
[Symfony's best practices](https://symfony.com/doc/current/best_practices.html)
and its directory structure. It is off unless you extend it, and it is not for
libraries or bundles.

```toml
extends = [
    "vendor/sanis/mago-symfony-coding-standard/config/mago.toml",
    "vendor/sanis/mago-symfony-coding-standard/config/symfony-app.toml",
]

php-version = "8.2"

[source]
paths = ["src", "tests"]
includes = ["vendor"]
```

It does not need the first line. Without it, Mago's own default lint rules run
alongside this preset's.

The checks are split over four commands:

```sh
vendor/bin/mago lint --minimum-fail-level note
vendor/bin/mago guard
vendor/bin/mago twig:lint templates --minimum-fail-level note
vendor/bin/symfony-project-check
```

Mago's default Twig rules run alongside the two the preset enables. The last
command is described [below](#project-files).

`mago guard` warns that structural checks were skipped. That is expected: the
preset holds only dependency restrictions.

**Checked**, in part for most of them:

- `mago lint`: controllers extend `AbstractController`, take no services from
  `$this->container` and build no forms; routing, security, caching and Doctrine
  mapping are attributes; form types add no buttons and put no constraints on
  mapped fields; the application has no bundle; template names and variables are
  snake_case; translations use keys; functional tests write their URLs out. In
  `Command`, `DataFixtures`, `EventSubscriber`, `Form`, `Repository`, `Security`
  and `Twig`, a class named like the directory's kind is one (in `Command`, one
  with `__invoke` or `execute`; in `Repository`, it only must not be empty).
  Form types, repositories, voters, fixtures, commands, subscribers and Twig
  extensions have a name that says which they are.
  Those names are the convention of MakerBundle and Symfony Demo, not a
  statement of the best practices page; `symfony-app/class-name-suffix` can be
  switched off as shown below.
- `mago guard`: controllers, commands, entities, repositories, form types,
  event subscribers, voters, fixtures, migrations and Twig extensions live in
  their own directory. A class that uses `AbstractController` may also live in
  `Twig`, as Live Components do.
- `mago twig:lint`: the variables templates set are snake_case.

**Not checked** by these: YAML and translation files, template file names, and
whether a file or directory exists. `symfony-project-check` reads those.
[docs/symfony-best-practices.md](docs/symfony-best-practices.md) has every
section of the page and every directory, with what is checked and why not.

The `symfony-app/*-class` rules only report a class that has no parent, and
where an interface or attribute would do, none of those either. A project's own
base classes therefore never set them off.

`symfony-app/class-name-suffix` goes by what a class declares: its direct parent,
`#[AsCommand]` on the class and on none of its methods, or
`EventSubscriberInterface` in `EventSubscriber`.
It leaves abstract classes and Symfony UX autocomplete fields alone. A base class
of your own that is not abstract and extends `AbstractType` or another of those
parents needs the suffix too.

### Project files

```sh
vendor/bin/symfony-project-check [--skip=<check>]... [<path>]
```

It reads the files of the application in the current directory, or in `<path>`.
It does not boot the application, run its code or change anything, and it needs
no `mago.toml`.

| Check | Reports |
| --- | --- |
| `layout` | a missing `bin/console`, `config/`, `public/index.php` or `src/Kernel.php` |
| `template-name` | names under `templates/` that are not snake_case |
| `translation-format` | translation files that are not XLIFF; note: names without a locale, which Symfony does not load |
| `service-autowiring` | resources of `src/` classes in `config/services.yaml` that leave `autowire` or `autoconfigure` unset while `_defaults` does not turn it on |
| `public-service` | note: `public: true` services |
| `parameter-prefix` | note: parameter names without any prefix; any dotted name is accepted |
| `single-firewall` | note: more than one firewall, not counting `dev` and those with `security: false` |
| `password-hasher` | a password hasher other than `auto` |
| `route-attribute` | YAML routes to controllers of the application |
| `doctrine-attribute` | Doctrine mappings of the application that are not attributes |

Of the configuration, only the YAML that applies in production is read: not what
a file imports, and not the files and `when@` sections of other environments.

A problem makes it exit with 1. A note is advice and does not. It exits with 2
when it cannot run: outside a Symfony application, or on a file or directory it
cannot read.
`--skip` switches a check off and may be repeated.

### Change or drop a rule

Switch off a lint rule, or leave paths out of it, in your `mago.toml`:

```toml
[linter.rules]
"symfony-app/translation-key" = { enabled = false }
"symfony-app/class-name-suffix" = { enabled = false }
"symfony-app/controller-base-class" = { exclude = ["src/Api/"] }
```

A `mago guard` rule cannot be changed or removed once it is inherited, because
`extends` adds to lists. Instead of `config/symfony-app.toml`, extend
`config/symfony-app/lint.toml` and the files of
`config/symfony-app/structure/` you want, and write your own rule for the one
you leave out. With controllers in `Http` instead of `Controller`, leave out
`structure/controller.toml` and add:

```toml
[[guard.perimeter.restrictions]]
dependency = "Symfony\\Bundle\\FrameworkBundle\\Controller\\AbstractController"
allow-from = ["**\\Http\\**", "**\\Twig\\**", "**\\Tests\\**"]
```

A restriction reports every use of the class from elsewhere, its `use` line and
type hints included, not only `extends`.

The preset works with any root namespace, `App` or `Acme\Blog`: a pattern such as
`**\Controller\**` matches the directory under all of them, and the lint rules
look for the directory's name in the namespace. Those about what a directory
holds go by the first default directory named there: `App\Twig\Components\Form`
is `Twig`, so a `*Type` in `App\Security\Form` is not checked. The controller
rules do not: a `*Controller` counts as one wherever the namespace names
`Controller`. To hold controllers to one root, write
`allow-from = ["Acme\\Controller\\**"]` in a rule of your own.

## Companion extensions

Two extensions of [FriendsOfMago](https://github.com/FriendsOfMago) run beside
the coding standard, each in its own host:

- [mago-symfony](https://github.com/FriendsOfMago/mago-symfony) analyzes the
  container, the console and configuration, for Symfony 6.4 and 7. It has no
  lint rules.
- [mago-phpunit](https://github.com/FriendsOfMago/mago-phpunit) adds PHPUnit
  types and lint rules, for PHPUnit 10.5 to 13.

Install the ones you want and extend a file for each:

```sh
composer require --dev friendsofmago/mago-symfony friendsofmago/mago-phpunit
```

```toml
extends = [
    "vendor/sanis/mago-symfony-coding-standard/config/mago.toml",
    "vendor/sanis/mago-symfony-coding-standard/config/companions/mago-symfony.toml",
    "vendor/sanis/mago-symfony-coding-standard/config/companions/mago-phpunit.toml",
]

php-version = "8.3"

[source]
paths = ["src", "tests"]
includes = ["vendor"]
```

```sh
vendor/bin/mago extension validate   # Validated 3 extension(s) from 3 host(s)
vendor/bin/mago lint --minimum-fail-level note
vendor/bin/mago analyze
```

`mago lint` still reports only the Symfony standard, because
`companions/mago-phpunit.toml` switches off the rules mago-phpunit has on by
default:

| Rule | Why it is off |
| --- | --- |
| `phpunit/use-specific-assertions` | `symfony/php_unit_construct` covers the calls PHP-CS-Fixer covers, with the constant as the first argument |
| `phpunit/assertion-style-static` | it rewrites `$this->assertSame()`, which Symfony's tests use, to `static::` |
| `phpunit/strict-assertions` | `php_unit_strict` is not in `@Symfony` |

With the [PHPUnit migration preset](#phpunit-migration), leave
`phpunit/prefer-test-attribute` off. It would undo Symfony's choice of the
`test` prefix. The analyzer's `phpunit/assert-same-count` can report the
same call that `symfony/php_unit_dedicate_assert` fixes. The report clears
after the fix.

Each file sets up the host that its package's README describes, so a block of
that README that you already have merges with it. Extending the file of a
package that is not installed stops Mago with an error.

mago-symfony's options go into the environment of its host:

```toml
[extension-hosts.symfony.environment]
MAGO_SYMFONY_CONTAINER_XML = "var/cache/dev/App_KernelDevDebugContainer.xml"
```

## Development

```sh
composer install
composer check                  # formatting, lint, PHPStan and all tests
composer compat -- phpdoc_order # the harness for some rules, or all without a name
composer docs                   # rewrite docs/ and the numbers above
composer stress -- --against main cast_spaces # some rules, or all without a name
```

The harness needs PHP 8.5 and PHP-CS-Fixer installed from source, which
`composer install` does. `composer compat` selects the preset for each fixer
by name, so you can check Symfony and migration rules in the same run.

`composer stress` is for a change that must change nothing, such as a
refactoring. It runs the same inputs through the extension at a git ref and in
the working copy, prints the differences and exits with 1 if there are any. It
compares the two and judges neither, so it does not find mistakes that both
have, and a difference that none of its inputs reaches does not show.

To port a rule:

1. Add `src/Rule/<Name>Rule.php`. The extension finds it by itself. Its code is
   `symfony/` followed by the PHP-CS-Fixer rule name. A rule that extends
   `Syntax\AbstractCodeRule` implements `changes()`, which reads the tokens, or
   `apply()`, which changes them. For a migration rule, extend
   `Syntax\AbstractTokenRule` or `Syntax\AbstractFunctionCallRule` and implement
   `OptInRuleInterface` so the rule stays off by default.
2. Change the entry to `Entry::extension(...)` in `map/fixers/<group>.php` for
   Symfony or `map/sets/<preset>.php` for a rule the preset adds.
   Use `Entry::finishedBy('symfony/…')` if the formatter does part of the work.
   Enable migration rules in `config/<preset>.toml`. If the rule replaces
   a built-in Mago rule, switch that one off in the preset that enabled it
   (`config/mago.toml` for Symfony).
3. Run `composer compat -- --update <fixer>`, then replace each `TODO` in its
   list of known failures with the cause.
4. Run `composer docs`.

If its fixes overlap with another rule's and the order matters, set its
priority in [FixerPriority](src/FixerPriority.php). Start with PHP-CS-Fixer's
priority and check the result across repeated passes.

Rules of different groups can still meet in the generated numbers in this
README, in that list, in shared code such as `src/Syntax/` and `src/Imports/`,
in `config/mago.toml` and in `map/symfony-page.php`. On a conflict in the
numbers, take either side and run `composer docs`; in the other files, keep both
sides' changes.

## License

[MIT](LICENSE). Ported code keeps its notice in
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
