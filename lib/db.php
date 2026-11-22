<?php
// MongoDB helper built on the ext-mongodb driver (no need for Composer packages)
require_once __DIR__ . '/config.php';

use MongoDB\Driver\Manager;
use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Query;
use MongoDB\Driver\Command;
use MongoDB\BSON\ObjectId;

function manager(): Manager {
    static $m = null;
    if ($m === null) {
        $m = new Manager(cfg('MONGO_URI', 'mongodb://127.0.0.1:27017'));
    }
    return $m;
}

function ns(string $coll): string {
    return cfg('MONGO_DB', 'eshop'). '.' . $coll;
}

function oid(?string $s): ?ObjectId {
    try {
        return $s ? new ObjectId($s) : null;
    } catch (Throwable $e) {
        return null;
    }
}

function clean_doc(array $d): array {
    if (isset($d['_id'])) {
        $d['id'] = (string)$d['_id'];
        unset($d['_id']);
    }
    return $d;
}

function db_find(string $coll, array $filter = [], array $opts = []): array {
    $cur = manager()->executeQuery(ns($coll), new Query($filter, $opts));
    $cur->setTypeMap(['root' => 'array', 'document' => 'array', 'array' => 'array']);
    return array_map('clean_doc', $cur->toArray());
}

function db_one(string $coll, array $filter): ?array {
    $rows = db_find($coll, $filter, ['limit' => 1]); 
    return $rows[0] ?? null;
}

function db_insert(string $coll, array $doc): string {
    $bw = new BulkWrite();
    $id = $bw->insert($doc);
    manager()->executeBulkWrite(ns($coll), $bw);
    return (string)$id;
}

// Returns number of matching documents
function db_update(string $coll, array $filter, array $update, bool $multi = false): int {
    $bw = new BulkWrite();
    $bw->update($filter, $update, ['multi' => $multi]);
    return manager()->executeBulkWrite(ns($coll), $bw)->getMatchedCount();
}

function db_delete(string $coll, array $filter): int {
    $bw = new BulkWrite();
    $bw->delete($filter, ['limit' => 1]);
    return manager()->executeBulkWrite(ns($coll), $bw)->getDeletedCount();
}

function db_count(string $coll, array $filter = []): int {
    $cmd = new Command(['count' => $coll, 'query' => (object)$filter]);
    $res = manager()->executeCommand(cfg('MONGO_DB', 'eshop'), $cmd)->toArray();
    return (int)($res[0]->n ?? 0);
}

function db_create_index(string $coll, array $keys, array $opts = []): void {
    $name = implode('_', array_map(fn($k, $v) => "{$k}_{$v}", array_keys($keys), $keys));
    $cmd = new Command([
        'createIndexes' => $coll,
        'indexes' => [array_merge(['key' => $keys, 'name' => $name], $opts)],
    ]);
    manager()->executeCommand(cfg('MONGO_DB', 'eshop'), $cmd);
}