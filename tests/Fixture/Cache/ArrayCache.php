<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests\Fixture\Cache;

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

final class ArrayCache implements CacheItemPoolInterface
{
    /** @var array<string, mixed> */
    private array $values = [];

    #[\Override]
    public function getItem(string $key): CacheItemInterface
    {
        return new ArrayCacheItem(
            $key,
            array_key_exists($key, $this->values),
            $this->values[$key] ?? null,
        );
    }

    /**
     * @param string[] $keys
     *
     * @return array<string, CacheItemInterface>
     */
    #[\Override]
    public function getItems(array $keys = []): iterable
    {
        $items = [];

        foreach ($keys as $key) {
            $items[$key] = $this->getItem($key);
        }

        return $items;
    }

    #[\Override]
    public function hasItem(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    #[\Override]
    public function clear(): bool
    {
        $this->values = [];

        return true;
    }

    #[\Override]
    public function deleteItem(string $key): bool
    {
        unset($this->values[$key]);

        return true;
    }

    /**
     * @param string[] $keys
     */
    #[\Override]
    public function deleteItems(array $keys): bool
    {
        foreach ($keys as $key) {
            $this->deleteItem($key);
        }

        return true;
    }

    #[\Override]
    public function save(CacheItemInterface $item): bool
    {
        if (!$item instanceof ArrayCacheItem) {
            return false;
        }

        $this->values[$item->getKey()] = $item->get();

        return true;
    }

    #[\Override]
    public function saveDeferred(CacheItemInterface $item): bool
    {
        return $this->save($item);
    }

    #[\Override]
    public function commit(): bool
    {
        return true;
    }
}
