# Rules: classes

Written by `composer docs` from `map/fixers/classes.php` and the harness results.

"Cases" counts the upstream cases in which the code has to change, and how
many of them come out exactly. "Damaged" counts cases in which code that
was already right is changed or reported, or code that parsed no longer
does.

| PHP-CS-Fixer rule | Symfony's options | Coverage | Done by | Cases | Damaged | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| `class_attributes_separation` | `{"elements":{"method":"one"}}` | partial | formatter | 34 of 41 |  |  |
| `class_definition` | `{"single_line":true}` | partial | formatter | 76 of 93 | 3 |  |
| `modern_serialization_methods` |  | done | this extension, needs `--potentially-unsafe` | 3 of 3 |  | The method body is not changed, though `__serialize` has to return the data rather than property names. Unlike PHP-CS-Fixer, a `__wakeup` with parameters is left, and so is a method whose new name the class already has in another case. Also unlike it, an anonymous class with a closure or `match` in its constructor arguments is handled. |
| `modifier_keywords` |  | done | this extension | 37 of 37 |  | Unlike PHP-CS-Fixer, the modifiers of a by-reference promoted parameter never move behind its `&`. Also unlike it, promoted parameters of a constructor spelled in another case, such as `__Construct`, are handled. So is an anonymous class with a closure or `match` in its constructor arguments. |
| `new_with_parentheses` | `{"anonymous_class":false}` | partial | formatter | 35 of 38 |  |  |
| `no_blank_lines_after_class_opening` |  | done | formatter | 9 of 9 |  |  |
| `no_null_property_initialization` |  | done | this extension | 38 of 38 |  | Unlike PHP-CS-Fixer, a value that only starts with `null`, such as `null ?? 1`, is left. Also unlike it, a property after a comma with a space in front, as in `$a = null , $b = null`, is handled too. So is an anonymous class with a closure, `match` or another class in its constructor arguments. |
| `no_php4_constructor` |  | done | this extension, needs `--potentially-unsafe` | 24 of 24 |  | A `$this?->__construct()` in the renamed method stays, as in PHP-CS-Fixer, and then calls itself. Unlike PHP-CS-Fixer: a method is only removed when its body is nothing but the one call; `$this->__construct()` in a class without a parent is left; a method of the class itself named like the parent stays called; in a nested anonymous class, a method named like the outer class and a call of the outer class's parent are left; the attributes of a removed method go with it; a call of the parent's old constructor that follows another one is rewritten too, as is `parent::B()` after a call such as `Q::B()`; and only the class's own parent name counts. |
| `no_unneeded_final_method` |  | done | this extension, needs `--potentially-unsafe` | 23 of 23 |  | Unlike PHP-CS-Fixer, an anonymous class with a closure or `match` in its constructor arguments is handled. |
| `ordered_class_elements` | `{"order":["use_trait"]}` | done | this extension | 7 of 7 |  | Symfony only asks for trait imports first. Unlike PHP-CS-Fixer, a class where the move would put code behind a `//` comment is left. An anonymous class with a closure, `match` or another class in its constructor arguments is handled, unlike there. |
| `ordered_traits` |  | done | this extension, needs `--potentially-unsafe` | 17 of 17 |  | Unlike PHP-CS-Fixer, a name that starts with `namespace\` moves as a whole; leaving the keyword behind would import other traits. Also unlike it, an anonymous class with a closure, `match` or another class in its constructor arguments is handled. |
| `protected_to_private` |  | done | this extension | 21 of 21 |  | Unlike PHP-CS-Fixer, a `final` method or property is left, as `final private` is a warning or an error, and so is a constant of an enum that uses a trait. Also unlike it, a trait import in an anonymous class inside does not count as the class's own, and a promoted `protected(set)` written before the plain visibility is changed too, as are promoted parameters of a constructor spelled in another case, such as `__Construct`. |
| `psr_autoloading` |  | done | this extension, needs `--potentially-unsafe` | 22 of 22 |  | Only the declaration is renamed, not the references to it. Unlike PHP-CS-Fixer, a class is left when an import, PHP itself or what it extends, implements or uses already has the new name. Mago's `file-name` stays on, so both can report a mismatch. |
| `self_accessor` |  | done | this extension, needs `--potentially-unsafe` | 24 of 24 |  | Unlike PHP-CS-Fixer, a function declared inside a method is left, and so is a constant in a signature that has the name of the class. Also unlike it, a name that opens a parenthesised type, as `A` in `(A&B)\|null`, becomes `self`. |
| `single_class_element_per_statement` |  | done | this extension | 43 of 43 |  | Unlike PHP-CS-Fixer, a statement with attributes is left, and `final` and the type of a constant are repeated. So is a property type such as `(A&B)\|null`, or one that starts with `namespace\`. Also unlike it, a list with a closure in it is split, words that only a comment separated stay apart, and an anonymous class with a closure or `match` in its constructor arguments is handled. |
| `single_trait_insert_per_statement` |  | partial | formatter | 9 of 11 |  |  |
