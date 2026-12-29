# Unreachable catch clause

Written by `composer docs` from `map/static-checks.php`.

Enable `symfony-catches/already-caught` with the [static checks preset](../../README.md#optional-static-checks)
or add this plugin to your analyzer configuration.

```toml
[analyzer]
plugins = ["symfony-catches"]
```

PHP enters the first matching `catch`. In this example `Throwable`
already handles every `RuntimeException`. Put the more specific clause
first if it needs different handling.

```php
try {
    run();
} catch (Throwable $e) {
    report($e);
} catch (RuntimeException $e) {
    recover($e);
}
```

Mago supplies the class and interface hierarchy. The check reports a
clause only if earlier catches of the same `try` cover every alternative.
On PHP 7 and later, the built-in `Throwable` covers even a marker
interface because every thrown object must implement `Throwable`.
The check skips unknown types, incomplete hierarchies and built-ins
that Mago marks as unavailable on the target PHP version. Mago can
also include newer parents on older targets. For example,
[`ParseError`](https://www.php.net/manual/en/class.parseerror.php)
extends `CompileError` only from PHP 7.3 onwards. On PHP 7.0 through
7.2, `Error` still covers `ParseError`. The check skips ambiguous
matches involving `Throwable` before PHP 7 or `Stringable` before PHP 8.
It does not try to infer what the body can throw.

The check misses some unreachable clauses. For example, it does not
report `catch (Throwable)` after `catch (Exception|Error)`. It also
misses a catch for a marker interface after `catch (Stringable)` on
PHP 8 when the marker interface itself does not extend `Stringable`.

Mago's own `dead-catch` overlaps with this check when both `check-throws`
and `check-dead-catch` are enabled in the analyzer.

See also PHPStan’s [`catch.alreadyCaught`](https://phpstan.org/error-identifiers/catch.alreadyCaught).
