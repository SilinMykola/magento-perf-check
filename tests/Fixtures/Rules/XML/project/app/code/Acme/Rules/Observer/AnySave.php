<?php

declare(strict_types=1);

namespace Acme\Rules\Observer;

use Magento\Catalog\Model\Product;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/** X-EVT-02 stays a warning, even though execute() checks the object first. */
class AnySave implements ObserverInterface
{
    public function __construct(private readonly \Acme\Rules\Model\Config $config)
    {
    }

    public function execute(Observer $observer)
    {
        $object = $observer->getEvent()->getObject();
        if (!$object instanceof Product) {
            return;
        }
        $this->config->countRender();
    }
}
