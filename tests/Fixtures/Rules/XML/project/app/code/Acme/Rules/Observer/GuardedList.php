<?php

declare(strict_types=1);

namespace Acme\Rules\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class GuardedList implements ObserverInterface
{
    public function __construct(private readonly \Acme\Rules\Model\Config $config)
    {
    }

    public function execute(Observer $observer)
    {
        $name = $observer->getEvent()->getElementName();
        if (!in_array($name, ['header', 'footer'], true) || !$this->config->isEnabled()) {
            return;
        }
        $observer->getTransport()->setOutput($this->config->getNote());
    }
}
