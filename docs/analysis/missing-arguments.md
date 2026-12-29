# Missing generic arguments

Written by `composer docs` from `map/static-checks.php`.

Enable `symfony-generics/missing-arguments` with the [static checks preset](../../README.md#optional-static-checks)
or add this plugin to your analyzer configuration.

```toml
[analyzer]
plugins = ["symfony-generics"]
```

A bare `Collection` leaves its key and value types unspecified. Give the
type arguments in the PHPDoc for the parameter, return value or property.

```php
/**
 * @template K
 * @template V
 */
interface Collection {}

/** @param Collection<int, string> $items */
function consume(Collection $items): void {}
```

The check uses Mago's effective types, including inherited PHPDoc. A
template with a default can be omitted. A concrete type that supplies
arguments through `@extends` or `@implements` needs no further arguments
unless it declares required templates of its own. Include dependencies
in `[source].includes` so Mago can read their templates.

The check covers top-level types, including members of a union, in named
functions and class-like declarations. It skips PHP built-ins, unresolved
types, anonymous declarations and types nested inside other types. It
detects a missing argument list and leaves checks of a supplied list's
length and bounds to Mago.

See also PHPStan’s [`missingType.generics`](https://phpstan.org/error-identifiers/missingType.generics).
