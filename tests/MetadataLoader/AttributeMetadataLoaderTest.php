<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests\MetadataLoader;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;
use Kenny1911\DoctrineFk\MetadataLoader\AttributeMetadataLoader;
use Kenny1911\DoctrineFk\Tests\Fixture\Cache\ArrayCache;
use Kenny1911\DoctrineFk\Tests\Fixture\Entity\SourceEntity;
use Kenny1911\DoctrineFk\Tests\Fixture\Entity\TargetEntity;
use Kenny1911\DoctrineFk\Tests\Fixture\Enum\ExternalTableName;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

use function array_keys;
use function iterator_to_array;

#[Test]
#[Covers(AttributeMetadataLoader::class)]
final class AttributeMetadataLoaderTest
{
    public function detectsEntitiesWithAttributes(): void
    {
        $em = $this->createEntityManager();
        $loader = new AttributeMetadataLoader($em);

        Assert::true($loader->has(SourceEntity::class));
        Assert::false($loader->has(TargetEntity::class));
    }

    public function convertsEntityForeignKey(): void
    {
        $em = $this->createEntityManager();
        $foreignKey = $this->findByLocalColumns(
            iterator_to_array((new AttributeMetadataLoader($em))->load(SourceEntity::class), false),
            ['target_id'],
        );

        Assert::same($foreignKey->table, 'target_entity');
        Assert::same($foreignKey->columns, ['target_id' => 'id']);
        Assert::same($foreignKey->onDelete?->name, 'Cascade');
        Assert::same($foreignKey->name, 'fk_source_target');
    }

    public function convertsTableForeignKey(): void
    {
        $em = $this->createEntityManager();
        $foreignKey = $this->findByLocalColumns(
            iterator_to_array((new AttributeMetadataLoader($em))->load(SourceEntity::class), false),
            ['external_id'],
        );

        Assert::same($foreignKey->table, ExternalTableName::External);
        Assert::same($foreignKey->columns, ['external_id' => 'id']);
    }

    public function convertsCompositeEntityForeignKey(): void
    {
        $em = $this->createEntityManager();
        $foreignKey = $this->findByLocalColumns(
            iterator_to_array((new AttributeMetadataLoader($em))->load(SourceEntity::class), false),
            ['composite_id', 'composite_code'],
        );

        Assert::same($foreignKey->table, 'target_entity');
        Assert::same($foreignKey->columns, [
            'composite_id' => 'id',
            'composite_code' => 'code_value',
        ]);
    }

    public function keepsCompositeTableForeignKey(): void
    {
        $em = $this->createEntityManager();
        $foreignKey = $this->findByLocalColumns(
            iterator_to_array((new AttributeMetadataLoader($em))->load(SourceEntity::class), false),
            ['composite_table_id', 'composite_table_code'],
        );

        Assert::same($foreignKey->table, 'external_table');
        Assert::same($foreignKey->columns, [
            'composite_table_id' => 'id',
            'composite_table_code' => 'code',
        ]);
        Assert::same($foreignKey->name, 'fk_composite_table');
    }

    public function loadsNothingForEntityWithoutAttributes(): void
    {
        $em = $this->createEntityManager();
        $loader = new AttributeMetadataLoader($em);

        Assert::same(iterator_to_array($loader->load(TargetEntity::class), false), []);
    }

    private function createEntityManager(): EntityManager
    {
        $config = ORMSetup::createAttributeMetadataConfig(
            [__DIR__ . '/../Fixture/Entity'],
            true,
            cache: new ArrayCache(),
        );
        $config->enableNativeLazyObjects(true);

        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ], $config);

        return new EntityManager($connection, $config);
    }

    /**
     * @param list<CompositeTableForeignKey> $foreignKeys
     * @param non-empty-list<string> $localColumns
     */
    private function findByLocalColumns(array $foreignKeys, array $localColumns): CompositeTableForeignKey
    {
        foreach ($foreignKeys as $foreignKey) {
            if (array_keys($foreignKey->columns) === $localColumns) {
                return $foreignKey;
            }
        }

        Assert::fail('Foreign key not found.');
    }
}
