<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests\Fixture\Registry;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectRepository;
use RuntimeException;

use function sprintf;

final readonly class TestManagerRegistry implements ManagerRegistry
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    #[\Override]
    public function getDefaultManagerName(): string
    {
        return 'default';
    }

    #[\Override]
    public function getManager(?string $name = null): ObjectManager
    {
        $this->assertDefaultName($name);

        return $this->em;
    }

    #[\Override]
    public function getManagers(): array
    {
        return ['default' => $this->em];
    }

    #[\Override]
    public function resetManager(?string $name = null): ObjectManager
    {
        $this->assertDefaultName($name);

        return $this->em;
    }

    #[\Override]
    public function getManagerNames(): array
    {
        return ['default' => 'default'];
    }

    /**
     * @param class-string<T> $persistentObject
     *
     * @return ObjectRepository<T>
     *
     * @template T of object
     */
    #[\Override]
    public function getRepository(string $persistentObject, ?string $persistentManagerName = null): ObjectRepository
    {
        $this->assertDefaultName($persistentManagerName);

        return $this->em->getRepository($persistentObject);
    }

    #[\Override]
    public function getManagerForClass(string $class): ?ObjectManager
    {
        return $this->em->getMetadataFactory()->isTransient($class) ? null : $this->em;
    }

    #[\Override]
    public function getDefaultConnectionName(): string
    {
        return 'default';
    }

    #[\Override]
    public function getConnection(?string $name = null): object
    {
        $this->assertDefaultName($name);

        return $this->em->getConnection();
    }

    #[\Override]
    public function getConnections(): array
    {
        return ['default' => $this->em->getConnection()];
    }

    #[\Override]
    public function getConnectionNames(): array
    {
        return ['default' => 'default'];
    }

    private function assertDefaultName(?string $name): void
    {
        if (null !== $name && 'default' !== $name) {
            throw new RuntimeException(sprintf('Manager or connection "%s" not found.', $name));
        }
    }
}
