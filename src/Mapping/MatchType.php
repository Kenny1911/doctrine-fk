<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Mapping;

enum MatchType
{
    case Full;
    case Partial;
    case Simple;
}
