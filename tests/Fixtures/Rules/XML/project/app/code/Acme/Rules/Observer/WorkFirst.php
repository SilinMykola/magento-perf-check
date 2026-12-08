<?php

declare(strict_types=1);

namespace Acme\Rules\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class WorkFirst implements ObserverInterface
{
    public function __construct(private readonly \Acme\Rules\Model\Config $config)
    {
    }

    public function execute(Observer $observer)
    {
        $note = $this->getNote();
        if ($observer->getElementName() == 'header') {
            $observer->getTransport()->setOutput($note);
        }
    }

    private function getNote(): string
    {
        return $this->config->getNote();
    }
}
