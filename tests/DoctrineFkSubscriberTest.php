<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\AbstractManagerRegistry;
use Doctrine\Persistence\ManagerRegistry;
use Kenny1911\DoctrineFk\DoctrineFkSubscriber;
use Kenny1911\DoctrineFk\MetadataLoader\AttributeMetadataLoader;
use Kenny1911\DoctrineFk\Tests\Fixture\Cache\ArrayCache;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

/**
 * @psalm-suppress DeprecatedMethod
 * @psalm-suppress InternalMethod
 */
#[Test]
#[Covers(DoctrineFkSubscriber::class)]
final class DoctrineFkSubscriberTest
{
    public function addsEntityForeignKey(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $table->getForeignKey('fk_source_target');

        Assert::same($foreignKey->getForeignTableName(), 'target_entity');
        Assert::same($foreignKey->getLocalColumns(), ['target_id']);
        Assert::same($foreignKey->getForeignColumns(), ['id']);
        Assert::same($foreignKey->getOnDeleteAction()->value, 'CASCADE');
        Assert::same($foreignKey->getOnUpdateAction()->value, 'RESTRICT');
        Assert::same($foreignKey->getMatchType()->value, 'FULL');
        Assert::same($foreignKey->getDeferrability()->value, 'INITIALLY DEFERRED');
    }

    public function addsTableForeignKeyFromEnum(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $this->findForeignKey($table, ['external_id']);

        Assert::same($foreignKey->getForeignTableName(), 'external_table');
        Assert::same($foreignKey->getForeignColumns(), ['id']);
        Assert::same($foreignKey->getOnDeleteAction()->value, 'SET NULL');
    }

    public function addsCompositeEntityForeignKey(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $this->findForeignKey($table, ['composite_id', 'composite_code']);

        Assert::same($foreignKey->getForeignTableName(), 'target_entity');
        Assert::same($foreignKey->getForeignColumns(), ['id', 'code_value']);
        Assert::same($foreignKey->getOnDeleteAction()->value, 'SET NULL');
        Assert::same($foreignKey->getOnUpdateAction()->value, 'NO ACTION');
        Assert::same($foreignKey->getMatchType()->value, 'SIMPLE');
        Assert::same($foreignKey->getDeferrability()->value, 'NOT DEFERRABLE');
        Assert::true('' !== $foreignKey->getName());
    }

    public function addsCompositeTableForeignKey(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $table->getForeignKey('fk_composite_table');

        Assert::same($foreignKey->getForeignTableName(), 'external_table');
        Assert::same($foreignKey->getLocalColumns(), ['composite_table_id', 'composite_table_code']);
        Assert::same($foreignKey->getForeignColumns(), ['id', 'code']);
        Assert::same($foreignKey->getOnDeleteAction()->value, 'RESTRICT');
    }

    private function createSchema(): Schema
    {
        $config = ORMSetup::createAttributeMetadataConfig(
            [__DIR__ . '/Fixture/Entity'],
            true,
            cache: new ArrayCache(),
        );
        $config->enableNativeLazyObjects(true);

        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ], $config);

        $em = new EntityManager($connection, $config);
        $em->getEventManager()->addEventSubscriber(
            new DoctrineFkSubscriber(new AttributeMetadataLoader($this->createDoctrine($em))),
        );

        return (new SchemaTool($em))->getSchemaFromMetadata(
            $em->getMetadataFactory()->getAllMetadata(),
        );
    }

    private function createDoctrine(EntityManager $em): ManagerRegistry
    {
        return new class ($em) extends AbstractManagerRegistry {
            public function __construct(
                private readonly EntityManager $em,
            ) {
                parent::__construct(
                    name: 'doctrine',
                    connections: ['default' => 'default_connection'],
                    managers: ['default' => 'default_manager'],
                    defaultConnection: 'default',
                    defaultManager: 'default',
                );
            }

            #[\Override]
            protected function getService(string $name): object
            {
                return match ($name) {
                    'default_connection' => $this->em->getConnection(),
                    'default_manager' => $this->em,
                    default => throw new \RuntimeException("Service '{$name}' not exists."),
                };
            }

            #[\Override]
            protected function resetService(string $name): void {}
        };
    }

    /**
     * @param non-empty-list<string> $localColumns
     */
    private function findForeignKey(Table $table, array $localColumns): ForeignKeyConstraint
    {
        foreach ($table->getForeignKeys() as $foreignKey) {
            if ($foreignKey->getLocalColumns() === $localColumns) {
                return $foreignKey;
            }
        }

        Assert::fail('Foreign key not found.');
    }
}
