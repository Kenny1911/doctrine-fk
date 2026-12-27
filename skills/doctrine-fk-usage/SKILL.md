---
name: Doctrine FK Usage
description: Use kenny1911/doctrine-fk to define database foreign key constraints on Doctrine ORM entities without associations, including choosing the right attribute and options.
---

## When to use this skill

Use this skill when working in a project that depends on `kenny1911/doctrine-fk` and needs
database-level foreign key constraints between entities or tables **without** Doctrine ORM
associations.

Use it when:

- an entity stores an ID/column referencing another entity, but you do not want a Doctrine
  association or object graph dependency;
- a table must reference a table that is not mapped as a Doctrine entity;
- a composite foreign key must be declared across multiple local columns/fields.

Do not use this package to model ORM associations or to query related entities. It only adds
foreign key constraints when Doctrine generates the database schema (SchemaTool, migrations).

Assumes `DoctrineFkSubscriber` is already registered in the application; see the package
README for setup.

## Choosing an attribute

All attributes live in `Kenny1911\DoctrineFk\Mapping`.

| Need                                                       | Attribute                   | Target             | Local side                                    | Foreign side                      |
|------------------------------------------------------------|-----------------------------|--------------------|-----------------------------------------------|-----------------------------------|
| One field -> one field of an entity                        | `EntityForeignKey`          | property           | entity field (resolved to column)             | entity field (resolved to column) |
| One field -> one column of an arbitrary table              | `TableForeignKey`           | property           | entity field (resolved to column)             | table column name                 |
| Multiple fields -> multiple fields of an entity            | `CompositeEntityForeignKey` | class (repeatable) | `fields` map: local field => foreign field    | entity fields                     |
| Multiple columns -> multiple columns of an arbitrary table | `CompositeTableForeignKey`  | class (repeatable) | `columns` map: local column => foreign column | table column names                |

Use entity-based attributes when the target is a mapped Doctrine entity. Use table-based
attributes when the target table is external or not mapped as an entity.

### `EntityForeignKey`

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

    #[ORM\Column(name: 'author_id', type: 'integer', nullable: true)]
    #[EntityForeignKey(
        entity: Author::class,
        field: 'id',
        onDelete: ReferentialAction::Cascade,
    )]
    public ?int $authorId = null;
}
```

### `TableForeignKey`

```php
use Doctrine\ORM\Mapping as ORM;
use Kenny1911\DoctrineFk\Mapping\TableForeignKey;

#[ORM\Entity]
final class Article
{
    #[ORM\Column(name: 'category_id', type: 'integer', nullable: true)]
    #[TableForeignKey(table: 'external_category', column: 'id')]
    public ?int $categoryId = null;
}
```

`table` accepts a string or a `BackedEnum`; its value is used as the table name.

### `CompositeEntityForeignKey`

Repeatable on the entity class. `fields` maps local entity field names to foreign entity field
names. Target entity table/column names are resolved through Doctrine metadata.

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
    // mapped fields authorId and authorCode
}
```

### `CompositeTableForeignKey`

Repeatable on the entity class. `columns` maps local database column names to foreign table
column names. These are column names, not entity field names.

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
    // mapped columns category_id and category_code
}
```

## Shared FK options

All four attributes support:

- `onDelete` / `onUpdate`: `ReferentialAction::Cascade`, `NoAction`, `SetDefault`, `SetNull`,
  `Restrict`;
- `name`: explicit constraint name. If omitted, Doctrine DBAL generates it;
- `deferrability`: `Deferrability::NotDeferrable` (default), `Deferrable`, `InitiallyDeferred`;
- `matchType`: `MatchType::Simple` (default), `Full`, `Partial`.

The package does not normalize names or generate custom FK names. Validation and default name
generation are delegated to Doctrine DBAL.

## Important caveats

- Make sure referenced tables, columns, and entities exist in the generated schema. DBAL
  validates them when adding FK constraints.
- Local entity fields must be mapped so column names can be resolved through Doctrine ORM
  metadata.
- If multiple FK constraints target the same local column(s) on one table, give each attribute
  a distinct explicit `name`. Otherwise DBAL's auto-generated name is derived only from the
  local table and local columns, so the second constraint can overwrite the first.
- The subscriber affects schema generation only. Application entities remain without Doctrine
  associations; load related entities manually if needed.

## Verifying the result

After adding attributes, generate or diff the schema (for example via Doctrine SchemaTool or a
migration diff) and inspect the created foreign key constraints. The subscriber runs
automatically whenever Doctrine generates the schema.
