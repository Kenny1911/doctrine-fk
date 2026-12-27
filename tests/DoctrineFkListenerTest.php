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
use Doctrine\ORM\Tools\ToolEvents;
use Kenny1911\DoctrineFk\DoctrineFkListener;
use Kenny1911\DoctrineFk\MetadataLoader\AttributeMetadataLoader;
use Kenny1911\DoctrineFk\Tests\Fixture\Cache\ArrayCache;
use Kenny1911\DoctrineFk\Tests\Fixture\Registry\TestManagerRegistry;
use ReflectionObject;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

/**
 * @psalm-suppress DeprecatedMethod
 * @psalm-suppress InternalMethod
 */
#[Test]
#[Covers(DoctrineFkListener::class)]
final class DoctrineFkListenerTest
{
    public function addsEntityForeignKey(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $table->getForeignKey('fk_source_target');

        Assert::same($foreignKey->getForeignTableName(), 'target_entity');
        Assert::same($foreignKey->getLocalColumns(), ['target_id']);
        Assert::same($foreignKey->getForeignColumns(), ['id']);
        Assert::same($foreignKey->getOptions(), [
            'onDelete' => 'CASCADE',
            'onUpdate' => 'RESTRICT',
            'match' => 'FULL',
            'deferrable' => true,
            'deferred' => true,
        ]);
    }

    public function addsTableForeignKeyFromEnum(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $this->findForeignKey($table, ['external_id']);

        Assert::same($foreignKey->getForeignTableName(), 'external_table');
        Assert::same($foreignKey->getForeignColumns(), ['id']);
        Assert::same($foreignKey->getOptions(), [
            'onDelete' => 'SET NULL',
        ]);
    }

    public function addsCompositeEntityForeignKey(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $this->findForeignKey($table, ['composite_id', 'composite_code']);

        Assert::same($foreignKey->getForeignTableName(), 'target_entity');
        Assert::same($foreignKey->getForeignColumns(), ['id', 'code_value']);
        Assert::same($foreignKey->getOptions(), [
            'onDelete' => 'SET NULL',
            'onUpdate' => 'NO ACTION',
        ]);
        Assert::true('' !== $foreignKey->getName());
    }

    public function addsCompositeTableForeignKey(): void
    {
        $table = $this->createSchema()->getTable('source_entity');
        $foreignKey = $table->getForeignKey('fk_composite_table');

        Assert::same($foreignKey->getForeignTableName(), 'external_table');
        Assert::same($foreignKey->getLocalColumns(), ['composite_table_id', 'composite_table_code']);
        Assert::same($foreignKey->getForeignColumns(), ['id', 'code']);
        Assert::same($foreignKey->getOptions(), [
            'onDelete' => 'RESTRICT',
        ]);
    }

    private function createSchema(): Schema
    {
        $config = ORMSetup::createAttributeMetadataConfiguration(
            [__DIR__ . '/Fixture/Entity'],
            true,
            cache: new ArrayCache(),
        );

        $reflection = new ReflectionObject($config);

        if ($reflection->hasMethod('enableNativeLazyObjects')) {
            $reflection->getMethod('enableNativeLazyObjects')->invoke($config, PHP_VERSION_ID >= 80400);
        }

        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ], $config);

        $em = new EntityManager($connection, $config);
        $em->getEventManager()->addEventListener(
            ToolEvents::postGenerateSchema,
            new DoctrineFkListener(new AttributeMetadataLoader(new TestManagerRegistry($em))),
        );

        return (new SchemaTool($em))->getSchemaFromMetadata(
            $em->getMetadataFactory()->getAllMetadata(),
        );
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
