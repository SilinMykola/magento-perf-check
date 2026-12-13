<?php

declare(strict_types=1);

namespace Acme\Promo\Resolver;

use Acme\Promo\Reader;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;

/** The parent fills the field; what follows the check runs only for a root field. */
final class PrefilledChildren implements ResolverInterface
{
    public function __construct(
        private readonly AdapterInterface $connection,
        private readonly Reader\KeptNameReader $reader,
    ) {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        $this->connection->fetchOne('select before');
        if (isset($value[$field->getName()])) {
            return $value[$field->getName()];
        }
        $this->connection->fetchOne('select after');

        return $this->reader->read(1);
    }
}

final class PrefilledByKeyExists implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        if (array_key_exists($field->getName(), $value)) {
            return $value[$field->getName()];
        }

        return $this->connection->fetchOne('select after');
    }
}

final class PrefilledOtherEntry implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        if (isset($value['other'])) {
            return $value['other'];
        }

        return $this->connection->fetchOne('select after');
    }
}

final class PrefilledReturnsNull implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        if (isset($value[$field->getName()])) {
            return null;
        }

        return $this->connection->fetchOne('select after');
    }
}

final class PrefilledTestsOther implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        if (isset($value['other'])) {
            return $value[$field->getName()];
        }

        return $this->connection->fetchOne('select after');
    }
}

final class PrefilledOtherMethod implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        if (isset($value[$field->getType()])) {
            return $value[$field->getName()];
        }

        return $this->connection->fetchOne('select after');
    }
}

final class PrefilledInArgs implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        if (array_key_exists($field->getName(), $args)) {
            return $value[$field->getName()];
        }

        return $this->connection->fetchOne('select after');
    }
}

/** The collection set each item's product; a value kept in a property of each item does not help. */
final class ItemsInLoop implements ResolverInterface
{
    /** @var list<Reader\KeptItem> */
    private array $items = [];

    public function resolve(): array
    {
        $rows = [];
        foreach ($this->items as $item) {
            $rows[] = [$item->getProduct(), $item->cachedName(), $item->self()->getProduct()];
        }

        return $rows;
    }
}

/** A new item has nothing in its data yet. */
final class NewItem implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(): mixed
    {
        return (new Reader\KeptItem($this->connection))->getProduct();
    }
}

final class PrefilledWithOtherCheck implements ResolverInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function resolve(Field $field, $context, $info, ?array $value = null, ?array $args = null): mixed
    {
        if (isset($value[$field->getName()], $args['other'])) {
            return $value[$field->getName()];
        }

        return $this->connection->fetchOne('select after');
    }
}

namespace Acme\Promo\Reader;

use Magento\Framework\DB\Adapter\AdapterInterface;

final class KeptNameReader
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function read(int $id): string
    {
        return (string) $this->connection->fetchOne('select name', [$id]);
    }
}

final class KeptItem
{
    private ?string $name = null;

    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function getProduct(): mixed
    {
        $product = $this->_getData('product');
        if ($product === null) {
            $product = $this->connection->fetchOne('select product');
            $this->setData('product', $product);
        }

        return $product;
    }

    public function cachedName(): string
    {
        if (null === $this->name) {
            $this->name = (string) $this->connection->fetchOne('select name');
        }

        return $this->name;
    }

    public function self(): self
    {
        return $this;
    }
}
