<?php

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/entities.php';

class Api
{
    private array $entities;

    public function __construct()
    {
        $this->entities = entity_definitions();
    }

    /**
     * Route an API request. $segments is the path after /api/ split on '/'.
     */
    public function handle(string $method, array $segments): void
    {
        $resource = $segments[0] ?? '';

        // Fixed endpoints first.
        switch ($resource) {
            case 'schema':
                json_response($this->schema());
            case 'settings':
                if ($method === 'GET') json_response($this->getSettings());
                if ($method === 'PUT' || $method === 'POST') json_response($this->updateSettings(read_json_body()));
                json_response(['error' => 'Method not allowed'], 405);
            case 'dashboard':
                json_response($this->dashboard());
            case 'analytics':
                json_response($this->analytics((int) ($segments[1] ?? date('Y'))));
            case 'comparison':
                json_response($this->comparison());
            case 'monthly-report':
                json_response($this->monthlyReport());
            case 'yearly-report':
                json_response($this->yearlyReport());
            case 'monthly-overview':
                if ($method === 'GET') json_response($this->getOverview());
                if ($method === 'POST' || $method === 'PUT') json_response($this->saveOverview(read_json_body()));
                json_response(['error' => 'Method not allowed'], 405);
        }

        // Generic entity routes.
        if (isset($this->entities[$resource])) {
            $def = $this->entities[$resource];
            $sub = $segments[1] ?? null;

            if ($sub === 'bulk' && $method === 'POST') {
                json_response($this->bulkInsert($def, read_json_body()));
            }
            if ($sub === 'export' && $method === 'GET') {
                $this->exportCsv($def); // streams + exits
            }
            if ($sub !== null && is_numeric($sub)) {
                if ($method === 'PUT') json_response($this->update($def, (int) $sub, read_json_body()));
                if ($method === 'DELETE') json_response($this->delete($def, (int) $sub));
            }
            if ($sub === null) {
                if ($method === 'GET') json_response($this->listRows($def));
                if ($method === 'POST') json_response($this->insert($def, read_json_body()), 201);
            }
            json_response(['error' => 'Method not allowed'], 405);
        }

        json_response(['error' => 'Not found'], 404);
    }

    // ─── Generic CRUD ────────────────────────────────────────────────────────

    private function periodFilter(array $cols, array &$params): string
    {
        if (!$cols['periodic']) {
            return '';
        }
        $conds = [];
        if (!empty($_GET['month'])) {
            $conds[] = '`month` = ?';
            $params[] = (int) $_GET['month'];
        }
        if (!empty($_GET['year'])) {
            $conds[] = '`year` = ?';
            $params[] = (int) $_GET['year'];
        }
        return $conds ? ' WHERE ' . implode(' AND ', $conds) : '';
    }

    private function listRows(array $def): array
    {
        $cols = entity_columns($def);
        $params = [];
        $where = $this->periodFilter($cols, $params);
        $order = $def['order_by'] ?? 'id DESC';
        $sql = "SELECT * FROM `{$def['table']}`{$where} ORDER BY {$order}";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function buildInsert(array $def, array $data): array
    {
        $cols = entity_columns($def);
        $columns = [];
        $placeholders = [];
        $values = [];
        foreach ($cols['fields'] as $name => $type) {
            $columns[] = "`$name`";
            $placeholders[] = '?';
            $values[] = cast_value($type, $data[$name] ?? null);
        }
        if ($cols['periodic']) {
            $columns[] = '`month`';
            $placeholders[] = '?';
            $values[] = isset($data['month']) && $data['month'] !== '' ? (int) $data['month'] : null;
            $columns[] = '`year`';
            $placeholders[] = '?';
            $values[] = isset($data['year']) && $data['year'] !== '' ? (int) $data['year'] : null;
        }
        $columns[] = '`created_at`';
        $placeholders[] = '?';
        $values[] = now_string();

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $def['table'],
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        return [$sql, $values];
    }

    private function insert(array $def, array $data): array
    {
        [$sql, $values] = $this->buildInsert($def, $data);
        $pdo = Database::pdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $id = (int) $pdo->lastInsertId();
        return $this->find($def, $id);
    }

    private function update(array $def, int $id, array $data): array
    {
        $cols = entity_columns($def);
        $sets = [];
        $values = [];
        foreach ($cols['fields'] as $name => $type) {
            if (array_key_exists($name, $data)) {
                $sets[] = "`$name` = ?";
                $values[] = cast_value($type, $data[$name]);
            }
        }
        if ($cols['periodic']) {
            if (array_key_exists('month', $data)) {
                $sets[] = '`month` = ?';
                $values[] = $data['month'] !== '' ? (int) $data['month'] : null;
            }
            if (array_key_exists('year', $data)) {
                $sets[] = '`year` = ?';
                $values[] = $data['year'] !== '' ? (int) $data['year'] : null;
            }
        }
        if ($sets) {
            $values[] = $id;
            $sql = sprintf('UPDATE `%s` SET %s WHERE id = ?', $def['table'], implode(', ', $sets));
            Database::pdo()->prepare($sql)->execute($values);
        }
        return $this->find($def, $id);
    }

    private function delete(array $def, int $id): array
    {
        $stmt = Database::pdo()->prepare("DELETE FROM `{$def['table']}` WHERE id = ?");
        $stmt->execute([$id]);
        return ['ok' => true, 'id' => $id];
    }

    private function find(array $def, int $id): array
    {
        $stmt = Database::pdo()->prepare("SELECT * FROM `{$def['table']}` WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: [];
    }

    private function bulkInsert(array $def, array $rows): array
    {
        if (!$rows) {
            return ['inserted' => 0];
        }
        $pdo = Database::pdo();
        $count = 0;
        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                [$sql, $values] = $this->buildInsert($def, $row);
                $pdo->prepare($sql)->execute($values);
                $count++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_response(['error' => 'Import failed: ' . $e->getMessage()], 400);
        }
        return ['inserted' => $count];
    }

    private function exportCsv(array $def): void
    {
        $rows = $this->listRows($def);
        $headers = array_map(fn($f) => $f['name'], $def['fields']);
        if (!empty($def['periodic'])) {
            $headers[] = 'month';
            $headers[] = 'year';
        }
        $filename = str_replace('_', '-', $def['table']) . '-' . date('Y-m-d') . '.csv';
        csv_download($filename, $headers, $rows);
    }

    // ─── Settings ────────────────────────────────────────────────────────────

    private function getSettings(): array
    {
        $rows = Database::pdo()->query('SELECT `key`, `value` FROM `app_settings`')->fetchAll();
        $out = default_settings();
        foreach ($rows as $r) {
            $out[$r['key']] = $r['value'];
        }
        return $out;
    }

    private function updateSettings(array $data): array
    {
        $pdo = Database::pdo();
        $driver = Database::driver();
        $sql = $driver === 'sqlite'
            ? 'INSERT INTO `app_settings` (`key`, `value`) VALUES (?, ?) ON CONFLICT(`key`) DO UPDATE SET `value` = excluded.value'
            : 'INSERT INTO `app_settings` (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)';
        $stmt = $pdo->prepare($sql);
        foreach ($data as $k => $v) {
            $stmt->execute([(string) $k, (string) $v]);
        }
        return $this->getSettings();
    }

    // ─── Monthly overview (upsert per month/year) ─────────────────────────────

    private function getOverview()
    {
        $pdo = Database::pdo();
        if (!empty($_GET['month']) && !empty($_GET['year'])) {
            $stmt = $pdo->prepare('SELECT * FROM `monthly_overview` WHERE month = ? AND year = ?');
            $stmt->execute([(int) $_GET['month'], (int) $_GET['year']]);
            $row = $stmt->fetch();
            return $row ?: ['month' => (int) $_GET['month'], 'year' => (int) $_GET['year']];
        }
        return $pdo->query('SELECT * FROM `monthly_overview` ORDER BY year DESC, month DESC')->fetchAll();
    }

    private function saveOverview(array $d): array
    {
        $month = (int) ($d['month'] ?? 0);
        $year = (int) ($d['year'] ?? 0);
        if (!$month || !$year) {
            json_response(['error' => 'month and year are required'], 400);
        }
        $pdo = Database::pdo();
        $fields = monthly_overview_fields();

        $stmt = $pdo->prepare('SELECT id FROM `monthly_overview` WHERE month = ? AND year = ?');
        $stmt->execute([$month, $year]);
        $exists = $stmt->fetch();

        if ($exists) {
            $sets = [];
            $values = [];
            foreach ($fields as $f) {
                $sets[] = "`{$f['name']}` = ?";
                $values[] = cast_value($f['type'], $d[$f['name']] ?? 0);
            }
            $sets[] = '`notes` = ?';
            $values[] = (string) ($d['notes'] ?? '');
            $sets[] = '`updated_at` = ?';
            $values[] = now_string();
            $values[] = $month;
            $values[] = $year;
            $sql = 'UPDATE `monthly_overview` SET ' . implode(', ', $sets) . ' WHERE month = ? AND year = ?';
            $pdo->prepare($sql)->execute($values);
        } else {
            $cols = ['`month`', '`year`'];
            $ph = ['?', '?'];
            $values = [$month, $year];
            foreach ($fields as $f) {
                $cols[] = "`{$f['name']}`";
                $ph[] = '?';
                $values[] = cast_value($f['type'], $d[$f['name']] ?? 0);
            }
            $cols[] = '`notes`';
            $ph[] = '?';
            $values[] = (string) ($d['notes'] ?? '');
            $cols[] = '`created_at`';
            $ph[] = '?';
            $values[] = now_string();
            $cols[] = '`updated_at`';
            $ph[] = '?';
            $values[] = now_string();
            $sql = 'INSERT INTO `monthly_overview` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $ph) . ')';
            $pdo->prepare($sql)->execute($values);
        }

        $stmt = $pdo->prepare('SELECT * FROM `monthly_overview` WHERE month = ? AND year = ?');
        $stmt->execute([$month, $year]);
        return $stmt->fetch() ?: [];
    }

    // ─── Aggregations ──────────────────────────────────────────────────────────

    private function countFor(string $table, int $month, int $year): int
    {
        $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM `$table` WHERE month = ? AND year = ?");
        $stmt->execute([$month, $year]);
        return (int) $stmt->fetchColumn();
    }

    private function dashboard(): array
    {
        $month = (int) ($_GET['month'] ?? date('n'));
        $year = (int) ($_GET['year'] ?? date('Y'));
        $pdo = Database::pdo();

        $counts = [];
        foreach ($this->entities as $slug => $def) {
            if (!empty($def['periodic'])) {
                $counts[$slug] = $this->countFor($def['table'], $month, $year);
            }
        }

        $emailStmt = $pdo->prepare('SELECT COUNT(*) c, COALESCE(AVG(open_rate),0) ao, COALESCE(AVG(click_rate),0) ac, COALESCE(SUM(recipients),0) tr FROM `email_campaigns` WHERE month = ? AND year = ?');
        $emailStmt->execute([$month, $year]);
        $email = $emailStmt->fetch();

        // Task status breakdown.
        $taskStmt = $pdo->prepare('SELECT status, COUNT(*) c FROM `tasks` WHERE month = ? AND year = ? GROUP BY status');
        $taskStmt->execute([$month, $year]);
        $tasks = ['planned' => 0, 'ongoing' => 0, 'done' => 0];
        foreach ($taskStmt->fetchAll() as $r) {
            $tasks[$r['status']] = (int) $r['c'];
        }

        $campStmt = $pdo->prepare('SELECT status, COUNT(*) c FROM `campaigns` WHERE month = ? AND year = ? GROUP BY status');
        $campStmt->execute([$month, $year]);
        $campaigns = ['planned' => 0, 'ongoing' => 0, 'done' => 0];
        foreach ($campStmt->fetchAll() as $r) {
            $campaigns[$r['status']] = (int) $r['c'];
        }

        $ovStmt = $pdo->prepare('SELECT * FROM `monthly_overview` WHERE month = ? AND year = ?');
        $ovStmt->execute([$month, $year]);
        $overview = $ovStmt->fetch() ?: null;

        return [
            'month' => $month,
            'year' => $year,
            'counts' => $counts,
            'email' => [
                'count' => (int) $email['c'],
                'avg_open' => (float) $email['ao'],
                'avg_click' => (float) $email['ac'],
                'total_recipients' => (int) $email['tr'],
            ],
            'tasks' => $tasks,
            'campaigns' => $campaigns,
            'overview' => $overview,
        ];
    }

    private function analytics(int $year): array
    {
        $pdo = Database::pdo();
        $content = [];
        $emails = [];
        $overview = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = ['month' => $m];
            foreach ($this->entities as $slug => $def) {
                if (!empty($def['periodic'])) {
                    $row[$slug] = $this->countFor($def['table'], $m, $year);
                }
            }
            $content[] = $row;

            $st = $pdo->prepare('SELECT COUNT(*) c, COALESCE(AVG(open_rate),0) ao, COALESCE(AVG(click_rate),0) ac, COALESCE(SUM(recipients),0) tr FROM `email_campaigns` WHERE month = ? AND year = ?');
            $st->execute([$m, $year]);
            $e = $st->fetch();
            $emails[] = ['month' => $m, 'count' => (int) $e['c'], 'avg_open' => (float) $e['ao'], 'avg_click' => (float) $e['ac'], 'total_recipients' => (int) $e['tr']];

            $ov = $pdo->prepare('SELECT * FROM `monthly_overview` WHERE month = ? AND year = ?');
            $ov->execute([$m, $year]);
            $overview[] = $ov->fetch() ?: ['month' => $m, 'year' => $year];
        }
        return ['year' => $year, 'content' => $content, 'emails' => $emails, 'overview' => $overview];
    }

    /** Trailing-N-month series for the comparison page, ending at month/year. */
    private function comparison(): array
    {
        $month = (int) ($_GET['month'] ?? date('n'));
        $year = (int) ($_GET['year'] ?? date('Y'));
        $n = max(2, min(12, (int) ($_GET['months'] ?? 6)));
        $pdo = Database::pdo();

        $series = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $m = $month - $i;
            $y = $year;
            while ($m <= 0) {
                $m += 12;
                $y -= 1;
            }
            $point = ['month' => $m, 'year' => $y, 'label' => date('M Y', mktime(0, 0, 0, $m, 1, $y))];
            foreach ($this->entities as $slug => $def) {
                if (!empty($def['periodic'])) {
                    $point[$slug] = $this->countFor($def['table'], $m, $y);
                }
            }
            $st = $pdo->prepare('SELECT COALESCE(AVG(open_rate),0) ao, COALESCE(AVG(click_rate),0) ac, COALESCE(SUM(recipients),0) tr FROM `email_campaigns` WHERE month = ? AND year = ?');
            $st->execute([$m, $y]);
            $e = $st->fetch();
            $point['email_open'] = round((float) $e['ao'], 2);
            $point['email_click'] = round((float) $e['ac'], 2);
            $point['email_recipients'] = (int) $e['tr'];

            $ov = $pdo->prepare('SELECT * FROM `monthly_overview` WHERE month = ? AND year = ?');
            $ov->execute([$m, $y]);
            $o = $ov->fetch();
            $metricKeys = ['active_users', 'new_users', 'total_clicks', 'total_impressions', 'yt_views', 'yt_subscribers', 'li_followers', 'fb_follows', 'community_total'];
            foreach ($metricKeys as $k) {
                $point[$k] = $o ? (float) ($o[$k] ?? 0) : 0;
            }
            $series[] = $point;
        }
        return ['series' => $series, 'months' => $n];
    }

    private function monthlyReport(): array
    {
        $month = (int) ($_GET['month'] ?? date('n'));
        $year = (int) ($_GET['year'] ?? date('Y'));
        $pdo = Database::pdo();
        $sections = [];
        foreach ($this->entities as $slug => $def) {
            if (empty($def['periodic'])) {
                continue;
            }
            $stmt = $pdo->prepare("SELECT * FROM `{$def['table']}` WHERE month = ? AND year = ? ORDER BY " . ($def['order_by'] ?? 'id DESC'));
            $stmt->execute([$month, $year]);
            $sections[$slug] = ['label' => $def['label'], 'rows' => $stmt->fetchAll()];
        }
        $ov = $pdo->prepare('SELECT * FROM `monthly_overview` WHERE month = ? AND year = ?');
        $ov->execute([$month, $year]);
        return [
            'month' => $month,
            'year' => $year,
            'sections' => $sections,
            'overview' => $ov->fetch() ?: null,
            'dashboard' => $this->dashboardFor($month, $year),
        ];
    }

    private function dashboardFor(int $month, int $year): array
    {
        $_GET['month'] = $month;
        $_GET['year'] = $year;
        return $this->dashboard();
    }

    private function yearlyReport(): array
    {
        $year = (int) ($_GET['year'] ?? date('Y'));
        $pdo = Database::pdo();

        $totals = [];
        foreach ($this->entities as $slug => $def) {
            if (!empty($def['periodic'])) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$def['table']}` WHERE year = ?");
                $stmt->execute([$year]);
                $totals[$slug] = ['label' => $def['label'], 'total' => (int) $stmt->fetchColumn()];
            }
        }

        // Sum the additive overview metrics across the year.
        $sumCols = ['active_users', 'new_users', 'total_clicks', 'total_impressions', 'yt_views', 'yt_watch_time', 'fb_reach', 'li_impressions', 'tw_impressions'];
        $select = implode(', ', array_map(fn($c) => "COALESCE(SUM(`$c`),0) AS `$c`", $sumCols));
        $stmt = $pdo->prepare("SELECT $select FROM `monthly_overview` WHERE year = ?");
        $stmt->execute([$year]);
        $overviewTotals = $stmt->fetch() ?: [];

        // Latest snapshot metrics (followers etc.) — take the most recent month present.
        $snap = $pdo->prepare('SELECT yt_subscribers, li_followers, fb_follows, community_total FROM `monthly_overview` WHERE year = ? ORDER BY month DESC LIMIT 1');
        $snap->execute([$year]);
        $latest = $snap->fetch() ?: [];

        $emailStmt = $pdo->prepare('SELECT COUNT(*) c, COALESCE(AVG(open_rate),0) ao, COALESCE(AVG(click_rate),0) ac, COALESCE(SUM(recipients),0) tr FROM `email_campaigns` WHERE year = ?');
        $emailStmt->execute([$year]);
        $email = $emailStmt->fetch();

        return [
            'year' => $year,
            'totals' => $totals,
            'overview_totals' => $overviewTotals,
            'latest' => $latest,
            'email' => [
                'count' => (int) $email['c'],
                'avg_open' => round((float) $email['ao'], 2),
                'avg_click' => round((float) $email['ac'], 2),
                'total_recipients' => (int) $email['tr'],
            ],
            'analytics' => $this->analytics($year),
        ];
    }

    // ─── Schema for the frontend form/table builder ───────────────────────────

    private function schema(): array
    {
        $entities = [];
        foreach ($this->entities as $slug => $def) {
            $entities[$slug] = [
                'slug' => $slug,
                'table' => $def['table'],
                'label' => $def['label'],
                'singular' => $def['singular'],
                'icon' => $def['icon'],
                'group' => $def['group'],
                'periodic' => !empty($def['periodic']),
                'title_field' => $def['title_field'] ?? null,
                'fields' => $def['fields'],
            ];
        }
        return [
            'entities' => $entities,
            'overview_groups' => monthly_overview_groups(),
            'default_settings' => default_settings(),
        ];
    }
}
