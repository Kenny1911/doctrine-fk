<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\MetadataLoader;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Kenny1911\DoctrineFk\Mapping\CompositeEntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;
use Kenny1911\DoctrineFk\Mapping\EntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\TableForeignKey;
use Kenny1911\DoctrineFk\MetadataLoader;
use ReflectionClass;

use function sprintf;

final readonly class AttributeMetadataLoader implements MetadataLoader
{
    public function __construct(
        private ManagerRegistry $doctrine,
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
        $em = $this->getEntityManager($entityClass);
        $metadata = $em->getClassMetadata($entityClass);
        $result = [];

        foreach ($metadata->getFieldNames() as $fieldName) {
            $property = $reflectionClass->getProperty($fieldName);
            $localColumn = $this->getColumnName($em, $property->getName(), $metadata);

            foreach ($property->getAttributes(EntityForeignKey::class) as $attribute) {
                $foreignKey = $attribute->newInstance();
                $foreignMetadata = $em->getClassMetadata($foreignKey->entity);

                $result[] = new CompositeTableForeignKey(
                    table: $this->getTableName($em, $foreignMetadata),
                    columns: [
                        $localColumn => $this->getColumnName($em, $foreignKey->field, $foreignMetadata),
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
            $foreignEm = $this->getEntityManager($foreignKey->entity);
            $foreignMetadata = $foreignEm->getClassMetadata($foreignKey->entity);
            $columns = [];

            foreach ($foreignKey->fields as $localField => $foreignField) {
                $columns[$this->getColumnName($em, $localField, $metadata)] = $this->getColumnName(
                    $foreignEm,
                    $foreignField,
                    $foreignMetadata,
                );
            }

            $result[] = new CompositeTableForeignKey(
                table: $this->getTableName($foreignEm, $foreignMetadata),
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
     * @param class-string $entityClass
     */
    private function getEntityManager(string $entityClass): EntityManagerInterface
    {
        $em = $this->doctrine->getManagerForClass($entityClass);

        if (!$em instanceof EntityManagerInterface) {
            throw new \RuntimeException(sprintf('Entity manager for entity "%s" not found.', $entityClass));
        }

        return $em;
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return non-empty-string
     */
    private function getColumnName(EntityManagerInterface $em, string $fieldName, ClassMetadata $metadata): string
    {
        $columnName = $em->getConfiguration()->getQuoteStrategy()->getColumnName(
            $fieldName,
            $metadata,
            $em->getConnection()->getDatabasePlatform(),
        );

        if ('' === $columnName) {
            throw new \RuntimeException('Column name cannot be empty.');
        }

        return $columnName;
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return non-empty-string
     */
    private function getTableName(EntityManagerInterface $em, ClassMetadata $metadata): string
    {
        $tableName = $em->getConfiguration()->getQuoteStrategy()->getTableName(
            $metadata,
            $em->getConnection()->getDatabasePlatform(),
        );

        if ('' === $tableName) {
            throw new \RuntimeException('Table name cannot be empty.');
        }

        return $tableName;
    }
}
