<?php

namespace App\Database;

use Illuminate\Database\PostgresConnection;
use PDO;

/**
 * Postgres connection compatible with PgBouncer transaction pooling (e.g. Neon `-pooler`).
 *
 * When PDO::ATTR_EMULATE_PREPARES is enabled to avoid `DEALLOCATE` transaction aborts
 * across pooled connections, Laravel's default parameter handling casts booleans to ints
 * and binds nulls as strings, which Postgres rejects in strict typed comparisons.
 */
class PgBouncerPostgresConnection extends PostgresConnection
{
    public function prepareBindings(array $bindings): array
    {
        $grammar = $this->getQueryGrammar();

        foreach ($bindings as $key => $value) {
            if ($value instanceof \DateTimeInterface) {
                $bindings[$key] = $value->format($grammar->getDateFormat());
            } elseif (is_bool($value)) {
                $bindings[$key] = $value ? 'true' : 'false';
            }
        }

        return $bindings;
    }

    public function bindValues($statement, $bindings): void
    {
        foreach ($bindings as $key => $value) {
            $statement->bindValue(
                is_string($key) ? $key : $key + 1,
                $value,
                match (true) {
                    is_null($value) => PDO::PARAM_NULL,
                    is_int($value) => PDO::PARAM_INT,
                    is_resource($value) => PDO::PARAM_LOB,
                    default => PDO::PARAM_STR,
                },
            );
        }
    }
}
