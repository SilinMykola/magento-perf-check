<?php

declare(strict_types=1);

namespace Acme\Rules\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class ConfigFirst implements ObserverInterface
{
    public function __construct(private readonly \Acme\Rules\Model\Config $config)
    {
    }

    public function execute(Observer $observer)
    {
        if ($this->config->getMode() !== 'full') {
            return;
        }
        if ($observer->getElementName() !== 'header') {
            return;
        }
        $observer->getTransport()->setOutput($this->config->getNote());
    }
}
