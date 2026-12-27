<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests\MetadataLoader;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;
use Kenny1911\DoctrineFk\Mapping\Deferrability;
use Kenny1911\DoctrineFk\Mapping\MatchType;
use Kenny1911\DoctrineFk\Mapping\ReferentialAction;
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
        $foreignKey = $this->findByLocalColumns(SourceEntity::class, ['target_id']);

        Assert::same($foreignKey->table, 'target_entity');
        Assert::same($foreignKey->columns, ['target_id' => 'id']);
        Assert::same($foreignKey->onDelete, ReferentialAction::Cascade);
        Assert::same($foreignKey->onUpdate, ReferentialAction::Restrict);
        Assert::same($foreignKey->name, 'fk_source_target');
        Assert::same($foreignKey->deferrability, Deferrability::InitiallyDeferred);
        Assert::same($foreignKey->matchType, MatchType::Full);
    }

    public function convertsTableForeignKey(): void
    {
        $foreignKey = $this->findByLocalColumns(SourceEntity::class, ['external_id']);

        Assert::same($foreignKey->table, ExternalTableName::External);
        Assert::same($foreignKey->columns, ['external_id' => 'id']);
        Assert::same($foreignKey->onDelete, ReferentialAction::SetNull);
        Assert::null($foreignKey->onUpdate);
        Assert::null($foreignKey->name);
        Assert::same($foreignKey->deferrability, Deferrability::NotDeferrable);
        Assert::same($foreignKey->matchType, MatchType::Simple);
    }

    public function convertsCompositeEntityForeignKey(): void
    {
        $foreignKey = $this->findByLocalColumns(SourceEntity::class, ['composite_id', 'composite_code']);

        Assert::same($foreignKey->table, 'target_entity');
        Assert::same($foreignKey->columns, [
            'composite_id' => 'id',
            'composite_code' => 'code_value',
        ]);
        Assert::same($foreignKey->onDelete, ReferentialAction::SetNull);
        Assert::same($foreignKey->onUpdate, ReferentialAction::NoAction);
        Assert::null($foreignKey->name);
        Assert::same($foreignKey->deferrability, Deferrability::NotDeferrable);
        Assert::same($foreignKey->matchType, MatchType::Simple);
    }

    public function keepsCompositeTableForeignKey(): void
    {
        $foreignKey = $this->findByLocalColumns(SourceEntity::class, ['composite_table_id', 'composite_table_code']);

        Assert::same($foreignKey->table, 'external_table');
        Assert::same($foreignKey->columns, [
            'composite_table_id' => 'id',
            'composite_table_code' => 'code',
        ]);
        Assert::same($foreignKey->onDelete, ReferentialAction::Restrict);
        Assert::null($foreignKey->onUpdate);
        Assert::same($foreignKey->name, 'fk_composite_table');
        Assert::same($foreignKey->deferrability, Deferrability::NotDeferrable);
        Assert::same($foreignKey->matchType, MatchType::Simple);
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
     * @param class-string $entityClass
     * @param non-empty-list<string> $localColumns
     */
    private function findByLocalColumns(string $entityClass, array $localColumns): CompositeTableForeignKey
    {
        $loader = new AttributeMetadataLoader($this->createEntityManager());

        foreach ($loader->load($entityClass) as $foreignKey) {
            if (array_keys($foreignKey->columns) === $localColumns) {
                return $foreignKey;
            }
        }

        Assert::fail('Foreign key not found.');
    }
}
