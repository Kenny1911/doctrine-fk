# Doctrine FK

[English](README.md) | **Русский**

Расширение Doctrine ORM для описания внешних ключей в схеме базы данных без ассоциаций между сущностями.

Пакет предназначен для случаев, когда сущности нужна ссылка на другую сущность или таблицу на уровне базы данных, но без
Doctrine-ассоциации. Это уменьшает связанность в коде приложения: сущности остаются независимыми и не знают об объектных
связях друг друга, при этом целостность базы данных сохраняется за счёт настоящих внешних ключей.

## Установка

```bash
composer require kenny1911/doctrine-fk
```

## Использование

Добавляйте атрибуты на классы и свойства сущностей. Локальные поля и колонки сущностей определяются через метаданные Doctrine ORM, включая маппинг полей на колонки и имена таблиц.

### `EntityForeignKey`

Добавляет внешний ключ от свойства сущности к полю другой сущности.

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

Добавляет составной внешний ключ между сущностью и другой сущностью. Атрибут можно указывать несколько раз, применяется к классу сущности.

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

Массив `fields` сопоставляет локальные поля сущности с полями целевой сущности.

### `TableForeignKey`

Добавляет внешний ключ от свойства сущности к колонке таблицы, которая не обязана быть замаплена на сущность.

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

`table` принимает строку или `BackedEnum`, значение которого является именем таблицы.

### `CompositeTableForeignKey`

Добавляет составной внешний ключ от локальных колонок к колонкам другой таблицы. Атрибут можно указывать несколько раз, применяется к классу сущности.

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

Массив `columns` сопоставляет локальные колонки с колонками целевой таблицы.

## Опции

Все атрибуты поддерживают одинаковые опции внешнего ключа:

- `onDelete` и `onUpdate` — enum `ReferentialAction`: `Cascade`, `NoAction`, `SetDefault`, `SetNull`, `Restrict`.
- `name` — имя ограничения. Если не указано, Doctrine DBAL генерирует его сам.
- `deferrability` — enum `Deferrability`: `NotDeferrable`, `Deferrable`, `InitiallyDeferred`.
- `matchType` — enum `MatchType`: `Full`, `Partial`, `Simple`.

Целевые таблицы, колонки и сущности должны существовать в сгенерированной схеме. Валидация и генерация имён внешних ключей делегируются Doctrine DBAL.

## Регистрация

Слушатель реагирует на событие Doctrine ORM `postGenerateSchema` и добавляет внешние ключи в сгенерированную схему.

### Symfony

Зарегистрируйте слушатель как сервис-слушатель событий Doctrine.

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

### Вручную

```php
use Doctrine\ORM\Tools\ToolEvents;
use Doctrine\Persistence\ManagerRegistry;
use Kenny1911\DoctrineFk\DoctrineFkListener;
use Kenny1911\DoctrineFk\MetadataLoader\AttributeMetadataLoader;

/** @var ManagerRegistry $doctrine Экземпляр Doctrine\Persistence\ManagerRegistry. */
$em->getEventManager()->addEventListener(
    ToolEvents::postGenerateSchema,
    new DoctrineFkListener(new AttributeMetadataLoader($doctrine)),
);
```

Слушатель автоматически используется при каждом генерировании схемы Doctrine, включая команды schema tool и diff миграций.

## AI-скиллы

Пакет поставляет скиллы для агентов в директории `skills/`. Их можно подключить в проект с помощью Composer-плагина [`llm/skills`](https://github.com/roxblnfk/skills):

```bash
composer require --dev llm/skills
composer skills:init
composer skills:update
```

Если Composer спросит разрешение на плагин, подтвердите его или добавьте в `composer.json`:

```json
{
    "config": {
        "allow-plugins": {
            "llm/skills": true
        }
    }
}
```

`llm/skills` автоматически находит скиллы в директории `skills/` пакета и по умолчанию синхронизирует их в `.agents/skills/`. Пакет является прямой зависимостью, поэтому считается доверенным автоматически. Чтобы синхронизировать только скиллы этого пакета:

```bash
composer skills:update kenny1911/doctrine-fk
```

После настройки скиллы синхронизируются автоматически при `composer install` / `composer update`.

