<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk;

use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;

interface MetadataLoader
{
    /**
     * @param class-string $entityClass
     */
    public function has(string $entityClass): bool;

    /**
     * @param class-string $entityClass
     *
     * @return iterable<CompositeTableForeignKey>
     */
    public function load(string $entityClass): iterable;
}
