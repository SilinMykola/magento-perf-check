<?php

declare(strict_types=1);

namespace Acme\Rules\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class ElseBranch implements ObserverInterface
{
    public function __construct(private readonly \Acme\Rules\Model\Config $config)
    {
    }

    public function execute(Observer $observer)
    {
        if ($observer->getElementName() == 'header') {
            $observer->getTransport()->setOutput($this->config->getNote());
        } else {
            $this->config->countRender();
        }
    }
}
