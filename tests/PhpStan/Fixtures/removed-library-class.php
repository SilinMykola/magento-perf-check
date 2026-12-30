<?php

declare(strict_types=1);

namespace RemovedLibraryFixture;

use Laminas\Mime\Mime;
use Laminas\Mime\Part;
use Zend_Validate;

class Uses
{
    /** @throws \Zend_Validate_Exception a doc comment loads nothing */
    public function run(?\Zend_Date $date, string $email): string
    {
        Zend_Validate::is($email, 'EmailAddress');
        $part = new Part($email);
        $part->encoding = Mime::ENCODING_BASE64;
        $client = new \Zend_Http_Client();
        try {
            $client->request(\Zend_Http_Client::GET);
        } catch (\Zend_Http_Client_Exception $e) {
            return \Zend_Json::class;
        }

        return $date instanceof \Zend_Date ? 'date' : '';
    }
}

class Validator extends \Zend_Validate_Abstract
{
}

class KeptParts
{
    /** @return list<mixed> */
    public function run(): array
    {
        return [new \Zend_Db_Expr('NOW()'), new \Zend_Pdf(), \Zend_Cache::CLEANING_MODE_ALL, new \Laminas\Http\Client()];
    }
}

class SupportsBothVersions
{
    public function run(string $data): mixed
    {
        if (class_exists(\Symfony\Component\Mime\Part\DataPart::class)) {
            return null;
        }

        return $this->laminasPart($data);
    }

    private function laminasPart(string $data): object
    {
        return new Part($data);
    }
}

class ChecksTheVersion
{
    public function run(object $helper, string $data): mixed
    {
        return $helper->versionCompare('2.4.8') ? null : new Part($data);
    }
}

interface Rule extends \Zend_Validate_Interface
{
}

enum Encoding: string implements \Zend_Filter_Interface
{
    case Base64 = 'base64';
}

/** getVersion() of an API says nothing about the Magento it runs on. */
class ReadsAnotherVersion
{
    public function run(object $api): object
    {
        return new \Zend_Date($api->getVersion());
    }
}

class ReadsTheMagentoVersion
{
    public function __construct(private object $productMetadata)
    {
    }

    public function run(): ?object
    {
        return $this->productMetadata->getVersion() < '2.4.6' ? new \Zend_Date() : null;
    }
}

/** The check in the inner class does not guard the outer one. */
class OuterClass
{
    public function run(): object
    {
        new \Zend_Currency();

        return new class () {
            public function run(): ?object
            {
                return class_exists('Zend_Locale') ? new \Zend_Locale() : null;
            }
        };
    }
}

class ReadsItThroughAnotherName
{
    public function __construct(private \Magento\Framework\App\ProductMetadataInterface $app)
    {
    }

    public function run(): ?object
    {
        return $this->app->getVersion() < '2.4.6' ? new \Zend_Date() : null;
    }
}

class ReadsOtherMetadata
{
    public function run(object $fileMetadata): object
    {
        return new \Zend_Locale($fileMetadata->getVersion());
    }
}

namespace RemovedLibraryFixture\Aliased;

use function class_exists as has;

class ChecksThroughAnAlias
{
    public function run(): ?object
    {
        return has('Zend_Date') ? new \Zend_Date() : null;
    }
}
