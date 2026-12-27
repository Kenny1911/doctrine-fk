<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests\MetadataLoader;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Doctrine\Persistence\AbstractManagerRegistry;
use Doctrine\Persistence\ManagerRegistry;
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

#[Test]
#[Covers(AttributeMetadataLoader::class)]
final class AttributeMetadataLoaderTest
{
    public function detectsEntitiesWithAttributes(): void
    {
        $doctrine = $this->createDoctrine();
        $loader = new AttributeMetadataLoader($doctrine);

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
        $doctrine = $this->createDoctrine();
        $loader = new AttributeMetadataLoader($doctrine);

        Assert::same($loader->load(TargetEntity::class), []);
    }

    private function createDoctrine(): ManagerRegistry
    {
        return new class extends AbstractManagerRegistry {
            private readonly Configuration $config;
            private ?Connection $connection = null;
            private ?EntityManagerInterface $em = null;

            public function __construct()
            {
                parent::__construct('doctrine', ['default' => 'default_connection'], ['default' => 'default_manager'], 'default', 'default');
                $this->config = ORMSetup::createAttributeMetadataConfig(
                    [__DIR__ . '/../Fixture/Entity'],
                    true,
                    cache: new ArrayCache(),
                );
                $this->config->enableNativeLazyObjects(PHP_VERSION_ID >= 80400);
            }

            #[\Override]
            protected function getService(string $name): object
            {
                if ('default_connection' === $name) {
                    return $this->connection ??= $this->createConnection();
                }

                if ('default_manager' === $name) {
                    return $this->em ??= $this->createEntityManager();
                }

                throw new \RuntimeException("Service '{$name}' not exists.");
            }

            protected function resetService(string $name): void
            {
                match ($name) {
                    'default_connection' => $this->connection = null,
                    'default_manager' => $this->em = null,
                    default => null,
                };
            }

            private function createConnection(): Connection
            {
                return DriverManager::getConnection([
                    'driver' => 'pdo_sqlite',
                    'memory' => true,
                ], $this->config);
            }

            private function createEntityManager(): EntityManagerInterface
            {
                return new EntityManager($this->connection ??= $this->createConnection(), $this->config);
            }
        };
    }

    /**
     * @param class-string $entityClass
     * @param non-empty-list<string> $localColumns
     */
    private function findByLocalColumns(string $entityClass, array $localColumns): CompositeTableForeignKey
    {
        $loader = new AttributeMetadataLoader($this->createDoctrine());

        foreach ($loader->load($entityClass) as $foreignKey) {
            if (array_keys($foreignKey->columns) === $localColumns) {
                return $foreignKey;
            }
        }

        Assert::fail('Foreign key not found.');
    }
}
