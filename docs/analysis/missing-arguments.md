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

The check uses Mago's effective types, including inherited PHPDoc.
You can omit a template argument with a default except for
`ReflectionClass` and `ReflectionEnum`. Like PHPStan, the check requires
explicit arguments for both even though Mago supplies defaults.

A concrete type that supplies arguments through `@extends` or
`@implements` needs no further arguments unless it declares required
templates of its own. Include dependencies in `[source].includes` so
Mago can read their templates.

The check follows unions, intersections and nested types such as
`list<Collection>` and `Countable&Collection`. It reports each missing
argument list once per generic type and parameter, return type or property.
Receiver types such as `$this` and `static` carry their type arguments.
In a generic `Box`, `Wrapper<$this>` therefore needs no further arguments,
while `Wrapper<Box>` leaves the arguments of `Box` unspecified. The
check still visits parameters and intersections of receiver types.

For functions and methods, the check skips types declared in
`@param-out` and `@param-closure-this`. For properties, it checks the
property type but skips the type of an explicit `set` hook parameter.
It skips unresolved types and anonymous declarations.

Selected built-ins also need arguments, for example
`ArrayObject<int, string>`, `ArrayIterator<int, string>` and
`SplObjectStorage<object, string>`.

The check covers built-ins from PHP 5.3 onwards when available on the
target version. It skips `Iterator`, `IteratorAggregate`, `Traversable`,
`Generator` and classes from separately installed extensions.
Mago checks the length and bounds of supplied argument lists.

See also PHPStan’s [`missingType.generics`](https://phpstan.org/error-identifiers/missingType.generics).
