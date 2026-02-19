<?php

namespace App\Http\Controllers;

use App\Models\DbConnection;
use App\Models\Schema;
use App\Models\RunLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;

class ApiController extends Controller
{
    public function testConnection(DbConnection $connection)
    {
        try {
            $this->configureRuntime($connection);
            $key    = 'runtime_' . $connection->id;
            $pdo    = DB::connection($key)->getPdo();
            $version = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
            $dbName  = $this->fetchCurrentDatabase($pdo, $connection->driver);

            $connection->update([
                'last_status' => 'success',
                'last_error'  => null,
                'tested_at'   => now(),
            ]);

            return response()->json([
                'success'  => true,
                'database' => $dbName ?: $connection->database,
                'info'     => strtoupper($connection->driver) . ' ' . $version,
            ]);
        } catch (\Throwable $e) {
            $connection->update([
                'last_status' => 'error',
                'last_error'  => $e->getMessage(),
                'tested_at'   => now(),
            ]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 200);
        }
    }

    public function testDefaultConnection()
    {
        try {
            $driver  = config('database.default');
            $pdo     = DB::connection()->getPdo();
            $version = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
            $dbName  = $this->fetchCurrentDatabase($pdo, $driver);

            return response()->json([
                'success'  => true,
                'info'     => strtoupper($driver) . ' ' . $version,
                'database' => $dbName,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Get the current database name using the correct SQL per driver.
     * SELECT DATABASE() is MySQL-only — PostgreSQL, SQLite, SQL Server each have
     * their own syntax, and calling the wrong one throws "function does not exist".
     */
    private function fetchCurrentDatabase(\PDO $pdo, string $driver): string
    {
        try {
            $sql = match ($driver) {
                'mysql'  => 'SELECT DATABASE()',
                'pgsql'  => 'SELECT current_database()',
                'sqlsrv' => 'SELECT DB_NAME()',
                'sqlite' => "SELECT 'sqlite'",   // SQLite has no concept of a named DB
                default  => 'SELECT DATABASE()',
            };
            return (string) $pdo->query($sql)->fetchColumn();
        } catch (\Throwable) {
            return ''; 
        }
    }

    public function testInlineConnection(Request $request)
    {
        $driver   = $request->input('driver', 'mysql');
        $host     = $request->input('host', '127.0.0.1');
        $port     = $request->input('port', 3306);
        $database = $request->input('database', '');
        $username = $request->input('username', '');
        $password = $request->input('password', '');

        $key = 'inline_test_' . uniqid();

        $extra = match($driver) {
            'mysql'  => ['charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'strict' => false],
            'pgsql'  => ['charset' => 'utf8', 'schema' => 'public', 'sslmode' => 'prefer'],
            'sqlsrv' => ['charset' => 'utf8'],
            default  => [],
        };

        try {
            config(["database.connections.{$key}" => array_merge([
                'driver'   => $driver,
                'host'     => $host,
                'port'     => (int) $port,
                'database' => $database,
                'username' => $username,
                'password' => $password,
                'prefix'   => '',
            ], $extra)]);

            $pdo = DB::connection($key)->getPdo();
            $version = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);

            return response()->json([
                'success' => true,
                'info'    => "{$driver} {$version}",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function getTables(Request $request, $connectionId)
    {
        try {
            $conn = $this->resolveConnectionKey($connectionId);

            $driver = DB::connection($conn)->getDriverName();
            $tables = match($driver) {
                'mysql'  => collect(DB::connection($conn)->select('SHOW TABLES'))->map(fn($r) => array_values((array)$r)[0])->toArray(),
                'pgsql'  => DB::connection($conn)->table('information_schema.tables')->where('table_schema','public')->pluck('table_name')->toArray(),
                'sqlite' => DB::connection($conn)->table('sqlite_master')->where('type','table')->pluck('name')->toArray(),
                default  => [],
            };

            return response()->json(['tables' => $tables]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage(), 'tables' => []]);
        }
    }

    public function getColumns(Request $request, $connectionId, $table)
    {
        try {
            $conn   = $this->resolveConnectionKey($connectionId);
            $driver = DB::connection($conn)->getDriverName();

            $columns = match($driver) {
                'mysql' => $this->getMysqlColumns($conn, $table),
                'pgsql' => $this->getPgsqlColumns($conn, $table),
                'sqlite'=> $this->getSqliteColumns($conn, $table),
                default => [],
            };

            return response()->json(['columns' => $columns]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage(), 'columns' => []]);
        }
    }

    private function getMysqlColumns(string $conn, string $table): array
    {
        $rows = DB::connection($conn)->select("DESCRIBE `{$table}`");

        $fkRows = DB::connection($conn)->select("
            SELECT
                kcu.COLUMN_NAME        AS col,
                kcu.REFERENCED_TABLE_NAME  AS fk_table,
                kcu.REFERENCED_COLUMN_NAME AS fk_col
            FROM information_schema.KEY_COLUMN_USAGE kcu
            JOIN information_schema.TABLE_CONSTRAINTS tc
                ON tc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
                AND tc.TABLE_NAME     = kcu.TABLE_NAME
                AND tc.TABLE_SCHEMA   = kcu.TABLE_SCHEMA
            WHERE tc.CONSTRAINT_TYPE = 'FOREIGN KEY'
              AND kcu.TABLE_NAME   = ?
              AND kcu.TABLE_SCHEMA = DATABASE()
        ", [$table]);

        $fkMap = [];
        foreach ($fkRows as $fk) {
            $fkMap[$fk->col] = ['fk_table' => $fk->fk_table, 'fk_column' => $fk->fk_col];
        }

        return collect($rows)->map(fn($r) => array_merge([
            'name'             => $r->Field,
            'type'             => $r->Type,
            'nullable'         => $r->Null === 'YES',
            'is_pk'            => $r->Key === 'PRI',
            'is_auto_increment'=> str_contains($r->Extra ?? '', 'auto_increment'),
            'default'          => $r->Default,
        ], isset($fkMap[$r->Field])
            ? ['foreign_key' => true, 'fk_table' => $fkMap[$r->Field]['fk_table'], 'fk_column' => $fkMap[$r->Field]['fk_column']]
            : ['foreign_key' => false]
        ))->toArray();
    }

    private function getPgsqlColumns(string $conn, string $table): array
    {
        $rows = DB::connection($conn)->select("
            SELECT
                c.column_name,
                c.data_type,
                c.is_nullable,
                c.column_default,
                c.is_identity,
                EXISTS (
                    SELECT 1 FROM information_schema.table_constraints tc
                    JOIN information_schema.key_column_usage kcu
                        ON tc.constraint_name = kcu.constraint_name
                       AND tc.table_schema    = kcu.table_schema
                    WHERE tc.constraint_type = 'PRIMARY KEY'
                      AND tc.table_name      = c.table_name
                      AND kcu.column_name    = c.column_name
                ) AS is_pk
            FROM information_schema.columns c
            WHERE c.table_name   = ?
              AND c.table_schema = 'public'
            ORDER BY c.ordinal_position
        ", [$table]);

        $fkRows = DB::connection($conn)->select("
            SELECT
                kcu.column_name,
                ccu.table_name  AS fk_table,
                ccu.column_name AS fk_column
            FROM information_schema.table_constraints tc
            JOIN information_schema.key_column_usage kcu
                ON tc.constraint_name = kcu.constraint_name
               AND tc.table_schema    = kcu.table_schema
            JOIN information_schema.referential_constraints rc
                ON tc.constraint_name = rc.constraint_name
               AND tc.table_schema    = rc.constraint_schema
            JOIN information_schema.constraint_column_usage ccu
                ON rc.unique_constraint_name   = ccu.constraint_name
               AND rc.unique_constraint_schema = ccu.constraint_schema
            WHERE tc.constraint_type = 'FOREIGN KEY'
              AND tc.table_name      = ?
              AND tc.table_schema    = 'public'
        ", [$table]);

        $fkMap = [];
        foreach ($fkRows as $fk) {
            $fkMap[$fk->column_name] = ['fk_table' => $fk->fk_table, 'fk_column' => $fk->fk_column];
        }

        return collect($rows)->map(fn($r) => array_merge([
            'name'             => $r->column_name,
            'type'             => $r->data_type,
            'nullable'         => $r->is_nullable === 'YES',
            'is_pk'            => (bool)$r->is_pk,
            'is_auto_increment'=> str_contains($r->column_default ?? '', 'nextval')
                               || $r->data_type === 'integer' && str_contains($r->column_default ?? '', 'seq')
                               || in_array($r->data_type, ['bigint','integer']) && ($r->is_identity === 'YES'),
            'default'          => $r->column_default,
        ], isset($fkMap[$r->column_name])
            ? ['foreign_key' => true, 'fk_table' => $fkMap[$r->column_name]['fk_table'], 'fk_column' => $fkMap[$r->column_name]['fk_column']]
            : ['foreign_key' => false]
        ))->toArray();
    }

    private function getSqliteColumns(string $conn, string $table): array
    {
        $rows  = DB::connection($conn)->select("PRAGMA table_info(\"{$table}\")");
        $fkRows = DB::connection($conn)->select("PRAGMA foreign_key_list(\"{$table}\")");

        $fkMap = [];
        foreach ($fkRows as $fk) {
            $fkMap[$fk->from] = ['fk_table' => $fk->table, 'fk_column' => $fk->to ?: 'id'];
        }

        return collect($rows)->map(fn($r) => array_merge([
            'name'             => $r->name,
            'type'             => $r->type,
            'nullable'         => !(bool)$r->notnull,
            'is_pk'            => (bool)$r->pk,
            'is_auto_increment'=> (bool)$r->pk && strtolower($r->type) === 'integer',
            'default'          => $r->dflt_value,
        ], isset($fkMap[$r->name])
            ? ['foreign_key' => true, 'fk_table' => $fkMap[$r->name]['fk_table'], 'fk_column' => $fkMap[$r->name]['fk_column']]
            : ['foreign_key' => false]
        ))->toArray();
    }

    public function runSchema(Request $request, Schema $schema)
    {
        $count     = (int) min($request->input('count', 50), 10000);
        $locale    = $request->input('locale', 'en_US');
        $truncate  = (bool) $request->input('truncate', false);
        $preview   = (bool) $request->input('preview', false);
        $batchNum  = (int) $request->input('batch', 0);
        $startMs   = microtime(true);

        try {
            $connKey = $this->resolveConnectionKey(
                $schema->connection_id ? (string)$schema->connection_id : 'default'
            );

            $faker  = Faker::create($locale);
            $rows   = [];
            $errors = [];

            $dropdownCache = $this->buildDropdownCache($schema->fields, $connKey);

            if ($truncate && $batchNum === 0 && !$preview) {
                DB::connection($connKey)->table($schema->table_name)->truncate();
            }

            $uniqueTrackers = [];
            $incrementCounters = [];

            for ($i = 0; $i < $count; $i++) {
                $row = [];
                foreach ($schema->fields as $field) {
                    try {
                        $row[$field['column_name']] = $this->generateValue(
                            $faker, $field, $dropdownCache, $uniqueTrackers, $incrementCounters, $i + ($batchNum * $count)
                        );
                    } catch (\Throwable $e) {
                        $row[$field['column_name']] = null;
                        $errors[] = ['row' => $i + 1, 'col' => $field['column_name'], 'message' => $e->getMessage()];
                    }
                }
                $rows[] = $row;
            }

            $insertedCount = 0;
            if (!$preview && !empty($rows)) {
                foreach (array_chunk($rows, 250) as $chunk) {
                    if ($schema->ignore_errors) {
                        try {
                            DB::connection($connKey)->table($schema->table_name)->insertOrIgnore($chunk);
                            $insertedCount += count($chunk);
                        } catch (\Throwable $e) {
                            foreach ($chunk as $idx => $row) {
                                try {
                                    DB::connection($connKey)->table($schema->table_name)->insert($row);
                                    $insertedCount++;
                                } catch (\Throwable $rowErr) {
                                    $errors[] = [
                                        'row'     => $insertedCount + $idx + 1,
                                        'message' => $rowErr->getMessage()
                                    ];
                                }
                            }
                        }
                    } else {
                        DB::connection($connKey)->table($schema->table_name)->insert($chunk);
                        $insertedCount += count($chunk);
                    }
                }
            } else {
                $insertedCount = count($rows);
            }

            if ($batchNum === 0) {
                $schema->update(['last_run' => now()]);
            }

            RunLog::create([
                'schema_id'        => $schema->id,
                'table_name'       => $schema->table_name,
                'records_inserted' => $preview ? 0 : $insertedCount,
                'status'           => 'success',
                'duration_ms'      => round((microtime(true) - $startMs) * 1000),
                'error_count'      => count($errors),
            ]);

            return response()->json([
                'success'  => true,
                'inserted' => $preview ? 0 : $insertedCount,
                'rows'     => array_slice($rows, 0, 100),
                'errors'   => $errors,
            ]);
        } catch (\Throwable $e) {
            RunLog::create([
                'schema_id'        => $schema->id,
                'table_name'       => $schema->table_name,
                'records_inserted' => 0,
                'status'           => 'error',
                'duration_ms'      => round((microtime(true) - $startMs) * 1000),
                'error_count'      => 1,
                'error_message'    => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'details' => $e instanceof \Illuminate\Database\QueryException
                    ? "SQL: " . $e->getSql() . "\nBindings: " . implode(', ', $e->getBindings())
                    : null,
            ], 200);
        }
    }

    private function generateValue(
        \Faker\Generator $faker,
        array $field,
        array &$cache,
        array &$unique,
        array &$increments,
        int $globalIdx
    ): mixed {
        $type    = $field['faker_type'];
        $opts    = $field['options_data'] ?? [];
        $col     = $field['column_name'];
        $isNull  = $field['nullable'] ?? false;
        $nullPct = $field['nullable_pct'] ?? 20;
        $isUniq  = $field['unique'] ?? false;

        if ($isNull && rand(1, 100) <= $nullPct) return null;

        $maxAttempts = 100;
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $value = match($type) {
                'name'           => $faker->name(),
                'firstName'      => $faker->firstName(),
                'lastName'       => $faker->lastName(),
                'email'          => $faker->safeEmail(),
                'safeEmail'      => $faker->safeEmail(),
                'phoneNumber'    => $faker->phoneNumber(),
                'userName'       => $faker->userName(),
                'password'       => $faker->password(),
                'bcrypt'         => Hash::make('password'),
                'gender'         => $faker->randomElement(['male','female','other']),
                'title'          => $faker->title(),

                'address'        => $faker->address(),
                'streetAddress'  => $faker->streetAddress(),
                'city'           => $faker->city(),
                'state'          => $faker->state(),
                'country'        => $faker->country(),
                'countryCode'    => $faker->countryCode(),
                'postcode'       => $faker->postcode(),
                'latitude'       => $faker->latitude(),
                'longitude'      => $faker->longitude(),

                'url'            => $faker->url(),
                'domainName'     => $faker->domainName(),
                'ipv4'           => $faker->ipv4(),
                'ipv6'           => $faker->ipv6(),
                'userAgent'      => $faker->userAgent(),
                'slug'           => $faker->slug(),

                'word'           => $faker->word(),
                'words'          => implode(' ', $faker->words(max(1, (int)($opts['nb_words'] ?? 3)))),
                'sentence'       => $faker->sentence(max(1, (int)($opts['nb_words'] ?? 6))),
                'paragraph'      => $faker->paragraph(max(1, (int)($opts['nb_sentences'] ?? 3))),
                'text'           => $faker->text(),
                'catchPhrase'    => $faker->catchPhrase(),
                'bs'             => $faker->bs(),

                'numberBetween'  => $faker->numberBetween((int)($opts['min'] ?? 1), (int)($opts['max'] ?? 100)),
                'randomFloat'    => $faker->randomFloat((int)($opts['decimals'] ?? 2), (float)($opts['min'] ?? 0), (float)($opts['max'] ?? 999.99)),
                'boolean'        => (int)$faker->boolean(),
                'date'           => $faker->dateTimeBetween($opts['start_date'] ?? '-5 years', $opts['end_date'] ?? 'now')->format('Y-m-d'),
                'dateTime'       => $faker->dateTimeBetween($opts['start_date'] ?? '-5 years', $opts['end_date'] ?? 'now')->format('Y-m-d H:i:s'),
                'time'           => $faker->time(),
                'year'           => $faker->year(),
                'unixTime'       => $faker->unixTime(),

                'company'        => $faker->company(),
                'jobTitle'       => $faker->jobTitle(),
                'iban'           => $faker->iban(),
                'swiftBicNumber' => $faker->swiftBicNumber(),
                'currencyCode'   => $faker->currencyCode(),
                'ean13'          => $faker->ean13(),

                'uuid'           => $faker->uuid(),
                'md5'            => md5(uniqid()),
                'sha256'         => hash('sha256', uniqid()),
                'hexColor'       => $faker->hexColor(),
                'safeColorName'  => $faker->safeColorName(),
                'mimeType'       => $faker->mimeType(),
                'fileExtension'  => $faker->fileExtension(),

                'static_value'    => $opts['value'] ?? '',
                'static_dropdown' => $this->pickStatic($opts),
                'db_dropdown'     => $this->pickDb($cache, $col),
                'formula'         => $this->resolveFormula($faker, $opts['formula'] ?? ''),
                'increment'       => $this->nextIncrement($increments, $col, (int)($opts['start'] ?? 1)),
                'null_value'      => null,

                default => $faker->word(),
            };

            if (!$isUniq) return $value;

            if (!isset($unique[$col])) $unique[$col] = [];
            $k = serialize($value);
            if (!in_array($k, $unique[$col], true)) {
                $unique[$col][] = $k;
                return $value;
            }
        }

        return $value . '_' . substr(uniqid(), -5);
    }

    private function pickStatic(array $opts): string
    {
        $options = array_filter(array_map('trim', explode("\n", $opts['options'] ?? '')));
        return empty($options) ? '' : $options[array_rand($options)];
    }

    private function buildDropdownCache(array $fields, string $connKey): array
    {
        $cache = [];
        foreach ($fields as $field) {
            if ($field['faker_type'] === 'db_dropdown') {
                $opts   = $field['options_data'] ?? [];
                $table  = $opts['db_table'] ?? '';
                $column = $opts['db_column'] ?? 'id';
                if ($table) {
                    try {
                        $cache[$field['column_name']] = DB::connection($connKey)->table($table)->pluck($column)->toArray();
                    } catch (\Throwable) {
                        $cache[$field['column_name']] = [];
                    }
                }
            }
        }
        return $cache;
    }

    private function pickDb(array &$cache, string $col): mixed
    {
        $items = $cache[$col] ?? [];
        return empty($items) ? null : $items[array_rand($items)];
    }

    private function resolveFormula(\Faker\Generator $faker, string $formula): string
    {
        return preg_replace_callback('/\{(\w+)(?::([^}]*))?\}/', function($m) use ($faker) {
            $method = $m[1];
            $args   = isset($m[2]) ? explode(':', $m[2]) : [];
            try { return $faker->$method(...$args); } catch (\Throwable) { return $m[0]; }
        }, $formula);
    }

    private function nextIncrement(array &$increments, string $col, int $start): int
    {
        if (!isset($increments[$col])) $increments[$col] = $start - 1;
        return ++$increments[$col];
    }

    private function resolveConnectionKey(string $id): string
    {
        if ($id === 'default' || $id === '') return config('database.default');

        $conn = DbConnection::find($id);
        if (!$conn) return config('database.default');

        $this->configureRuntime($conn);
        return 'runtime_' . $conn->id;
    }

    private function configureRuntime(DbConnection $conn): void
    {
        $key = 'runtime_' . $conn->id;

        $driverConfig = match($conn->driver) {
            'mysql'  => [
                'charset'   => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'strict'    => false,
                'modes'     => [],
            ],
            'pgsql'  => [
                'charset'   => 'utf8',
                'schema'    => 'public',
                'sslmode'   => 'prefer',
            ],
            'sqlsrv' => [
                'charset'   => 'utf8',
            ],
            'sqlite' => [],
            default  => [],
        };

        config(["database.connections.{$key}" => array_merge([
            'driver'   => $conn->driver,
            'host'     => $conn->host,
            'port'     => (int) $conn->port,
            'database' => $conn->database,
            'username' => $conn->username,
            'password' => $conn->password,
            'prefix'   => '',
        ], $driverConfig)]);
    }
}