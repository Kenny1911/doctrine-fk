<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Mapping;

enum Deferrability
{
    case NotDeferrable;
    case Deferrable;
    case InitiallyDeferred;
}
