<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk;

use BackedEnum;
use Doctrine\Common\EventSubscriber;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\QuoteStrategy;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;
use Kenny1911\DoctrineFk\Mapping\Deferrability;
use Kenny1911\DoctrineFk\Mapping\MatchType;
use Kenny1911\DoctrineFk\Mapping\ReferentialAction;

use function is_string;

final readonly class DoctrineFkSubscriber implements EventSubscriber
{
    public function __construct(
        private MetadataLoader $metadataLoader,
    ) {}

    #[\Override]
    public function getSubscribedEvents(): array
    {
        return [ToolEvents::postGenerateSchema];
    }

    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $em = $args->getEntityManager();
        $schema = $args->getSchema();
        $platform = $em->getConnection()->getDatabasePlatform();
        $quoteStrategy = $em->getConfiguration()->getQuoteStrategy();

        foreach ($em->getMetadataFactory()->getAllMetadata() as $metadata) {
            $entityClass = $metadata->getName();

            if (!$this->metadataLoader->has($entityClass)) {
                continue;
            }

            $localTable = $this->getTable($schema, $metadata, $platform, $quoteStrategy);

            foreach ($this->metadataLoader->load($entityClass) as $foreignKey) {
                $this->addForeignKey($localTable, $foreignKey);
            }
        }
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function getTable(
        Schema $schema,
        ClassMetadata $metadata,
        AbstractPlatform $platform,
        QuoteStrategy $quoteStrategy,
    ): Table {
        return $schema->getTable($quoteStrategy->getTableName($metadata, $platform));
    }

    /**
     * @psalm-suppress DeprecatedMethod
     */
    private function addForeignKey(Table $table, CompositeTableForeignKey $foreignKey): void
    {
        $localColumns = [];
        $foreignColumns = [];

        foreach ($foreignKey->columns as $localColumn => $foreignColumn) {
            $localColumns[] = $localColumn;
            $foreignColumns[] = $foreignColumn;
        }

        $table->addForeignKeyConstraint(
            $this->resolveTableName($foreignKey->table),
            $localColumns,
            $foreignColumns,
            $this->getOptions(
                $foreignKey->onDelete,
                $foreignKey->onUpdate,
                $foreignKey->deferrability,
                $foreignKey->matchType,
            ),
            $foreignKey->name,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function getOptions(
        ?ReferentialAction $onDelete,
        ?ReferentialAction $onUpdate,
        Deferrability $deferrability,
        MatchType $matchType,
    ): array {
        $options = [];

        if (null !== $onDelete) {
            $options['onDelete'] = match ($onDelete) {
                ReferentialAction::Cascade => 'CASCADE',
                ReferentialAction::NoAction => 'NO ACTION',
                ReferentialAction::SetDefault => 'SET DEFAULT',
                ReferentialAction::SetNull => 'SET NULL',
                ReferentialAction::Restrict => 'RESTRICT',
            };
        }

        if (null !== $onUpdate) {
            $options['onUpdate'] = match ($onUpdate) {
                ReferentialAction::Cascade => 'CASCADE',
                ReferentialAction::NoAction => 'NO ACTION',
                ReferentialAction::SetDefault => 'SET DEFAULT',
                ReferentialAction::SetNull => 'SET NULL',
                ReferentialAction::Restrict => 'RESTRICT',
            };
        }

        if (MatchType::Simple !== $matchType) {
            $options['match'] = match ($matchType) {
                MatchType::Full => 'FULL',
                MatchType::Partial => 'PARTIAL',
            };
        }

        if (Deferrability::Deferrable === $deferrability) {
            $options['deferrable'] = true;
        }

        if (Deferrability::InitiallyDeferred === $deferrability) {
            $options['deferrable'] = true;
            $options['deferred'] = true;
        }

        return $options;
    }

    private function resolveTableName(string|BackedEnum $table): string
    {
        return is_string($table) ? $table : (string) $table->value;
    }
}
