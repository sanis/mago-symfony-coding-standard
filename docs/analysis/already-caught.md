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
An earlier `catch (Throwable)` covers even a marker interface because
any thrown object must implement `Throwable`. The check skips a clause
with an unknown type or incomplete hierarchy. It does not try to infer
what the body can throw.

Mago's own `dead-catch` overlaps with this check when both `check-throws`
and `check-dead-catch` are enabled in the analyzer.

See also PHPStan’s [`catch.alreadyCaught`](https://phpstan.org/error-identifiers/catch.alreadyCaught).
