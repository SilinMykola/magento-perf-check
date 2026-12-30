<?php

declare(strict_types=1);

namespace HttpClientTimeoutFixture {

    use Magento\Framework\HTTP\Client\Curl;
    use Magento\Framework\HTTP\Client\CurlFactory;
    use Magento\Framework\HTTP\ClientInterface;

    class NoTimeout
    {
        public function __construct(private Curl $curl, private CurlFactory $factory, private ClientInterface $client)
        {
        }

        public function run(Curl $given, object $helper): void
        {
            $this->curl->setOption(CURLOPT_PORT, 8443);
            $this->curl->setOptions([CURLOPT_FOLLOWLOCATION => true]);
            $this->curl->get('https://example.com');
            $this->client->post('https://example.com', []);
            $curl = $this->factory->create();
            $curl->get('https://example.com');
            // The caller, or the helper, may have set a timeout.
            $given->get('https://example.com');
            /** @var Curl $configured */
            $configured = $helper->getClient();
            $configured->get('https://example.com');
            $this->curl->getBody();
        }
    }

    class SetsTimeout
    {
        public function __construct(private Curl $curl)
        {
            $this->curl->setTimeout(5);
        }

        public function run(): void
        {
            $this->curl->get('https://example.com');
        }
    }

    class SetsCurlOption
    {
        public function __construct(private Curl $curl)
        {
        }

        public function run(): void
        {
            $this->curl->setOption(CURLOPT_TIMEOUT_MS, 800);
            $this->curl->get('https://example.com');
        }
    }

    class OptionsFromElsewhere
    {
        public function __construct(private Curl $curl)
        {
        }

        /** @param array<int, mixed> $options */
        public function run(array $options): void
        {
            $this->curl->setOptions($options);
            $this->curl->get('https://example.com');
        }
    }

    class Downloads
    {
        public function __construct(private Curl $curl)
        {
        }

        public function run(mixed $file): void
        {
            $this->curl->setOption(CURLOPT_FILE, $file);
            $this->curl->get('https://example.com/database.zip');
        }
    }

    class OwnClient extends Curl
    {
    }

    abstract class Base
    {
        public function __construct(protected Curl $curl)
        {
        }
    }

    class Child extends Base
    {
        public function __construct(private OwnClient $own, Curl $curl)
        {
            parent::__construct($curl);
        }

        public function run(): void
        {
            $this->own->get('https://example.com');
            $this->curl->get('https://example.com');
        }
    }

    class NewClient
    {
        public function run(?object $helper): object
        {
            (new Curl())->get('https://example.com');
            /** @var Curl $configured */
            $configured = $helper?->getClient();
            $configured->get('https://example.com');

            return new class (new Curl()) {
                public function __construct(private Curl $curl)
                {
                    $this->curl->setTimeout(5);
                }
            };
        }
    }
}

namespace HttpClientTimeoutFixture\Controller\Adminhtml {

    use Magento\Framework\HTTP\Client\Curl;

    class Version
    {
        public function __construct(private Curl $curl)
        {
        }

        public function execute(): void
        {
            $this->curl->get('https://example.com');
        }
    }
}
