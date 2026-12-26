<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Tests\Application;

/** How much of one practice or directory the preset checks. */
enum Coverage: string
{
    case Checked = 'checked';
    case InPart = 'checked in part';
    case NotPossible = 'not possible';

    /** It could be checked in part, but Symfony leaves it to you. */
    case LeftOut = 'left out';
}
