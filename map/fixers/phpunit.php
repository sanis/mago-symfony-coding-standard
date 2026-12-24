<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'php_unit_construct' => Entry::builtin('use-specific-assertions')->needsRule()->potentiallyUnsafe(),
    'php_unit_fqcn_annotation' => Entry::planned(),
    'php_unit_method_casing' => Entry::planned(),
    'php_unit_mock_short_will_return' => Entry::planned(),
    'php_unit_set_up_tear_down_visibility' => Entry::planned(),
    'php_unit_test_annotation' => Entry::planned(),
];
