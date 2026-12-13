<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use Silin\MagentoPerfCheck\PhpStan\ProjectIndexProvider;
use Silin\MagentoPerfCheck\PhpStan\Rule\ResolverQueryRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ResolverQueryRule>
 */
final class ResolverQueryRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ResolverQueryRule($this->createReflectionProvider(), self::getContainer()->getByType(ProjectIndexProvider::class));
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon', __DIR__ . '/../Fixtures/index/indexed-project.neon'];
    }

    public function testFixture(): void
    {
        $message = $this->message(...);
        $brand = 'ProductInterface.brand';

        $this->analyse([__DIR__ . '/../Fixtures/resolver-query.php'], [
            [$message('Magento\Catalog\Api\ProductRepositoryInterface::getById()', $brand), 32],
            [$message('Magento\Catalog\Api\ProductRepositoryInterface::get()', $brand), 33],
            [$message('Magento\Catalog\Api\ProductRepositoryInterface::getList()', $brand), 34],
            [$message('Magento\Catalog\Model\Product::load()', $brand), 35],
            [$message('Magento\Framework\DB\Adapter\AdapterInterface::fetchAll()', $brand), 36],
            [$message('Magento\Framework\Data\Collection\AbstractDb::getSize()', $brand), 37],
            [$message('Magento\Catalog\Api\ProductRepositoryInterface::getById()', $brand), 44],
            [$message('Magento\Framework\Model\ResourceModel\Db\AbstractDb::load()', $brand), 45],
            [$message('Magento\Framework\Data\Collection\AbstractDb::getSize()', 'ProductInterface.brand_deferred'), 132],
            [$message('Magento\Framework\Data\Collection\AbstractDb::load()', 'ProductInterface.brand_foreach_load'), 155],
            [$message('Magento\Catalog\Api\ProductRepositoryInterface::getById()', 'Shared.shared'), 196],
            [$message('Magento\Customer\Model\ResourceModel\Customer::load()', 'ProductInterface.brand_eav'), 223],
            [$message('Magento\Quote\Api\CartRepositoryInterface::get()', 'ProductInterface.brand_cart'), 241],
            [$message('Magento\Quote\Api\CartRepositoryInterface::get()', 'ProductInterface.brand_cart'), 242],
        ]);
    }

    public function testQueriesOfResolversThatCallOtherClasses(): void
    {
        // Only queries in the resolver classes; ResolverCallQueryRule reports the calls into readers.
        $this->analyse([__DIR__ . '/../Fixtures/resolver-call-query.php'], [
            [$this->message('Magento\Framework\DB\Adapter\AdapterInterface::fetchOne()', 'ProductInterface.via_own_method'), 184],
            [$this->message('Acme\Promo\Reader\LocalRepository::getById()', 'ProductInterface.via_local_repository'), 210],
            [$this->message('Magento\Framework\DB\Adapter\AdapterInterface::fetchOne()', 'ProductInterface.direct_note'), 296],
        ]);
    }

    public function testHttpRequestsOfEachClient(): void
    {
        // setHeaders(), getBody() and the asynchronous calls send nothing that blocks the element.
        $this->analyse([__DIR__ . '/../Fixtures/resolver-http-request.php'], [
            [$this->request('Magento\\Framework\\HTTP\\Client\\Curl::get()'), 33],
            [$this->request('Magento\\Framework\\HTTP\\Client\\Curl::post()'), 34],
            [$this->request('Laminas\\Http\\Client::send()'), 36],
            [$this->request('Laminas\\Http\\Client::dispatch()'), 37],
            [$this->request('GuzzleHttp\\ClientInterface::send()'), 38],
            [$this->request('GuzzleHttp\\ClientInterface::request()'), 39],
            [$this->request('GuzzleHttp\\Client::get()'), 41],
            [$this->request('GuzzleHttp\\Client::post()'), 42],
            [$this->request('GuzzleHttp\\Client::head()'), 43],
            [$this->request('GuzzleHttp\\Client::put()'), 44],
            [$this->request('GuzzleHttp\\Client::patch()'), 45],
            [$this->request('GuzzleHttp\\Client::delete()'), 46],
            [$this->request('Psr\\Http\\Client\\ClientInterface::sendRequest()'), 48],
            [$this->request('Magento\\Framework\\HTTP\\Adapter\\Curl::read()'), 49],
            [$this->request('Magento\\Framework\\HTTP\\Adapter\\Curl::multiRequest()'), 50],
            [$this->request('Acme\\Promo\\Api\\WrappedCurl::get()', 'http_wrapped'), 88],
        ]);
    }

    public function testQueriesAfterReturningTheValueTheParentFilled(): void
    {
        $fetchOne = 'Magento\Framework\DB\Adapter\AdapterInterface::fetchOne()';

        $this->analyse([__DIR__ . '/../Fixtures/resolver-prefilled-value.php'], [
            [$this->message($fetchOne, 'ProductInterface.prefilled_children'), 23],
            [$this->message($fetchOne, 'ProductInterface.prefilled_other'), 61],
            [$this->message($fetchOne, 'ProductInterface.prefilled_returns_null'), 77],
            [$this->message($fetchOne, 'ProductInterface.prefilled_tests_other'), 93],
            [$this->message($fetchOne, 'ProductInterface.prefilled_other_method'), 109],
            [$this->message($fetchOne, 'ProductInterface.prefilled_in_args'), 125],
            [$this->message($fetchOne, 'ProductInterface.prefilled_with_other_check'), 171],
        ]);
    }

    private function request(string $call, string $field = 'http_each'): string
    {
        return sprintf(
            '[X-GQL-02] %s makes an HTTP request in the resolver of ProductInterface.%s, a field on a type returned inside a list: one request per list element. '
            . 'Implement BatchResolverInterface, or collect the ids and load them once in a deferred value.',
            $call,
            $field,
        );
    }

    private function message(string $query, string $field): string
    {
        return sprintf(
            '[X-GQL-02] %s runs a query in the resolver of %s, a field on a type returned inside a list: one query per list element. '
            . 'Implement BatchResolverInterface, or collect the ids and load them once in a deferred value.',
            $query,
            $field,
        );
    }
}
