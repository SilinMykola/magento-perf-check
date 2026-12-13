<?php

declare(strict_types=1);

namespace Acme\Promo\Resolver;

use Acme\Promo\Reader;
use Magento\Framework\GraphQl\Query\Resolver\BatchResolverInterface;
use Magento\Framework\GraphQl\Query\ResolverInterface;

final class ViaReader implements ResolverInterface
{
    public function __construct(private readonly Reader\NoteReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->read(1);
    }
}

final class ViaRepositoryReader implements ResolverInterface
{
    public function __construct(private readonly Reader\ProductReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->name(1);
    }
}

final class ViaCollectionReader implements ResolverInterface
{
    public function __construct(private readonly Reader\RowReader $reader)
    {
    }

    public function resolve(): int
    {
        return $this->reader->count();
    }
}

final class ViaListReader implements ResolverInterface
{
    public function __construct(private readonly Reader\ListReader $reader)
    {
    }

    public function resolve(): int
    {
        return $this->reader->total();
    }
}

final class ViaNewMemoReader implements ResolverInterface
{
    public function __construct(private readonly Reader\MemoReaderFactory $factory)
    {
    }

    public function resolve(): string
    {
        // A kept result does not help on a new object.
        return $this->factory->create()->cached(1);
    }
}

final class ViaPlainReader implements ResolverInterface
{
    public function __construct(private readonly Reader\PlainReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->format(1);
    }
}

final class ViaTwoLevels implements ResolverInterface
{
    public function __construct(private readonly Reader\OuterReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->outer(1);
    }
}

final class ViaMemoReader implements ResolverInterface
{
    public function __construct(private readonly Reader\MemoReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->cached(1);
    }
}

final class ViaReaderInterface implements ResolverInterface
{
    public function __construct(private readonly Reader\NoteReaderInterface $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->read(1);
    }
}

final class ViaDeferringReader implements ResolverInterface
{
    public function __construct(private readonly Reader\DeferringReader $reader)
    {
    }

    public function resolve(): \Closure
    {
        return $this->reader->later(1);
    }
}

final class ViaDeferredCall implements ResolverInterface
{
    public function __construct(private readonly Reader\NoteReader $reader)
    {
    }

    public function resolve(): \Closure
    {
        return fn (): string => $this->reader->read(1);
    }
}

final class ViaReaderInConstructor implements ResolverInterface
{
    private string $note;

    public function __construct(Reader\NoteReader $reader)
    {
        $this->note = $reader->read(1);
    }

    public function resolve(): string
    {
        return $this->note;
    }
}

final class ViaBatch implements BatchResolverInterface
{
    public function __construct(private readonly Reader\NoteReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->read(1);
    }
}

final class ViaOwnMethod implements ResolverInterface
{
    public function __construct(private readonly \Magento\Framework\DB\Adapter\AdapterInterface $connection)
    {
    }

    public function resolve(): string
    {
        return $this->note();
    }

    private function note(): string
    {
        return (string) $this->connection->fetchOne('select note');
    }
}

final class ViaCartReader implements ResolverInterface
{
    public function __construct(
        private readonly Reader\CartReader $reader,
        private readonly \Magento\Quote\Api\Data\CartItemInterface $item,
    ) {
    }

    public function resolve(): object
    {
        return $this->reader->cartOf($this->item);
    }
}

final class ViaLocalRepository implements ResolverInterface
{
    public function __construct(private readonly Reader\LocalRepository $repository)
    {
    }

    public function resolve(): object
    {
        return $this->repository->getById(1);
    }
}

final class ViaUnion implements ResolverInterface
{
    public function __construct(private readonly Reader\NoteReader|Reader\OtherNoteReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->read(1);
    }
}

final class ViaFallbackReader implements ResolverInterface
{
    public function __construct(private readonly Reader\FallbackReader $reader)
    {
    }

    public function resolve(?string $known): string
    {
        return $this->reader->note($known);
    }
}

final class ViaSharedRows implements ResolverInterface
{
    public function __construct(
        private readonly Reader\SharedRowReader $reader,
        private readonly \Magento\Framework\Data\Collection\AbstractDb $collection,
    ) {
    }

    public function resolve(): int
    {
        return $this->reader->count() + $this->reader->format($this->collection);
    }
}

final class ViaStaticCall implements ResolverInterface
{
    public function __construct(private readonly \Magento\Framework\DB\Adapter\AdapterInterface $connection)
    {
    }

    public function resolve(): string
    {
        return Reader\StaticReader::read($this->connection);
    }
}

final class ViaNullsafe implements ResolverInterface
{
    public function __construct(private readonly ?Reader\NoteReader $reader)
    {
    }

    public function resolve(): ?string
    {
        return $this->reader?->read(1);
    }
}

final class ViaAbstractReader implements ResolverInterface
{
    public function __construct(private readonly Reader\AbstractNoteReader $reader)
    {
    }

    public function resolve(): string
    {
        return $this->reader->read(1);
    }
}

final class DirectNote implements ResolverInterface
{
    public function __construct(private readonly \Magento\Framework\DB\Adapter\AdapterInterface $connection)
    {
    }

    public function resolve(): string
    {
        return (string) $this->connection->fetchOne('select direct');
    }
}

/** Delegates to another resolver on a list field, whose queries are reported where they are. */
final class ViaOtherResolver implements ResolverInterface
{
    public function __construct(private readonly DirectNote $inner)
    {
    }

    public function resolve(): string
    {
        return $this->inner->resolve();
    }
}

namespace Acme\Promo\Reader;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Adapter\AdapterInterface;

interface NoteReaderInterface
{
    public function read(int $id): string;
}

class NoteReader implements NoteReaderInterface
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function read(int $id): string
    {
        return (string) $this->connection->fetchOne('select note where id = ' . $id);
    }
}

class OtherNoteReader
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function read(int $id): string
    {
        return (string) $this->connection->fetchOne('select other where id = ' . $id);
    }
}

final class ProductReader
{
    public function __construct(private readonly ProductRepositoryInterface $products)
    {
    }

    public function name(int $id): string
    {
        return (string) $this->products->getById($id)->getName();
    }
}

final class RowReader
{
    public function __construct(private readonly RowCollectionFactory $factory)
    {
    }

    public function count(): int
    {
        $count = 0;
        foreach ($this->factory->create() as $row) {
            $count++;
        }

        return $count;
    }
}

final class RowCollectionFactory
{
    public function create(): AbstractDb
    {
        throw new \LogicException();
    }
}

/** A collection loads once: one it receives or keeps in a property runs no query per call. */
final class SharedRowReader
{
    public function __construct(private readonly AbstractDb $collection)
    {
    }

    public function count(): int
    {
        $count = 0;
        foreach ($this->collection as $row) {
            $count++;
        }

        return $count + (int) $this->collection->getSize();
    }

    public function format(AbstractDb $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            $count++;
        }

        return $count + count($rows->getItems());
    }
}

final class StaticReader
{
    public static function read(AdapterInterface $connection): string
    {
        return (string) $connection->fetchOne('select note');
    }
}

abstract class AbstractNoteReader
{
    abstract public function read(int $id): string;
}

final class ListReader
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly SearchCriteriaInterface $criteria,
    ) {
    }

    public function total(): int
    {
        return $this->products->getList($this->criteria)->getTotalCount();
    }
}

final class MemoReader
{
    /** @var array<int, string> */
    private array $notes = [];

    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function cached(int $id): string
    {
        return $this->notes[$id] ??= (string) $this->connection->fetchOne('select note where id = ' . $id);
    }
}

final class MemoReaderFactory
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function create(): MemoReader
    {
        return new MemoReader($this->connection);
    }
}

final class PlainReader
{
    public function format(int $id): string
    {
        return '#' . $id;
    }
}

final class OuterReader
{
    public function __construct(private readonly NoteReader $inner)
    {
    }

    public function outer(int $id): string
    {
        return $this->inner->read($id);
    }
}

final class DeferringReader
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function later(int $id): \Closure
    {
        return fn (): string => (string) $this->connection->fetchOne('select note where id = ' . $id);
    }
}

final class CartReader
{
    public function __construct(private readonly \Magento\Quote\Api\CartRepositoryInterface $carts)
    {
    }

    public function cartOf(\Magento\Quote\Api\Data\CartItemInterface $item): object
    {
        return $this->carts->get($item->getQuoteId());
    }
}

interface LocalRepositoryInterface
{
    public function getById(int $id): Product;
}

final class LocalRepository implements LocalRepositoryInterface
{
    public function __construct(private readonly Product $product)
    {
    }

    public function getById(int $id): Product
    {
        return $this->product->load($id);
    }
}

final class FallbackReader
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    public function note(?string $known): string
    {
        return $known ?? (string) $this->connection->fetchOne('select note');
    }
}

namespace Acme\Promo\Resolver;

use Acme\Promo\Reader;
use Magento\Framework\GraphQl\Query\ResolverInterface;

final class ViaDataGetter implements ResolverInterface
{
    public function __construct(private readonly Reader\DataItem $item)
    {
    }

    public function resolve(): string
    {
        return $this->item->getProduct()->getName() . $this->item->note() . $this->item->other();
    }
}

final class ViaMemoInResolver implements ResolverInterface
{
    private ?string $group = null;

    public function __construct(private readonly Reader\NoteReader $reader)
    {
    }

    public function resolve(): string
    {
        if (null === $this->group) {
            $this->group = $this->reader->read(1);
        }

        return $this->group;
    }
}

/** Kept per id: one query per distinct id, so one per element. */
final class ViaMemoPerIdInResolver implements ResolverInterface
{
    /** @var array<int, string> */
    private array $names = [];

    public function __construct(private readonly Reader\NoteReader $reader)
    {
    }

    /** @param array{id: int} $value */
    public function resolve(array $value): string
    {
        return $this->names[$value['id']] ??= $this->reader->read($value['id']);
    }

    public function lazily(int $id): string
    {
        if (!isset($this->names[$id])) {
            $this->names[$id] = $this->reader->read($id);
        }

        return $this->names[$id];
    }
}

namespace Acme\Promo\Reader;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\DB\Adapter\AdapterInterface;

/** A model that keeps what it loads in its own data, as Magento's quote and wish list items do. */
final class DataItem
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly AdapterInterface $connection,
    ) {
    }

    public function getProduct(): Product
    {
        $product = $this->_getData('product');
        if ($product === null) {
            $product = $this->products->getById(1);
            $this->setProduct($product);
        }

        return $product;
    }

    public function note(): string
    {
        if (!$this->hasData('note')) {
            $this->setData('note', (string) $this->connection->fetchOne('select note'));
        }

        return (string) $this->getData('note');
    }

    /** Reads one key and sets another: nothing is kept for the next call. */
    public function other(): string
    {
        if ($this->getData('other') === null) {
            $this->setData('different', (string) $this->connection->fetchOne('select other'));
        }

        return (string) $this->getData('other');
    }

    public function _getData(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function getData(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function hasData(string $key): bool
    {
        return isset($this->data[$key]);
    }

    public function setData(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }

    public function setProduct(Product $product): self
    {
        return $this->setData('product', $product);
    }
}

/** A numeric key: PHP turns '0' into an integer array key. */
final class NumericKeyItem
{
    public function first(): mixed
    {
        if (!$this->hasData('0')) {
            $this->setData('0', 1);
        }

        return $this->getData('0');
    }
}
