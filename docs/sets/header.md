# Rules: header

Written by `composer docs` from `map/sets/header.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them pass the [compatibility checks](../../README.md#coverage). "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Example options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `header_comment` | `{"header":"This file is part of the package.\n\nSee LICENSE for details."}` | done | this extension | 32 of 32 |  | The harness uses a sample header. Set your own text and enable the rule. Unlike PHP-CS-Fixer, an empty header disables registration instead of removing comments. |
