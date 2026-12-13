<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silin\MagentoPerfCheck\PhpStan\CollectionForeachCollector;
use Silin\MagentoPerfCheck\PhpStan\MemoizingMethodCollector;
use Silin\MagentoPerfCheck\PhpStan\ProjectIndexProvider;
use Silin\MagentoPerfCheck\PhpStan\QueryCallCollector;
use Silin\MagentoPerfCheck\PhpStan\ResolverCallCollector;
use Silin\MagentoPerfCheck\PhpStan\Rule\ResolverCallQueryRule;

/**
 * @extends RuleTestCase<ResolverCallQueryRule>
 */
final class ResolverCallQueryRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ResolverCallQueryRule();
    }

    protected function getCollectors(): array
    {
        return [
            new QueryCallCollector($this->createReflectionProvider()),
            new CollectionForeachCollector($this->createReflectionProvider()),
            new MemoizingMethodCollector(),
            new ResolverCallCollector($this->createReflectionProvider(), self::getContainer()->getByType(ProjectIndexProvider::class)),
        ];
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon', __DIR__ . '/../Fixtures/index/indexed-project.neon'];
    }

    public function testMethodsThatQueryCalledFromResolvers(): void
    {
        $fetchOne = 'Magento\Framework\DB\Adapter\AdapterInterface::fetchOne()';

        $this->analyse([__DIR__ . '/../Fixtures/resolver-call-query.php'], [
            [self::message('NoteReader::read', 'via_reader', $fetchOne, 334), 19],
            [self::message('ProductReader::name', 'via_repository_reader', 'Magento\Catalog\Api\ProductRepositoryInterface::getById()', 358), 31],
            [self::message('RowReader::count', 'via_collection_reader', 'foreach over Magento\Framework\Data\Collection\AbstractDb', 371), 43],
            [self::message('ListReader::total', 'via_list_reader', 'Magento\Catalog\Api\ProductRepositoryInterface::getList()', 438), 55],
            // A kept result does not help when each element gets a new object.
            [self::message('MemoReader::cached', 'via_new_memo_reader', $fetchOne, 453), 68],
            [self::message('StaticReader::read', 'via_static_call', $fetchOne, 419), 260],
            [self::message('NoteReader::read', 'via_nullsafe', $fetchOne, 334), 272],
            // getProduct() and note() keep their result in the model's data; other() sets another key.
            [self::message('DataItem::other', 'via_data_getter', $fetchOne, 645), 555],
            [self::message('NoteReader::read', 'via_memo_per_id', $fetchOne, 334), 590],
            [self::message('NoteReader::read', 'via_memo_per_id', $fetchOne, 334), 596],
        ]);
    }

    public function testMethodsThatMakeHttpRequests(): void
    {
        // The request kept in a property (cached()) is left out.
        $this->analyse([__DIR__ . '/../Fixtures/resolver-http-request.php'], [
            [
                '[X-GQL-02] Acme\Promo\Api\StockApi::fetch() makes an HTTP request in the resolver of ProductInterface.http_via_api, '
                . 'a field on a type returned inside a list: it calls GuzzleHttp\ClientInterface::request() on line 106 of resolver-http-request.php, '
                . 'one request per list element. Implement BatchResolverInterface, or collect the ids and load them once in a deferred value.',
                63,
            ],
        ]);
    }

    public function testCallsAfterTheParentValueAndOnItemsInALoop(): void
    {
        // The reader call follows a return of the value the parent filled; getProduct() keeps the product in each item's data.
        $this->analyse([__DIR__ . '/../Fixtures/resolver-prefilled-value.php'], [
            [self::message('KeptItem::cachedName', 'items_in_loop', 'Magento\Framework\DB\Adapter\AdapterInterface::fetchOne()', 213, 'resolver-prefilled-value.php'), 139],
            [self::message('KeptItem::getProduct', 'new_item', 'Magento\Framework\DB\Adapter\AdapterInterface::fetchOne()', 203, 'resolver-prefilled-value.php'), 155],
        ]);
    }

    private static function message(string $method, string $field, string $query, int $line, string $file = 'resolver-call-query.php'): string
    {
        return sprintf(
            '[X-GQL-02] Acme\Promo\Reader\%s() runs a query in the resolver of ProductInterface.%s, a field on a type returned inside a list: '
            . 'it runs %s on line %d of %s, one query per list element. '
            . 'Implement BatchResolverInterface, or collect the ids and load them once in a deferred value.',
            $method,
            $field,
            $query,
            $line,
            $file,
        );
    }
}
