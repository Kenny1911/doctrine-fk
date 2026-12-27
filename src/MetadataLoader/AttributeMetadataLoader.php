<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\MetadataLoader;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kenny1911\DoctrineFk\Mapping\CompositeEntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;
use Kenny1911\DoctrineFk\Mapping\EntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\TableForeignKey;
use Kenny1911\DoctrineFk\MetadataLoader;
use ReflectionClass;
use RuntimeException;

final readonly class AttributeMetadataLoader implements MetadataLoader
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    #[\Override]
    public function has(string $entityClass): bool
    {
        $reflectionClass = new ReflectionClass($entityClass);

        if (
            [] !== $reflectionClass->getAttributes(CompositeEntityForeignKey::class)
            || [] !== $reflectionClass->getAttributes(CompositeTableForeignKey::class)
        ) {
            return true;
        }

        foreach ($reflectionClass->getProperties() as $property) {
            if (
                [] !== $property->getAttributes(EntityForeignKey::class)
                || [] !== $property->getAttributes(TableForeignKey::class)
            ) {
                return true;
            }
        }

        return false;
    }

    #[\Override]
    public function load(string $entityClass): array
    {
        $reflectionClass = new ReflectionClass($entityClass);
        $metadata = $this->em->getClassMetadata($entityClass);
        $result = [];

        foreach ($reflectionClass->getProperties() as $property) {
            $localColumn = $this->getColumnName($property->getName(), $metadata);

            foreach ($property->getAttributes(EntityForeignKey::class) as $attribute) {
                $foreignKey = $attribute->newInstance();
                $foreignMetadata = $this->em->getClassMetadata($foreignKey->entity);

                $result[] = new CompositeTableForeignKey(
                    table: $this->getTableName($foreignMetadata),
                    columns: [
                        $localColumn => $this->getColumnName($foreignKey->field, $foreignMetadata),
                    ],
                    onDelete: $foreignKey->onDelete,
                    onUpdate: $foreignKey->onUpdate,
                    name: $foreignKey->name,
                    deferrability: $foreignKey->deferrability,
                    matchType: $foreignKey->matchType,
                );
            }

            foreach ($property->getAttributes(TableForeignKey::class) as $attribute) {
                $foreignKey = $attribute->newInstance();

                $result[] = new CompositeTableForeignKey(
                    table: $foreignKey->table,
                    columns: [$localColumn => $foreignKey->column],
                    onDelete: $foreignKey->onDelete,
                    onUpdate: $foreignKey->onUpdate,
                    name: $foreignKey->name,
                    deferrability: $foreignKey->deferrability,
                    matchType: $foreignKey->matchType,
                );
            }
        }

        foreach ($reflectionClass->getAttributes(CompositeEntityForeignKey::class) as $attribute) {
            $foreignKey = $attribute->newInstance();
            $foreignMetadata = $this->em->getClassMetadata($foreignKey->entity);
            $columns = [];

            foreach ($foreignKey->fields as $localField => $foreignField) {
                $columns[$this->getColumnName($localField, $metadata)] = $this->getColumnName(
                    $foreignField,
                    $foreignMetadata,
                );
            }

            $result[] = new CompositeTableForeignKey(
                table: $this->getTableName($foreignMetadata),
                columns: $columns,
                onDelete: $foreignKey->onDelete,
                onUpdate: $foreignKey->onUpdate,
                name: $foreignKey->name,
                deferrability: $foreignKey->deferrability,
                matchType: $foreignKey->matchType,
            );
        }

        foreach ($reflectionClass->getAttributes(CompositeTableForeignKey::class) as $attribute) {
            $result[] = $attribute->newInstance();
        }

        return $result;
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return non-empty-string
     */
    private function getColumnName(string $fieldName, ClassMetadata $metadata): string
    {
        $columnName = $this->em->getConfiguration()->getQuoteStrategy()->getColumnName(
            $fieldName,
            $metadata,
            $this->em->getConnection()->getDatabasePlatform(),
        );

        if ('' === $columnName) {
            throw new RuntimeException('Column name cannot be empty.');
        }

        return $columnName;
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return non-empty-string
     */
    private function getTableName(ClassMetadata $metadata): string
    {
        $tableName = $this->em->getConfiguration()->getQuoteStrategy()->getTableName(
            $metadata,
            $this->em->getConnection()->getDatabasePlatform(),
        );

        if ('' === $tableName) {
            throw new RuntimeException('Table name cannot be empty.');
        }

        return $tableName;
    }
}
