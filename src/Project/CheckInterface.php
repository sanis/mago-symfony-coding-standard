<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Project;

/** One thing the best practices ask of a project's files. */
interface CheckInterface
{
    /** The name it is reported under and switched off with. */
    public function id(): string;

    /** @return iterable<Finding> */
    public function run(Project $project): iterable;
}
