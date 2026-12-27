<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Mapping;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class CompositeEntityForeignKey
{
    /**
     * @param class-string $entity
     * @param non-empty-array<non-empty-string, non-empty-string> $fields Map of local field names to referenced entity field names.
     * @param non-empty-string|null $name
     */
    public function __construct(
        public string $entity,
        public array $fields,
        public ?ReferentialAction $onDelete = null,
        public ?ReferentialAction $onUpdate = null,
        public ?string $name = null,
        public Deferrability $deferrability = Deferrability::NotDeferrable,
        public MatchType $matchType = MatchType::Simple,
    ) {}
}
