<?php

/** Send a JSON response and stop. */
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** Decode the JSON request body into an associative array. */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Cast an incoming value to the storage type for a field. */
function cast_value(string $type, $value)
{
    if ($value === null) {
        return in_array($type, ['int', 'float', 'percent'], true) ? 0 : '';
    }
    switch ($type) {
        case 'int':
            return (int) round((float) $value);
        case 'float':
        case 'percent':
            return (float) $value;
        default:
            return (string) $value;
    }
}

/**
 * Build an indexed column map for an entity, including managed period columns.
 * Returns: ['fields' => [name => type], 'periodic' => bool, 'title' => string]
 */
function entity_columns(array $def): array
{
    $fields = [];
    foreach ($def['fields'] as $f) {
        $fields[$f['name']] = $f['type'];
    }
    return [
        'fields' => $fields,
        'periodic' => !empty($def['periodic']),
        'title' => $def['title_field'] ?? array_key_first($fields),
    ];
}

/** Stream an array of associative rows as a CSV download. */
function csv_download(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        $line = [];
        foreach ($headers as $h) {
            $line[] = $row[$h] ?? '';
        }
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}

/** Current timestamp string used for created_at / updated_at columns. */
function now_string(): string
{
    return date('Y-m-d H:i:s');
}
