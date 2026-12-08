<?php
/**
 * Unified Data Layer for LeydiLand (لیدیلند)
 * Uses MySQL (PDO) on ParsPack production when available, or concurrent-safe JSON storage locally.
 */

class Database
{
    private static ?Database $instance = null;
    private string $mode = 'json';
    private ?PDO $pdo = null;
    private string $jsonDir;

    private function __construct()
    {
        $this->jsonDir = STORAGE_PATH . '/db';
        if (!is_dir($this->jsonDir)) {
            @mkdir($this->jsonDir, 0755, true);
        }
        if (!is_dir(UPLOAD_PATH)) {
            @mkdir(UPLOAD_PATH, 0755, true);
        }

        $wantMysql = (DB_DRIVER === 'mysql') || (DB_DRIVER === 'auto' && in_array('mysql', PDO::getAvailableDrivers(), true));
        if ($wantMysql) {
            try {
                $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
                $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $this->mode = 'mysql';
            } catch (Throwable $e) {
                if (DB_DRIVER === 'mysql') {
                    throw new RuntimeException('خطا در اتصال به پایگاه داده MySQL: ' . $e->getMessage());
                }
                $this->mode = 'json';
            }
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function getPdo(): ?PDO
    {
        return $this->pdo;
    }

    private function jsonFile(string $table): string
    {
        return $this->jsonDir . '/' . preg_replace('/[^a-z0-9_]/i', '', $table) . '.json';
    }

    private function readJsonTable(string $table): array
    {
        $file = $this->jsonFile($table);
        if (!file_exists($file)) {
            return ['auto_inc' => 1, 'rows' => []];
        }
        $fp = fopen($file, 'r');
        if (!$fp) {
            return ['auto_inc' => 1, 'rows' => []];
        }
        flock($fp, LOCK_SH);
        $content = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        $data = json_decode($content ?: '', true);
        if (!is_array($data) || !isset($data['rows'])) {
            return ['auto_inc' => 1, 'rows' => []];
        }
        return $data;
    }

    private function writeJsonTable(string $table, array $data): void
    {
        $file = $this->jsonFile($table);
        $fp = fopen($file, 'c+');
        if (!$fp) {
            throw new RuntimeException("Unable to open table $table");
        }
        flock($fp, LOCK_EX);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    public function all(string $table, string $orderBy = 'id', string $dir = 'ASC'): array
    {
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
        $orderBy = preg_replace('/[^a-z0-9_]/i', '', $orderBy);

        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->query("SELECT * FROM `{$table}` ORDER BY `{$orderBy}` {$dir}");
            return $stmt->fetchAll();
        }

        $data = $this->readJsonTable($table);
        $rows = $data['rows'];
        usort($rows, function ($a, $b) use ($orderBy, $dir) {
            $va = $a[$orderBy] ?? '';
            $vb = $b[$orderBy] ?? '';
            $cmp = $va <=> $vb;
            return $dir === 'DESC' ? -$cmp : $cmp;
        });
        return $rows;
    }

    public function find(string $table, int $id): ?array
    {
        return $this->findWhere($table, ['id' => $id]);
    }

    public function findWhere(string $table, array $conditions): ?array
    {
        $rows = $this->where($table, $conditions, 'id', 'ASC', 1);
        return $rows[0] ?? null;
    }

    public function where(string $table, array $conditions = [], string $orderBy = 'id', string $dir = 'ASC', ?int $limit = null): array
    {
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
        $orderBy = preg_replace('/[^a-z0-9_]/i', '', $orderBy);

        if ($this->mode === 'mysql') {
            $clauses = [];
            $params = [];
            foreach ($conditions as $col => $val) {
                $colClean = preg_replace('/[^a-z0-9_]/i', '', $col);
                if ($val === null) {
                    $clauses[] = "`{$colClean}` IS NULL";
                } else {
                    $clauses[] = "`{$colClean}` = ?";
                    $params[] = $val;
                }
            }
            $sql = "SELECT * FROM `{$table}`";
            if ($clauses) {
                $sql .= ' WHERE ' . implode(' AND ', $clauses);
            }
            $sql .= " ORDER BY `{$orderBy}` {$dir}";
            if ($limit !== null) {
                $sql .= ' LIMIT ' . (int)$limit;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        }

        $data = $this->readJsonTable($table);
        $filtered = array_values(array_filter($data['rows'], function ($row) use ($conditions) {
            foreach ($conditions as $col => $val) {
                $rowVal = $row[$col] ?? null;
                if ($val === null) {
                    if ($rowVal !== null) return false;
                } else {
                    if ((string)$rowVal !== (string)$val) return false;
                }
            }
            return true;
        }));

        usort($filtered, function ($a, $b) use ($orderBy, $dir) {
            $va = $a[$orderBy] ?? '';
            $vb = $b[$orderBy] ?? '';
            $cmp = $va <=> $vb;
            return $dir === 'DESC' ? -$cmp : $cmp;
        });

        if ($limit !== null) {
            return array_slice($filtered, 0, $limit);
        }
        return $filtered;
    }

    public function insert(string $table, array $row): int
    {
        if (!isset($row['created_at']) && $table !== 'settings') {
            $row['created_at'] = date('Y-m-d H:i:s');
        }

        if ($this->mode === 'mysql') {
            $cols = array_keys($row);
            $colSql = implode(', ', array_map(fn($c) => "`" . preg_replace('/[^a-z0-9_]/i', '', $c) . "`", $cols));
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $stmt = $this->pdo->prepare("INSERT INTO `{$table}` ({$colSql}) VALUES ({$placeholders})");
            $stmt->execute(array_values($row));
            return (int)$this->pdo->lastInsertId();
        }

        $data = $this->readJsonTable($table);
        if (!isset($row['id'])) {
            $row['id'] = $data['auto_inc']++;
        } else {
            $data['auto_inc'] = max($data['auto_inc'], ((int)$row['id']) + 1);
        }
        $data['rows'][] = $row;
        $this->writeJsonTable($table, $data);
        return (int)$row['id'];
    }

    public function update(string $table, int $id, array $fields): bool
    {
        if ($this->mode === 'mysql') {
            $sets = [];
            $params = [];
            foreach ($fields as $col => $val) {
                $colClean = preg_replace('/[^a-z0-9_]/i', '', $col);
                $sets[] = "`{$colClean}` = ?";
                $params[] = $val;
            }
            $params[] = $id;
            $sql = "UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE `id` = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        }

        $data = $this->readJsonTable($table);
        $updated = false;
        foreach ($data['rows'] as &$row) {
            if ((int)($row['id'] ?? 0) === $id) {
                foreach ($fields as $k => $v) {
                    $row[$k] = $v;
                }
                $updated = true;
                break;
            }
        }
        unset($row);
        if ($updated) {
            $this->writeJsonTable($table, $data);
        }
        return $updated;
    }

    public function delete(string $table, int $id): bool
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare("DELETE FROM `{$table}` WHERE `id` = ?");
            return $stmt->execute([$id]);
        }

        $data = $this->readJsonTable($table);
        $before = count($data['rows']);
        $data['rows'] = array_values(array_filter($data['rows'], fn($r) => (int)($r['id'] ?? 0) !== $id));
        if (count($data['rows']) !== $before) {
            $this->writeJsonTable($table, $data);
            return true;
        }
        return false;
    }

    public function getSettings(): array
    {
        if ($this->mode === 'mysql') {
            $rows = $this->pdo->query("SELECT `setting_key`, `setting_value` FROM `settings`")->fetchAll();
            $out = [];
            foreach ($rows as $r) {
                $out[$r['setting_key']] = $r['setting_value'];
            }
            return $out;
        }

        $data = $this->readJsonTable('settings');
        $out = [];
        foreach ($data['rows'] as $r) {
            if (isset($r['setting_key'])) {
                $out[$r['setting_key']] = $r['setting_value'] ?? '';
            }
        }
        return $out;
    }

    public function getSetting(string $key, string $default = ''): string
    {
        $all = $this->getSettings();
        return array_key_exists($key, $all) ? (string)$all[$key] : $default;
    }

    public function setSetting(string $key, string $value): void
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare(
                "INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)"
            );
            $stmt->execute([$key, $value]);
            return;
        }

        $data = $this->readJsonTable('settings');
        $found = false;
        foreach ($data['rows'] as &$r) {
            if (($r['setting_key'] ?? '') === $key) {
                $r['setting_value'] = $value;
                $found = true;
                break;
            }
        }
        unset($r);
        if (!$found) {
            $data['rows'][] = ['setting_key' => $key, 'setting_value' => $value];
        }
        $this->writeJsonTable('settings', $data);
    }
}
