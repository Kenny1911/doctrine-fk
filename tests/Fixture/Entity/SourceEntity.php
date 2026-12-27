<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests\Fixture\Entity;

use Doctrine\ORM\Mapping as ORM;
use Kenny1911\DoctrineFk\Mapping\CompositeEntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;
use Kenny1911\DoctrineFk\Mapping\Deferrability;
use Kenny1911\DoctrineFk\Mapping\EntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\MatchType;
use Kenny1911\DoctrineFk\Mapping\ReferentialAction;
use Kenny1911\DoctrineFk\Mapping\TableForeignKey;
use Kenny1911\DoctrineFk\Tests\Fixture\Enum\ExternalTableName;

#[ORM\Entity]
#[ORM\Table(name: 'source_entity')]
#[CompositeEntityForeignKey(
    entity: TargetEntity::class,
    fields: ['compositeId' => 'id', 'compositeCode' => 'code'],
    onDelete: ReferentialAction::SetNull,
    onUpdate: ReferentialAction::NoAction,
)]
#[CompositeTableForeignKey(
    table: 'external_table',
    columns: ['composite_table_id' => 'id', 'composite_table_code' => 'code'],
    onDelete: ReferentialAction::Restrict,
    name: 'fk_composite_table',
)]
final class SourceEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    public int $id = 0;

    #[ORM\Column(name: 'target_id', type: 'integer', nullable: true)]
    #[EntityForeignKey(
        entity: TargetEntity::class,
        field: 'id',
        onDelete: ReferentialAction::Cascade,
        onUpdate: ReferentialAction::Restrict,
        name: 'fk_source_target',
        deferrability: Deferrability::InitiallyDeferred,
        matchType: MatchType::Full,
    )]
    public ?int $targetId = null;

    #[ORM\Column(name: 'external_id', type: 'integer', nullable: true)]
    #[TableForeignKey(
        table: ExternalTableName::External,
        column: 'id',
        onDelete: ReferentialAction::SetNull,
    )]
    public ?int $externalId = null;

    #[ORM\Column(name: 'composite_id', type: 'integer', nullable: true)]
    public ?int $compositeId = null;

    #[ORM\Column(name: 'composite_code', type: 'string', nullable: true)]
    public ?string $compositeCode = null;

    #[ORM\Column(name: 'composite_table_id', type: 'integer', nullable: true)]
    public ?int $compositeTableId = null;

    #[ORM\Column(name: 'composite_table_code', type: 'string', nullable: true)]
    public ?string $compositeTableCode = null;

    public ?string $notMappedField = null;
}
