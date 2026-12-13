<?php

declare(strict_types=1);

namespace Acme\Promo\Resolver;

use Acme\Promo\Api;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\ClientInterface as GuzzleInterface;
use Laminas\Http\Client as Laminas;
use Magento\Framework\HTTP\Adapter\Curl as CurlAdapter;
use Magento\Framework\HTTP\AsyncClientInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Psr\Http\Client\ClientInterface as PsrClient;

final class HttpEach implements ResolverInterface
{
    public function __construct(
        private readonly Curl $curl,
        private readonly Laminas $laminas,
        private readonly GuzzleInterface $guzzleInterface,
        private readonly Guzzle $guzzle,
        private readonly PsrClient $psr,
        private readonly CurlAdapter $adapter,
        private readonly AsyncClientInterface $async,
    ) {
    }

    public function resolve(): void
    {
        $this->curl->setHeaders([]);
        $this->curl->get('https://stock.example/1');
        $this->curl->post('https://stock.example/1', []);
        $this->curl->getBody();
        $this->laminas->send();
        $this->laminas->dispatch(new \stdClass());
        $this->guzzleInterface->send(new \stdClass());
        $this->guzzleInterface->request('GET', 'https://stock.example/1');
        $this->guzzleInterface->requestAsync('GET', 'https://stock.example/1');
        $this->guzzle->get('https://stock.example/1');
        $this->guzzle->post('https://stock.example/1');
        $this->guzzle->head('https://stock.example/1');
        $this->guzzle->put('https://stock.example/1');
        $this->guzzle->patch('https://stock.example/1');
        $this->guzzle->delete('https://stock.example/1');
        $this->guzzle->getAsync('https://stock.example/1');
        $this->psr->sendRequest(new \stdClass());
        $this->adapter->read();
        $this->adapter->multiRequest(['https://stock.example/1']);
        $this->async->request(new \stdClass());
    }
}

final class HttpViaApi implements ResolverInterface
{
    public function __construct(private readonly Api\StockApi $api)
    {
    }

    public function resolve(): object
    {
        return $this->api->fetch(1);
    }
}

final class HttpViaKeptApi implements ResolverInterface
{
    public function __construct(private readonly Api\StockApi $api)
    {
    }

    public function resolve(): object
    {
        return $this->api->cached();
    }
}

/** A client that sends through another client is reported once, where the resolver calls it. */
final class HttpWrapped implements ResolverInterface
{
    public function __construct(private readonly Api\WrappedCurl $curl)
    {
    }

    public function resolve(): void
    {
        $this->curl->get('https://stock.example/1');
    }
}

namespace Acme\Promo\Api;

use GuzzleHttp\ClientInterface;

final class StockApi
{
    private ?object $stock = null;

    public function __construct(private readonly ClientInterface $client)
    {
    }

    public function fetch(int $id): object
    {
        return $this->client->request('GET', 'https://stock.example/' . $id);
    }

    public function cached(): object
    {
        return $this->stock ??= $this->client->request('GET', 'https://stock.example/all');
    }
}

/** Not a resolver: P-LOOP-12 counts database queries only. */
final class StockSync
{
    public function __construct(private readonly StockApi $api)
    {
    }

    /** @param list<int> $ids */
    public function run(array $ids): void
    {
        foreach ($ids as $id) {
            $this->api->fetch($id);
        }
    }
}

final class WrappedCurl extends \Magento\Framework\HTTP\Client\Curl
{
    public function __construct(private readonly \Laminas\Http\Client $client)
    {
    }

    public function get($uri): void
    {
        $this->client->send();
    }
}
