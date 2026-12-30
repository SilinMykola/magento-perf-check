<?php

declare(strict_types=1);

namespace AdapterInLoopFixture;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

final class Example
{
    private const TABLES = ['a', 'b'];

    public function __construct(private AdapterInterface $connection, private object $batch, private object $unknown)
    {
    }

    /** @param list<string> $urls */
    public function perItem(array $urls): void
    {
        foreach ($urls as $url) {
            $select = $this->connection->select()->from('blog_post', 'post_id')->where('identifier = ?', $url);
            $this->connection->fetchOne($select);
            $this->connection->insert('blog_log', ['url' => $url]);
        }
        array_map(fn (string $url) => $this->connection->fetchOne('SELECT 1 FROM t WHERE url = :url'), $urls);
        for ($i = 0; $i < count($urls); $i++) {
            $this->connection->update('blog_post', ['seen' => 1], ['identifier = ?' => $urls[$i]]);
        }
    }

    /** @param list<string> $urls */
    public function leavesTheLoop(array $urls): ?string
    {
        foreach ($urls as $url) {
            return $this->connection->fetchOne('SELECT 1 FROM t');
        }

        return null;
    }

    /** @param list<string> $names */
    public function eachItemIsATable(array $names, string $column): void
    {
        foreach ($names as $name) {
            $table = 'entity_' . $name;
            $select = $this->connection->select()->from($table);
            $this->connection->fetchAll($select);
            $this->connection->fetchAll("SELECT * FROM {$table}");
            $this->connection->delete($table, ['id = ?' => 1]);
            // Another column in each iteration.
            $this->connection->fetchCol($this->connection->select()->from('flat', [$name]));
        }
    }

    public function writtenInTheCode(): void
    {
        foreach (['a', 'b'] as $code) {
            $this->connection->fetchOne($this->connection->select()->from('t')->where('code = ?', $code));
        }
        foreach (self::TABLES as $code) {
            $this->connection->insert('t', ['code' => $code]);
        }
    }

    /**
     * @param iterable<Select> $selects
     * @param list<list<int>> $chunks
     */
    public function batches(iterable $selects, array $chunks, string $field): void
    {
        foreach ($selects as $select) {
            // The iterated expression runs once per batch, not per row.
            foreach ($this->connection->fetchAll($select) as $row) {
                $ids[] = $row['id'];
            }
        }
        foreach ($chunks as $ids) {
            $this->connection->fetchAll($this->connection->select()->from('t')->where('id IN (?)', $ids));
            $where = [$field . ' IN (?)' => $ids];
            $this->connection->delete('t', $where);
        }
        foreach (array_chunk($chunks, 100) as $rows) {
            $this->connection->insert('t', $rows);
        }
        foreach ($this->batch->getItems($chunks, 500) as $rows) {
            $this->connection->delete('t', ['id' => $rows]);
            // Empties the table.
            $this->connection->delete('tmp');
        }
    }

    /** @param list<array<string, mixed>> $entries */
    public function needsTheNewId(array $entries): void
    {
        foreach ($entries as $entry) {
            $this->connection->insert('entry', $entry);
            $id = $this->connection->lastInsertId();
            foreach ($entry['children'] as $child) {
                $this->connection->insert('child', ['parent' => $id, 'text' => $child]);
            }
        }
    }

    /** @param list<string> $urls */
    public function notAnAdapterQuery(array $urls): void
    {
        foreach ($urls as $url) {
            $this->unknown->fetchOne($url);
            $this->unknown->insert('t', []);
            // DDL and writes too: not told apart.
            $this->connection->query('OPTIMIZE TABLE t');
        }
        $this->connection->fetchAll('SELECT 1');
        foreach ($this->connection->fetchAll('SELECT 1') as $row) {
            unset($row);
        }
    }

    /**
     * @param list<list<string>> $tables
     */
    public function rowsOfEachTable(array $tables): void
    {
        foreach ($tables as $table => $codes) {
            foreach ($codes as $code) {
                $this->connection->fetchOne($this->connection->select()->from('entity_' . $table)->where('code = ?', $code));
            }
        }
    }
}

abstract class OwnAdapter implements AdapterInterface
{
    public function insertMultiple(string $table, array $data): int
    {
        foreach ($data as $row) {
            $this->insert($table, $row);
        }

        return count($data);
    }
}

final class IteratedExpression
{
    /**
     * @param list<string> $names
     * @param list<int> $ids
     */
    public function run(AdapterInterface $connection, array $names, array $ids): void
    {
        foreach ($names as $name) {
            // Runs once per table: the inner loop only walks its rows.
            foreach ($connection->fetchAll($connection->select()->from('entity_' . $name)) as $row) {
                unset($row);
            }
        }
        foreach ($ids as $id) {
            $connection->delete('tmp_table');
        }
    }
}

final class SameStatementAgain
{
    /**
     * @param list<list<Select>> $groups
     * @param list<int> $ids
     */
    public function run(AdapterInterface $connection, array $groups, array $ids): void
    {
        foreach ($groups as $selects) {
            foreach ($selects as $select) {
                $connection->fetchOne($select);
                foreach ($ids as $id) {
                    $connection->fetchOne($select, ['id' => $id]);
                }
            }
        }
    }
}
