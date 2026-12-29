<?php

// Minimal stand-ins for the HTTP clients X-GQL-02 counts. Only the type hierarchy and the
// methods the fixtures call matter.

declare(strict_types=1);

namespace Magento\Framework\HTTP {
    interface ClientInterface
    {
        /** @param string $uri */
        public function get($uri): void;

        /**
         * @param string $uri
         * @param array<string, mixed>|string $params
         */
        public function post($uri, $params): void;

        /** @param array<string, string> $headers */
        public function setHeaders($headers): void;

        public function getBody(): string;
    }

    interface AsyncClientInterface
    {
        public function request(object $request): object;
    }
}

namespace Magento\Framework\HTTP\Client {
    class Curl implements \Magento\Framework\HTTP\ClientInterface
    {
        public function get($uri): void
        {
        }

        public function post($uri, $params): void
        {
        }

        public function setHeaders($headers): void
        {
        }

        public function getBody(): string
        {
            return '';
        }

        public function setTimeout(int $value): void
        {
        }

        /** @param mixed $value */
        public function setOption(int $name, $value): void
        {
        }

        /** @param array<int, mixed> $options */
        public function setOptions(array $options): void
        {
        }
    }

    class CurlFactory
    {
        public function create(): Curl
        {
            return new Curl();
        }
    }
}

namespace Magento\Framework\HTTP\Adapter {
    class Curl
    {
        public function read(): string
        {
            return '';
        }

        /**
         * @param list<string> $urls
         * @return array<string, string>
         */
        public function multiRequest($urls): array
        {
            return [];
        }
    }
}

namespace Laminas\Http {
    class Client
    {
        public function send(?object $request = null): object
        {
            return new \stdClass();
        }

        public function dispatch(object $request, ?object $response = null): object
        {
            return new \stdClass();
        }
    }
}

namespace Psr\Http\Client {
    interface ClientInterface
    {
        public function sendRequest(object $request): object;
    }
}

namespace GuzzleHttp {
    interface ClientInterface
    {
        /** @param array<string, mixed> $options */
        public function send(object $request, array $options = []): object;

        /** @param array<string, mixed> $options */
        public function request(string $method, string $uri, array $options = []): object;

        /** @param array<string, mixed> $options */
        public function requestAsync(string $method, string $uri, array $options = []): object;
    }

    class Client implements ClientInterface, \Psr\Http\Client\ClientInterface
    {
        public function send(object $request, array $options = []): object
        {
            return new \stdClass();
        }

        public function request(string $method, string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        public function requestAsync(string $method, string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        public function sendRequest(object $request): object
        {
            return new \stdClass();
        }

        /** @param array<string, mixed> $options */
        public function get(string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        /** @param array<string, mixed> $options */
        public function post(string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        /** @param array<string, mixed> $options */
        public function head(string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        /** @param array<string, mixed> $options */
        public function put(string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        /** @param array<string, mixed> $options */
        public function patch(string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        /** @param array<string, mixed> $options */
        public function delete(string $uri, array $options = []): object
        {
            return new \stdClass();
        }

        /** @param array<string, mixed> $options */
        public function getAsync(string $uri, array $options = []): object
        {
            return new \stdClass();
        }
    }
}
