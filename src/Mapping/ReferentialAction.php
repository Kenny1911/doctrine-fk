<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Mapping;

enum ReferentialAction
{
    case Cascade;
    case NoAction;
    case SetDefault;
    case SetNull;
    case Restrict;
}
