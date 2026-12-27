<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineFk\Tests\Fixture\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'target_entity')]
final class TargetEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    public int $id = 0;

    #[ORM\Column(name: 'code_value', type: 'string')]
    public string $code = '';

    #[ORM\Column(name: 'second_code_value', type: 'string')]
    public string $secondCode = '';
}
