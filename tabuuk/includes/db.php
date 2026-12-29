<?php
function db_connect(array $c): PDO
{
    return $GLOBALS['pdo'] = new PDO($c['dsn'], $c['user'], $c['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/** Prepared statement: wax kasta oo user-ka ka yimid halkan ha maro. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = $GLOBALS['pdo']->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function pairs(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(PDO::FETCH_KEY_PAIR); }

function insert(string $table, array $data): int
{
    $cols = implode(',', array_keys($data));
    $marks = implode(',', array_fill(0, count($data), '?'));
    q("INSERT INTO $table ($cols) VALUES ($marks)", array_values($data));
    return (int) $GLOBALS['pdo']->lastInsertId();
}

function update(string $table, array $data, int $id): void
{
    $set = implode(',', array_map(fn($c) => "$c=?", array_keys($data)));
    q("UPDATE $table SET $set WHERE id=?", [...array_values($data), $id]);
}

/** Dhammaan ama waxba: haddii hal tallaabo fashilanto, wax walba waa la celiyaa. */
function transaction(callable $fn)
{
    $pdo = $GLOBALS['pdo'];
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Fariin la fahmi karo oo ka timid khalad database. */
function db_message(PDOException $e): string
{
    $msg = $e->getMessage();
    if (stripos($msg, 'duplicate') !== false || stripos($msg, 'unique') !== false) {
        return 'This record already exists (username, email, number or name is taken).';
    }
    if (stripos($msg, 'foreign key') !== false) {
        return 'Cannot delete: other records depend on it.';
    }
    error_log($msg);
    return 'Could not save. Check the values and try again.';
}
