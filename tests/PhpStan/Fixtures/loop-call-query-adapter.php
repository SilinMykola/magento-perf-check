<?php

declare(strict_types=1);

namespace LoopCallQueryAdapterFixture;

use Magento\Framework\DB\Adapter\AdapterInterface;

/** An adapter fetch counts for X-GQL-02, not for P-LOOP-12, which keeps to P-LOOP-01, P-LOOP-09 and P-LOOP-10. */
final class Notes
{
    public function __construct(private readonly AdapterInterface $connection)
    {
    }

    /**
     * @param list<int> $ids
     * @return list<string>
     */
    public function all(array $ids): array
    {
        $notes = [];
        foreach ($ids as $id) {
            $notes[] = $this->note($id);
        }

        return $notes;
    }

    private function note(int $id): string
    {
        return (string) $this->connection->fetchOne('select note where id = ' . $id);
    }
}
