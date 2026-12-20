<?php

declare(strict_types = 1);

namespace Framework\Database\Query;

use InvalidArgumentException;

class QueryBuilder
{
    private array $select = [];
    private string $from = '';
    private array $joins = [];
    private array $joinSelect = [];
    private array $where = [];
    private array $orderBy = [];

    public function __construct(string $table)
    {
        $this->from = $table;
    }

    public static function new(string $table): self
    {
        return new QueryBuilder($table);
    }

    /** Add a column to the select `SELECT` part */
    public function select(string $column): self
    {
        $this->select[] = $column;
        return $this;
    }

    /**
     * Add an LEFT JOIN from the joined table's column to a base-table column.
     * Selected columns may use `column AS alias` to avoid result-name conflicts.
     */
    public function join(string $table, string $joinColumn, string $ownColumn, string|array $selectColumns): self
    {
        $this->quoteIdentifier($table);
        $this->quoteIdentifier($table . '.' . $joinColumn);
        $this->quoteIdentifier($this->from . '.' . $ownColumn);

        $selectedColumns = [];
        $columns = is_array($selectColumns) ? $selectColumns : [$selectColumns];
        foreach ($columns as $column) {
            if (!is_string($column) || !preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*)(?:\s+AS\s+([a-zA-Z_][a-zA-Z0-9_]*))?$/iD', trim($column), $matches)) {
                throw new InvalidArgumentException('Join select columns must be column names, optionally followed by an alias');
            }

            $selectColumn = $this->quoteIdentifier($table . '.' . $matches[1]);
            if (isset($matches[2])) {
                $selectColumn .= ' AS ' . $this->quoteIdentifier($matches[2]);
            }
            $selectedColumns[] = $selectColumn;
        }

        $this->joins[] = [
            'table' => $table,
            'joinColumn' => $joinColumn,
            'ownColumn' => $ownColumn,
        ];
        array_push($this->joinSelect, ...$selectedColumns);

        return $this;
    }

    /** Add a condition to the `WHERE` part */
    public function where(ColType $type, string $column, Condition $condition, mixed $value, WhereCombine $combine = WhereCombine::And): self
    {
        $this->where[] = ['type' => $type->value, 'column' => $column, 'condition' => $condition->value, 'value' => $value, 'combine' => $combine->value];
        return $this;
    }

    /** Add a column to the `ORDER BY` part */
    public function orderBy(string $column, SortOrder $sortOrder = SortOrder::Asc): self
    {
        $this->orderBy[] = ['column' => $column, 'sortOrder' => $sortOrder->value];
        return $this;
    }

    public function build(): string
    {
        $select = $this->select;
        if ($this->joins !== [] && $select === []) {
            $select[] = $this->quoteIdentifier($this->from) . '.*';
        }
        $select = array_merge($select, $this->joinSelect);
        $selectStr = $select === [] ? '*' : implode(', ', $select);

        $sql = 'SELECT ' . $selectStr . ' FROM ' . $this->quoteIdentifier($this->from) . ' ';

        foreach ($this->joins as $join) {
            $sql .= sprintf(
                'LEFT JOIN %s ON %s = %s ',
                $this->quoteIdentifier($join['table']),
                $this->quoteIdentifier($join['table'] . '.' . $join['joinColumn']),
                $this->quoteIdentifier($this->from . '.' . $join['ownColumn'])
            );
        }

        // WHERE conditions
        $sql .= $this->getWhereStr();

        // ORDER BY
        $sql .= $this->getOrderByStr();

        return trim($sql);
    }

    public function isWhereEmpty(): bool
    {
        return count($this->where) === 0;
    }

    public function getValues(): array
    {
        if ($this->isWhereEmpty()) {
            return [];
        }

        $values = [];
        /** @var array $column */
        foreach ($this->where as $column) {
            if ($column['type'] === 'null') {
                continue;
            }
            if (is_array($column['value'])) {
                foreach ($column['value'] as $value) {
                    $values[] = $value;
                }
            } else {
                $values[] = $column['value'];
            }
        }

        return $values;
    }

    public function getColTypes(): string
    {
        if ($this->isWhereEmpty()) {
            return '';
        }

        $types = '';
        /** @var array $column */
        foreach ($this->where as $column) {
            if ($column['type'] === 'null') {
                continue;
            }
            if (is_array($column['value'])) {
                foreach ($column['value'] as $value) {
                    $types .= $column['type'];
                }
            } else {
                $types .= $column['type'];
            }
        }

        return $types;
    }

    public function hasOrderBySection(): bool
    {
        return $this->getOrderByStr() !== '';
    }

    private function getWhereStr(): string
    {
        if ($this->isWhereEmpty()) {
            return '';
        }

        $isFirst = true;
        $conditions = '';
        /** @var array $column */
        foreach ($this->where as $column) {
            if (!$isFirst) {
                $conditions .= ' ' . $column['combine'] . ' ';
            } 
            if ($isFirst) {
                $isFirst = false;
            }
            $value = $column['type'] === 'null' ? 'NULL' : '?';
            if (is_array($column['value'])) {
                $value = '(' . implode(', ', array_fill(0, count($column['value']), '?')) . ')';
            }
            $conditions .= sprintf('%s %s %s',
                $this->quoteIdentifier($column['column']),
                $column['condition'],
                $value
            );
        }

        return 'WHERE ' . $conditions . ' ';
    }

    private function getOrderByStr(): string
    {
        if (count($this->orderBy) === 0) {
            return '';
        }

        $conditions = [];
        /** @var array $column */
        foreach ($this->orderBy as $column) {
            $conditions[] = sprintf('%s %s',
                $this->quoteIdentifier($column['column']),
                $column['sortOrder']
            );
        }

        return 'ORDER BY ' . implode(', ', $conditions) . ' ';
    }

    private function quoteIdentifier(string $identifier): string
    {
        $parts = explode('.', $identifier);
        foreach ($parts as $part) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $part)) {
                throw new InvalidArgumentException('Invalid SQL identifier: ' . $identifier);
            }
        }

        return implode('.', array_map(static fn(string $part): string => '`' . $part . '`', $parts));
    }
}