<?php

declare(strict_types=1);

namespace BatchResolverInLoopFixture;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\GraphQl\Query\Resolver\BatchResolverInterface;

/** A batch resolver receives all requests at once; a query per request in its loop is still N+1. */
final class DispatchNote implements BatchResolverInterface
{
    public function __construct(private readonly ProductRepositoryInterface $productRepository)
    {
    }

    /**
     * @param list<array{entity_id: int}> $requests
     * @return list<string>
     */
    public function resolve(array $requests): array
    {
        $notes = [];
        foreach ($requests as $request) {
            $notes[] = (string) $this->productRepository->getById($request['entity_id'])->getName();
        }

        return $notes;
    }
}
