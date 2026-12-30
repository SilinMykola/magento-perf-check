<?php

declare(strict_types=1);

namespace AdapterInLoopFixture\Setup;

use Magento\Framework\DB\Adapter\AdapterInterface;

final class AdapterPatch
{
    /** @param list<string> $paths */
    public function apply(AdapterInterface $connection, array $paths): void
    {
        foreach ($paths as $path) {
            $connection->fetchOne('SELECT value FROM core_config_data');
            $connection->update('core_config_data', ['value' => 1], ['path = ?' => $path]);
        }
    }
}
