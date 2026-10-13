<?php

namespace App\Updater;

use Illuminate\Database\Connection;
use PDO;
use RuntimeException;

/**
 * پشتیبان SQL دیتابیس با PHP خالص — روی هاست اشتراکی `mysqldump` در دسترس
 * نیست. مرحله‌ای کار می‌کند: هر فراخوانی step() تا مهلت داده‌شده جلو می‌رود
 * و cursor را برمی‌گرداند تا درخواست بعدی ادامه دهد (بدون برخورد به
 * max_execution_time).
 *
 * خروجی MySQL با phpMyAdmin → Import قابل بازگردانی است.
 * محدودیت آگاهانه: فقط جدول‌ها (ساختار + داده) — view/trigger/routine
 * پشتیبان‌گیری نمی‌شوند (این پروژه هیچ‌کدام را نمی‌سازد).
 */
class DatabaseBackup
{
    /**
     * @param  Connection  $db
     * @param  string  $file  مسیر فایل .sql خروجی
     * @param  int  $chunkRows
     */
    public function __construct(
        private readonly Connection $db,
        private readonly string $file,
        private readonly int $chunkRows = 500,
    ) {}

    /**
     * شروع: نوشتن سرآیند فایل و ساخت cursor اولیه.
     *
     * @return array{tables: array<int, string>, table: int, offset: int, rows: int}
     */
    public function begin(): array
    {
        $header = '-- ArtaCMS update backup — ' . date('Y-m-d H:i:s') . "\n"
            . '-- driver: ' . $this->db->getDriverName() . "\n\n";

        if ($this->isMysql()) {
            $header .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
        }

        $this->write($header, false);

        return ['tables' => $this->tables(), 'table' => 0, 'offset' => 0, 'rows' => 0];
    }

    /**
     * ادامه‌ی پشتیبان‌گیری تا رسیدن به مهلت.
     *
     * @param  array{tables: array<int, string>, table: int, offset: int, rows: int}  $cursor
     * @param  float  $deadline  microtime(true) پایان مهلت
     * @return array{cursor: array{tables: array<int, string>, table: int, offset: int, rows: int}, done: bool}
     */
    public function step(array $cursor, float $deadline): array
    {
        $tables = $cursor['tables'];

        while ($cursor['table'] < count($tables)) {
            $table = $tables[$cursor['table']];

            if ($cursor['offset'] === 0) {
                $this->write($this->structure($table));
            }

            $rows = $this->rows($table, $cursor['offset']);
            if ($rows !== []) {
                $this->write($this->inserts($table, $rows));
                $cursor['offset'] += count($rows);
                $cursor['rows']   += count($rows);
            }

            if (count($rows) < $this->chunkRows) {
                $cursor['table']++;
                $cursor['offset'] = 0;
            }

            if (microtime(true) >= $deadline) {
                break;
            }
        }

        $done = $cursor['table'] >= count($tables);
        if ($done && $this->isMysql()) {
            $this->write("SET FOREIGN_KEY_CHECKS=1;\n");
        }

        return ['cursor' => $cursor, 'done' => $done];
    }

    /**
     * @return array<int, string>
     */
    private function tables(): array
    {
        if ($this->isMysql()) {
            $rows = $this->db->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");

            return array_map(fn ($r) => (string) array_values((array) $r)[0], $rows);
        }

        if ($this->db->getDriverName() === 'sqlite') {
            $rows = $this->db->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

            return array_map(fn ($r) => (string) $r->name, $rows);
        }

        throw new RuntimeException('پشتیبان‌گیری فقط برای MySQL/MariaDB پشتیبانی می‌شود.');
    }

    /**
     * @param  string  $table
     * @return string
     */
    private function structure(string $table): string
    {
        $q = $this->quoteId($table);

        if ($this->isMysql()) {
            $row    = (array) $this->db->selectOne("SHOW CREATE TABLE {$q}");
            $create = (string) array_values($row)[1];
        } else {
            $create = (string) $this->db->selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table])->sql;
        }

        return "\nDROP TABLE IF EXISTS {$q};\n{$create};\n";
    }

    /**
     * @param  string  $table
     * @param  int  $offset
     * @return array<int, array<string, mixed>>
     */
    private function rows(string $table, int $offset): array
    {
        $q     = $this->quoteId($table);
        $order = $this->orderBy($table);
        $sql   = "SELECT * FROM {$q}{$order} LIMIT {$this->chunkRows} OFFSET {$offset}";

        return array_map(fn ($r) => (array) $r, $this->db->select($sql));
    }

    /**
     * مرتب‌سازی پایدار بر اساس کلید اصلی (برای صفحه‌بندی بدون جاافتادن ردیف).
     *
     * @param  string  $table
     * @return string
     */
    private function orderBy(string $table): string
    {
        if ($this->isMysql()) {
            $keys = $this->db->select('SHOW KEYS FROM ' . $this->quoteId($table) . " WHERE Key_name = 'PRIMARY'");
            $cols = array_map(fn ($k) => $this->quoteId((string) $k->Column_name), $keys);
        } else {
            $info = $this->db->select('PRAGMA table_info(' . $this->quoteId($table) . ')');
            $pk   = array_filter($info, fn ($c) => (int) $c->pk > 0);
            usort($pk, fn ($a, $b) => (int) $a->pk <=> (int) $b->pk);
            $cols = array_map(fn ($c) => $this->quoteId((string) $c->name), $pk);
        }

        return $cols === [] ? '' : ' ORDER BY ' . implode(', ', $cols);
    }

    /**
     * @param  string  $table
     * @param  array<int, array<string, mixed>>  $rows
     * @return string
     */
    private function inserts(string $table, array $rows): string
    {
        $columns = implode(', ', array_map(fn ($c) => $this->quoteId((string) $c), array_keys($rows[0])));
        $values  = array_map(fn ($row) => '(' . implode(', ', array_map(fn ($v) => $this->literal($v), $row)) . ')', $rows);

        return 'INSERT INTO ' . $this->quoteId($table) . " ({$columns}) VALUES\n" . implode(",\n", $values) . ";\n";
    }

    /**
     * @param  mixed  $value
     * @return string
     */
    private function literal(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $value = (string) $value;

        // داده‌ی باینری (غیر UTF-8) به‌صورت hex تا در import خراب نشود
        if (! mb_check_encoding($value, 'UTF-8')) {
            return $this->isMysql() ? '0x' . bin2hex($value) : "X'" . bin2hex($value) . "'";
        }

        return $this->db->getPdo()->quote($value, PDO::PARAM_STR);
    }

    /**
     * @param  string  $name
     * @return string
     */
    private function quoteId(string $name): string
    {
        return $this->isMysql()
            ? '`' . str_replace('`', '``', $name) . '`'
            : '"' . str_replace('"', '""', $name) . '"';
    }

    /**
     * @return bool
     */
    private function isMysql(): bool
    {
        return in_array($this->db->getDriverName(), ['mysql', 'mariadb'], true);
    }

    /**
     * @param  string  $sql
     * @param  bool  $append
     * @return void
     */
    private function write(string $sql, bool $append = true): void
    {
        if (file_put_contents($this->file, $sql, $append ? FILE_APPEND | LOCK_EX : LOCK_EX) === false) {
            throw new RuntimeException('نوشتن فایل پشتیبان دیتابیس ممکن نشد (دسترسی نوشتن storage را بررسی کنید).');
        }
    }
}
