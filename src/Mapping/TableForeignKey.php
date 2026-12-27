<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Mapping;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class TableForeignKey
{
    /**
     * @param non-empty-string|\BackedEnum $table
     * @param non-empty-string $column
     * @param non-empty-string|null $name
     */
    public function __construct(
        public string|\BackedEnum $table,
        public string $column,
        public ?ReferentialAction $onDelete = null,
        public ?ReferentialAction $onUpdate = null,
        public ?string $name = null,
        public Deferrability $deferrability = Deferrability::NotDeferrable,
        public MatchType $matchType = MatchType::Simple,
    ) {}
}
