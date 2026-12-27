<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\EventListener;

use BackedEnum;
use Doctrine\Common\EventSubscriber;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\QuoteStrategy;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;
use Kenny1911\DoctrineFk\Mapping\CompositeEntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;
use Kenny1911\DoctrineFk\Mapping\Deferrability;
use Kenny1911\DoctrineFk\Mapping\EntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\MatchType;
use Kenny1911\DoctrineFk\Mapping\ReferentialAction;
use Kenny1911\DoctrineFk\Mapping\TableForeignKey;
use ReflectionClass;

use function is_string;

final class PostGenerateSchemaSubscriber implements EventSubscriber
{
    /** @psalm-suppress MissingOverrideAttribute */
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
            $reflectionClass = $metadata->reflClass;

            if (null === $reflectionClass) {
                continue;
            }

            $this->processProperties($em, $schema, $platform, $quoteStrategy, $metadata, $reflectionClass);
            $this->processClass($em, $schema, $platform, $quoteStrategy, $metadata, $reflectionClass);
        }
    }

    /**
     * @param ReflectionClass<covariant object> $reflectionClass
     * @param ClassMetadata<object> $metadata
     */
    private function processProperties(
        EntityManagerInterface $em,
        Schema $schema,
        AbstractPlatform $platform,
        QuoteStrategy $quoteStrategy,
        ClassMetadata $metadata,
        ReflectionClass $reflectionClass,
    ): void {
        $localTable = $this->getTable($schema, $metadata, $platform, $quoteStrategy);

        foreach ($reflectionClass->getProperties() as $property) {
            $localColumn = $quoteStrategy->getColumnName($property->getName(), $metadata, $platform);

            foreach ($property->getAttributes(EntityForeignKey::class) as $attribute) {
                $foreignKey = $attribute->newInstance();
                $foreignMetadata = $em->getClassMetadata($foreignKey->entity);

                $this->addForeignKey(
                    $localTable,
                    $quoteStrategy->getTableName($foreignMetadata, $platform),
                    [$localColumn],
                    [$quoteStrategy->getColumnName($foreignKey->field, $foreignMetadata, $platform)],
                    $this->getOptions(
                        $foreignKey->onDelete,
                        $foreignKey->onUpdate,
                        $foreignKey->deferrability,
                        $foreignKey->matchType,
                    ),
                    $foreignKey->name,
                );
            }

            foreach ($property->getAttributes(TableForeignKey::class) as $attribute) {
                $foreignKey = $attribute->newInstance();

                $this->addForeignKey(
                    $localTable,
                    $this->resolveTableName($foreignKey->table),
                    [$localColumn],
                    [$foreignKey->column],
                    $this->getOptions(
                        $foreignKey->onDelete,
                        $foreignKey->onUpdate,
                        $foreignKey->deferrability,
                        $foreignKey->matchType,
                    ),
                    $foreignKey->name,
                );
            }
        }
    }

    /**
     * @param ReflectionClass<covariant object> $reflectionClass
     * @param ClassMetadata<object> $metadata
     */
    private function processClass(
        EntityManagerInterface $em,
        Schema $schema,
        AbstractPlatform $platform,
        QuoteStrategy $quoteStrategy,
        ClassMetadata $metadata,
        ReflectionClass $reflectionClass,
    ): void {
        $localTable = $this->getTable($schema, $metadata, $platform, $quoteStrategy);

        foreach ($reflectionClass->getAttributes(CompositeEntityForeignKey::class) as $attribute) {
            $foreignKey = $attribute->newInstance();
            $foreignMetadata = $em->getClassMetadata($foreignKey->entity);

            $localColumns = [];
            $foreignColumns = [];

            foreach ($foreignKey->fields as $localField => $foreignField) {
                $localColumns[] = $quoteStrategy->getColumnName($localField, $metadata, $platform);
                $foreignColumns[] = $quoteStrategy->getColumnName($foreignField, $foreignMetadata, $platform);
            }

            $this->addForeignKey(
                $localTable,
                $quoteStrategy->getTableName($foreignMetadata, $platform),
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

        foreach ($reflectionClass->getAttributes(CompositeTableForeignKey::class) as $attribute) {
            $foreignKey = $attribute->newInstance();

            $localColumns = [];
            $foreignColumns = [];

            foreach ($foreignKey->columns as $localColumn => $foreignColumn) {
                $localColumns[] = $localColumn;
                $foreignColumns[] = $foreignColumn;
            }

            $this->addForeignKey(
                $localTable,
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
     * @param non-empty-list<string> $localColumns
     * @param non-empty-list<string> $foreignColumns
     * @param array<string, mixed> $options
     *
     * @psalm-suppress DeprecatedMethod
     */
    private function addForeignKey(
        Table $table,
        string $foreignTableName,
        array $localColumns,
        array $foreignColumns,
        array $options,
        ?string $name,
    ): void {
        $table->addForeignKeyConstraint(
            $foreignTableName,
            $localColumns,
            $foreignColumns,
            $options,
            $name,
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
