# Doctrine FK

**English** | [Русский](README-RU.md)

Doctrine ORM extension for defining foreign key constraints in the database schema without entity associations.

The package is intended for cases where an entity needs a reference to another entity or table at the database level, but without a Doctrine association. This reduces coupling in the application code: entities remain independent and do not need to know about each other's object graph, while database integrity is still enforced by real foreign key constraints.

## Installation

```bash
composer require kenny1911/doctrine-fk
```

## Usage

Add the attributes to entity classes and properties. Local entity fields and columns are resolved through Doctrine ORM metadata, including field-to-column mappings and table names.

### `EntityForeignKey`

Adds a foreign key from a property of the entity to a field of another entity.

```php
use Doctrine\ORM\Mapping as ORM;
use Kenny1911\DoctrineFk\Mapping\EntityForeignKey;
use Kenny1911\DoctrineFk\Mapping\ReferentialAction;

#[ORM\Entity]
final class Article
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    public int $id;

    #[ORM\Column(name: 'author_id', type: 'integer')]
    #[EntityForeignKey(
        entity: Author::class,
        field: 'id',
        onDelete: ReferentialAction::Cascade,
    )]
    public int $authorId;
}
```

### `CompositeEntityForeignKey`

Adds a composite foreign key between the entity and another entity. The attribute is repeatable and targets the entity class.

```php
use Doctrine\ORM\Mapping as ORM;
use Kenny1911\DoctrineFk\Mapping\CompositeEntityForeignKey;

#[ORM\Entity]
#[CompositeEntityForeignKey(
    entity: Author::class,
    fields: ['authorId' => 'id', 'authorCode' => 'code'],
)]
final class Article
{
    // ...
}
```

The `fields` array maps local entity field names to referenced entity field names.

### `TableForeignKey`

Adds a foreign key from a property of the entity to a table column that does not have to be mapped to an entity.

```php
use Doctrine\ORM\Mapping as ORM;
use Kenny1911\DoctrineFk\Mapping\TableForeignKey;

#[ORM\Entity]
final class Article
{
    // ...

    #[ORM\Column(name: 'category_id', type: 'integer')]
    #[TableForeignKey(table: 'external_category', column: 'id')]
    public int $categoryId;
}
```

`table` accepts a string or a `BackedEnum` whose value is the table name.

### `CompositeTableForeignKey`

Adds a composite foreign key from local columns to columns of another table. The attribute is repeatable and targets the entity class.

```php
use Doctrine\ORM\Mapping as ORM;
use Kenny1911\DoctrineFk\Mapping\CompositeTableForeignKey;

#[ORM\Entity]
#[CompositeTableForeignKey(
    table: 'external_category',
    columns: ['category_id' => 'id', 'category_code' => 'code'],
)]
final class Article
{
    // ...
}
```

The `columns` array maps local column names to referenced table column names.

## Options

All attributes support the same foreign key options:

- `onDelete` and `onUpdate` — `ReferentialAction` enum: `Cascade`, `NoAction`, `SetDefault`, `SetNull`, `Restrict`.
- `name` — constraint name. When omitted, Doctrine DBAL generates it.
- `deferrability` — `Deferrability` enum: `NotDeferrable`, `Deferrable`, `InitiallyDeferred`.
- `matchType` — `MatchType` enum: `Full`, `Partial`, `Simple`.

Target tables, columns, and entities must exist in the generated schema. Validation and foreign key name generation are delegated to Doctrine DBAL.

## Registration

The listener reacts to the Doctrine ORM `postGenerateSchema` event and adds foreign keys to the generated schema.

### Symfony

Register the listener as a Doctrine event listener service.

PHP:

```php
<?php

// config/services.php

declare(strict_types=1);

use Doctrine\ORM\Tools\ToolEvents;
use Kenny1911\DoctrineFk\DoctrineFkListener;
use Kenny1911\DoctrineFk\MetadataLoader\AttributeMetadataLoader;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(DoctrineFkListener::class)
        ->args([
            inline_service(AttributeMetadataLoader::class)
                ->args([service('doctrine')]),
        ])
        ->tag('doctrine.event_listener', ['event' => ToolEvents::postGenerateSchema]);
};
```

YAML:

```yaml
# config/services.yaml
services:
    Kenny1911\DoctrineFk\DoctrineFkListener:
        arguments:
            $metadataLoader: !service
                class: Kenny1911\DoctrineFk\MetadataLoader\AttributeMetadataLoader
                arguments:
                    $doctrine: '@doctrine'
        tags:
            - name: doctrine.event_listener
              event: postGenerateSchema
```

### Manual

```php
use Doctrine\ORM\Tools\ToolEvents;
use Doctrine\Persistence\ManagerRegistry;
use Kenny1911\DoctrineFk\DoctrineFkListener;
use Kenny1911\DoctrineFk\MetadataLoader\AttributeMetadataLoader;

/** @var ManagerRegistry $doctrine An instance of Doctrine\Persistence\ManagerRegistry. */
$em->getEventManager()->addEventListener(
    ToolEvents::postGenerateSchema,
    new DoctrineFkListener(new AttributeMetadataLoader($doctrine)),
);
```

The listener is used automatically whenever Doctrine generates a schema, including schema tool commands and migration diffs.

## AI Skills

The package ships agent skills in the `skills/` directory. They can be installed into a project with the [`llm/skills`](https://github.com/roxblnfk/skills) Composer plugin:

```bash
composer require --dev llm/skills
composer skills:init
composer skills:update
```

If Composer asks to allow the plugin, confirm it, or add it to `composer.json`:

```json
{
    "config": {
        "allow-plugins": {
            "llm/skills": true
        }
    }
}
```

`llm/skills` auto-discovers skills from the package's `skills/` directory and syncs them into `.agents/skills/` by default. The package is a direct dependency, so it is trusted automatically. To sync only this package's skills:

```bash
composer skills:update kenny1911/doctrine-fk
```

After configuration, skills are synced automatically on `composer install` / `composer update`.
