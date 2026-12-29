<?php

declare(strict_types=1);

use Sanis\MagoSymfony\Tests\Compatibility\Entry;

return [
    'header_comment' => Entry::extension('header_comment', 'The harness uses a sample header. Set your own text and enable the rule. Unlike PHP-CS-Fixer, an empty header disables registration instead of removing comments.'),
];
