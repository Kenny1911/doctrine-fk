# AGENTS.md

## Project overview

`kenny1911/doctrine-fk` is a Doctrine ORM extension for defining database foreign key
constraints without entity associations. It reduces coupling in application code while
keeping database integrity enforced by real FK constraints.

Main components:

- `src/DoctrineFkSubscriber.php` — listens to Doctrine ORM `postGenerateSchema` and adds FK
  constraints to the generated schema.
- `src/MetadataLoader.php` — `MetadataLoader` interface returning
  `list<CompositeTableForeignKey>`.
- `src/MetadataLoader/AttributeMetadataLoader.php` — reads attribute metadata and converts
  all four attributes (`EntityForeignKey`, `TableForeignKey`, `CompositeEntityForeignKey`,
  `CompositeTableForeignKey`) into `CompositeTableForeignKey`.
- `src/Mapping/` — public attributes and enums (`ReferentialAction`, `Deferrability`,
  `MatchType`).

## Development rules

- Use strict types (`declare(strict_types=1);`) in all PHP files.
- Keep the implementation simple and avoid over-engineering.
- Keep `MetadataLoader` returning `list<CompositeTableForeignKey>`; new attribute types should
  be converted into `CompositeTableForeignKey` by the loader rather than teaching the
  subscriber about each attribute.
- Do not normalize names or generate FK names in this package. Validation and name generation
  are delegated to Doctrine DBAL.
- Use DBAL's `Table::addForeignKeyConstraint()` directly (deprecated in newer DBAL versions)
  without adding a compatibility layer for DBAL 3/4.
- Do not add Symfony-specific registration code; only document Symfony integration in the
  READMEs.
- Public attributes in `src/Mapping/` are part of the public API.

## Commands

Dependencies for the library and dev tools are installed separately:

```bash
composer install
composer install --working-dir=tools/php-cs-fixer
composer install --working-dir=tools/phpstan
composer install --working-dir=tools/psalm
composer install --working-dir=tools/composer-require-checker
composer install --working-dir=tools/composer-unused
```

Common commands:

```bash
composer cs-fix       # apply PHP CS Fixer
composer cs-check     # check style
composer test         # run Testo tests
composer phpstan      # PHPStan (not included in composer run checks)
composer psalm        # Psalm
composer run checks   # cs-check + test + psalm + composer-require-checker + composer-unused
```

`composer run checks` does not include PHPStan; run `composer phpstan` separately when changing
code.

To verify compatibility with supported dependency versions:

```bash
ci/check-multiply-versions.sh
```

The script updates `vendor` across combinations of Doctrine DBAL, ORM, and Persistence
versions, skips combinations that cannot be resolved, and runs `composer run checks` for each
compatible combination. It is slow and modifies `composer.lock`/`vendor` (both ignored by git).

## Tests

- Tests use **Testo**, not PHPUnit:
  - `#[Test]` on the test class;
  - `#[Covers(...)]` for coverage metadata;
  - `Testo\Assert` for assertions.
- Test fixtures live in `tests/Fixture/`. Integration tests build an in-memory SQLite schema via
  `SchemaTool`.
- `tests/Fixture/Registry/EntityManagerRegistry.php` implements `ManagerRegistry` directly to
  stay compatible with Doctrine Persistence 3.1 and 4.x.
- Tests must work across all supported Doctrine DBAL (`^3.6 || ^4.0`), ORM
  (`^2.15 || ^3.0`), and Persistence (`^3.1 || ^4.0`) versions:
  - avoid version-specific APIs or guard them through reflection (for example
    `enableNativeLazyObjects()` exists only in newer ORM versions);
  - prefer stable cross-version APIs in assertions (for example
    `ForeignKeyConstraint::getOptions()`).
- Use `ORMSetup::createAttributeMetadataConfiguration()`, which is available across supported
  ORM versions.

## Code style and static analysis

- PHP CS Fixer uses `@PER-CS3x0`, `yoda_style`, and `declare_strict_types`; run `composer cs-fix`.
- PHPStan runs at `level: max` with strict rules and disallowed calls (for example `empty()`,
  `echo`, `dump`, `dd`, `exit` are forbidden).
- Psalm runs at `errorLevel="1"`; classes overriding inherited methods must use `#[\Override]`.
- Add precise PHPDoc generics/types where needed, especially for Doctrine metadata classes.
- PHP compatibility is 8.2–8.6, so avoid PHP 8.3+ syntax/features even though `#[\Override]` is
  used (it is ignored as a regular attribute on PHP 8.2).

## Documentation

- Maintain both `README.md` (English) and `README-RU.md` (Russian) in sync.
- Keep the language switcher links at the top of both files.
- Symfony integration examples must include both PHP (`config/services.php`) and YAML
  (`config/services.yaml`) variants, using an inline service for `AttributeMetadataLoader`.
- Document all attributes and shared FK options (`onDelete`, `onUpdate`, `name`,
  `deferrability`, `matchType`) in both READMEs.
