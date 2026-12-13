<?php

declare(strict_types=1);

namespace Acme\Rules\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class LoadsFirst implements ObserverInterface
{
    public function execute(Observer $observer)
    {
        $items = $observer->getEvent()->getCollection()->load();
        if ($observer->getElementName() == 'header') {
            $observer->getTransport()->setOutput((string) count($items));
        }
    }
}
