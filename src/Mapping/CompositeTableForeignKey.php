<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Mapping;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class CompositeTableForeignKey
{
    /**
     * @param non-empty-string|\BackedEnum $table
     * @param non-empty-array<non-empty-string, non-empty-string> $columns Map of local column names to referenced table column names.
     * @param non-empty-string|null $name
     */
    public function __construct(
        public string|\BackedEnum $table,
        public array $columns,
        public ?ReferentialAction $onDelete = null,
        public ?ReferentialAction $onUpdate = null,
        public ?string $name = null,
        public Deferrability $deferrability = Deferrability::NotDeferrable,
        public MatchType $matchType = MatchType::Simple,
    ) {}
}
