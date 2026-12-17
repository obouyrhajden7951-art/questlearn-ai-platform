<?php

/**
 * Copie les données MySQL -> Postgres Supabase (tables déjà créées par
 * `php artisan migrate` sur la connexion pgsql, voir migrer-supabase.ps1).
 *
 * Prérequis : SUPABASE_DB_PASSWORD défini dans .env, extension pdo_pgsql
 * active, et le port 5432 du pooler joignable depuis ce réseau.
 *
 * Usage :
 *   php scripts/migrate-to-supabase.php            # copie + vérification des comptes
 *   php scripts/migrate-to-supabase.php --dry-run  # source uniquement, aucune écriture
 *
 * Idempotent : INSERT ... ON CONFLICT DO NOTHING (les lignes existantes ne
 * sont pas écrasées). Les séquences des clés sérielles sont recalées ensuite.
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dryRun = in_array('--dry-run', $argv, true);
$mysqlConfig = config('database.connections.mysql');
$password = (string) env('SUPABASE_DB_PASSWORD');
$ref = env('SUPABASE_DB_REF', 'gqaovftkfqjbrsaneftw');

$sourceDsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $mysqlConfig['host'], $mysqlConfig['port'], $mysqlConfig['database']
);
$source = new PDO($sourceDsn, $mysqlConfig['username'], $mysqlConfig['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Ordre d'insertion déduit des clés étrangères MySQL (dépendances d'abord).
$tables = $source->query(
    "SELECT table_name FROM information_schema.tables
     WHERE table_schema = '".$mysqlConfig['database']."' AND table_type = 'BASE TABLE'
     ORDER BY table_name"
)->fetchAll(PDO::FETCH_COLUMN);

// La table migrations est propre à chaque base (Laravel l'a déjà remplie côté
// Postgres lors de `php artisan migrate`) : on ne la copie jamais.
$tables = array_values(array_filter($tables, static fn (string $table): bool => $table !== 'migrations'));

$dependencies = [];
$fkRows = $source->query(
    "SELECT DISTINCT table_name, referenced_table_name
     FROM information_schema.key_column_usage
     WHERE table_schema = '".$mysqlConfig['database']."' AND referenced_table_name IS NOT NULL"
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($fkRows as $row) {
    $dependencies[$row['table_name']][] = $row['referenced_table_name'];
}
$ordered = [];
$visiting = [];
$done = [];
$visit = function (string $table) use (&$visit, &$ordered, &$visiting, &$done, $dependencies, $tables) {
    if (isset($done[$table]) || isset($visiting[$table])) {
        return;
    }
    $visiting[$table] = true;
    foreach ($dependencies[$table] ?? [] as $dependency) {
        if (in_array($dependency, $tables, true)) {
            $visit($dependency);
        }
    }
    unset($visiting[$table]);
    $done[$table] = true;
    $ordered[] = $table;
};
foreach ($tables as $table) {
    $visit($table);
}

echo 'Tables source ('.count($ordered).') : '.implode(', ', $ordered).PHP_EOL;

if ($dryRun) {
    foreach ($ordered as $table) {
        $count = (int) $source->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        echo "[dry-run] {$table} : {$count} lignes, aucune écriture.\n";
    }
    exit(0);
}

if ($password === '') {
    fwrite(STDERR, "SUPABASE_DB_PASSWORD manquant dans .env — ajoutez-le puis relancez.\n");
    exit(1);
}

$target = new PDO(
    sprintf('pgsql:host=%s;port=%s;dbname=postgres', env('SUPABASE_DB_HOST', 'aws-0-eu-west-2.pooler.supabase.com'), env('SUPABASE_DB_PORT', 5432)),
    env('SUPABASE_DB_USER', 'postgres.'.$ref),
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
echo 'Connecté à Postgres : '.$target->query('SELECT current_database()')->fetchColumn().PHP_EOL;

try {
    $target->exec('SET session_replication_role = replica');
} catch (Throwable) {
    // Pas de privilège superuser : l'ordre topologique ci-dessus suffit normalement.
}

$failures = 0;
foreach ($ordered as $table) {
    $targetColumns = $target->query(
        "SELECT column_name, data_type FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = '".$table."'"
    )->fetchAll(PDO::FETCH_ASSOC);

    if ($targetColumns === []) {
        echo "[ignore] {$table} : table absente côté Postgres (migration non jouée ?)\n";
        $failures++;

        continue;
    }

    $booleanColumns = array_column(array_filter($targetColumns, fn ($c) => $c['data_type'] === 'boolean'), 'column_name');
    $columns = array_column($targetColumns, 'column_name');
    $placeholders = implode(',', array_map(fn ($c) => ':'.$c, $columns));
    $columnList = implode(',', array_map(fn ($c) => '"'.$c.'"', $columns));
    $conflict = array_map(fn ($c) => '"'.$c.'" = EXCLUDED."'.$c.'"', $columns);
    $stmt = $target->prepare(
        "INSERT INTO \"{$table}\" ({$columnList}) VALUES ({$placeholders})
         ON CONFLICT DO NOTHING"
    );

    $inserted = 0;
    $offset = 0;
    do {
        $rows = $source->query("SELECT * FROM `{$table}` LIMIT 500 OFFSET {$offset}")->fetchAll();
        foreach ($rows as $row) {
            $values = [];
            foreach ($columns as $column) {
                $value = $row[$column] ?? null;
                if ($value !== null && in_array($column, $booleanColumns, true)) {
                    // pdo_pgsql envoie un booléen PHP false comme chaîne vide '',
                    // que Postgres refuse pour le type boolean. On envoie donc
                    // explicitement les littéraux 'true'/'false'.
                    $truthy = is_bool($value)
                        ? $value
                        : in_array(strtolower(trim((string) $value)), ['1', 't', 'true', 'y', 'yes'], true);
                    $value = $truthy ? 'true' : 'false';
                }
                $values[':'.$column] = $value;
            }
            if ($stmt->execute($values)) {
                $inserted++;
            }
        }
        $offset += count($rows);
    } while ($rows !== []);

    // Recale les séquences des clés sérielles sur le max inséré.
    foreach ($target->query(
        "SELECT column_name FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = '".$table."' AND column_default LIKE 'nextval(%'"
    )->fetchAll(PDO::FETCH_COLUMN) as $serialColumn) {
        $sequence = $target->query("SELECT pg_get_serial_sequence('\"{$table}\"', '{$serialColumn}')")->fetchColumn();
        if ($sequence) {
            $max = $target->query("SELECT MAX(\"{$serialColumn}\") FROM \"{$table}\"")->fetchColumn();
            if ($max !== null) {
                $target->query("SELECT setval('{$sequence}', {$max})");
            }
        }
    }

    $sourceCount = (int) $source->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    $targetCount = (int) $target->query("SELECT COUNT(*) FROM \"{$table}\"")->fetchColumn();
    $status = $sourceCount === $targetCount ? 'OK' : 'ECART';
    if ($status === 'ECART') {
        $failures++;
    }
    echo "[{$status}] {$table} : source={$sourceCount} cible={$targetCount} (traités={$inserted})\n";
}

exit($failures > 0 ? 1 : 0);
