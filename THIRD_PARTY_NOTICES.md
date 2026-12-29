# Third-party notices

## PHP-CS-Fixer

The rules in `src/Rule/`, the docblock model in `src/PhpDoc/`, the token model
in `src/Rewrite/`, the token model and analyzers in `src/Imports/`,
`src/Syntax/Comments.php`, `src/Syntax/AbstractFopenFlagRule.php`, the
comparison of operands, the telling apart of braces and parentheses, the list of
homoglyphs and the detection of global function calls in `src/Syntax/`, and the
telling of PHPUnit test classes and the naming of their test methods in
`src/PhpUnit/` are ported from
[PHP-CS-Fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer) 3.95.33. Its test
suite, a development dependency, supplies the cases of the compatibility harness.

The optional file header rule draws on `HeaderCommentFixer`.

The PHP migration preset draws on `TernaryToNullCoalescingFixer`,
`ListSyntaxFixer`, `AssignNullCoalescingToCoalesceEqualFixer`,
`UseArrowFunctionsFixer`, `RandomApiMigrationFixer` and
`PhpdocReadonlyClassCommentToKeywordFixer`.

The PHPUnit migration preset draws on `PhpUnitDedicateAssertFixer`, the
type mapping in `PhpUnitDedicateAssertInternalTypeFixer`,
`PhpUnitAssertNewNamesFixer`, `PhpUnitDataProviderStaticFixer`,
`DataProviderAnalyzer` and `PhpUnitAttributesFixer`.

The ports that work alongside the formatter draw on `TrimArraySpacesFixer`,
`LowercaseKeywordsFixer`, `NoClosingTagFixer`, `NewWithParenthesesFixer`,
`BlankLinesBeforeNamespaceFixer` and `ClassAttributesSeparationFixer`.

```
Copyright (c) 2012+ Fabien Potencier, Dariusz Rumiński

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is furnished
to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
THE SOFTWARE.
```

## Mago extension template

The layout of the extension follows
[mago-extension-template](https://github.com/carthage-software/mago-extension-template),
published under the MIT license.
