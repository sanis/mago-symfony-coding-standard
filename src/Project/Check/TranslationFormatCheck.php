<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project\Check;

use Sanis\MagoSymfony\Project\CheckInterface;
use Sanis\MagoSymfony\Project\Finding;
use Sanis\MagoSymfony\Project\Project;

/** "Use the XLIFF format for your translation files". */
final class TranslationFormatCheck implements CheckInterface
{
    /**
     * `domain.locale.format`, the name under which Symfony loads a file, with a
     * format other than XLIFF.
     */
    private const OTHER_FORMAT = '~^[^/]+\.[a-z]{2,3}([_-][A-Za-z0-9]+)*\.(yaml|yml|php|po|mo|json|csv|ini|res|dat|ts)$~';

    /** A translation format after a single dot: Symfony only loads names with two. */
    private const NO_LOCALE = '~^[^./]+\.(xlf|xliff|yaml|yml|php|po|mo|json|csv|ini|res|dat|ts)$~';

    public function id(): string
    {
        return 'translation-format';
    }

    public function run(Project $project): iterable
    {
        foreach ($project->files('translations') as $file) {
            if (1 === preg_match(self::OTHER_FORMAT, basename($file))) {
                yield Finding::problem($file, 'Write translation files in XLIFF.');
            } elseif (1 === preg_match(self::NO_LOCALE, basename($file))) {
                yield Finding::note($file, 'Symfony does not load this file: its name has no locale, as in "messages.en.xlf".');
            }
        }
    }
}
