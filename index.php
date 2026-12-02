<?php
$url = 'http://lab.vntu.org/api-server/lab8.php?' . http_build_query([
    'user' => 'student', 'pass' => 'p@ssw0rd'
]);
$json = @file_get_contents($url, false, stream_context_create([
    'http' => ['timeout' => 15]
]));
$testMode = ($json === false);

if ($testMode) {
    $json = file_get_contents(__DIR__ . '/data.json');
}
$people = [];
$error = '';

// Збираємо записи з усіх вкладених масивів та об’єктів.
function collectPeople($node, &$people) {
    if (is_object($node)) {
        $fields = get_object_vars($node);
        $row = [];
        foreach ($fields as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $row[$key] = $value;
            }
        }
        // Кінцевий об’єкт з полями вважаємо записом.
        if ($row && count($row) === count($fields)) {
            $people[] = $row;
            return;
        }
    }
    if (is_array($node) || is_object($node)) {
        foreach ($node as $child) {
            collectPeople($child, $people);
        }
    }
}
if ($json === false) {
    $error = 'Не вдалося отримати дані з API.';
} else {
    $data = json_decode($json);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $error = 'Помилка JSON: ' . json_last_error_msg();
    } else {
        collectPeople($data, $people);
        if (!$people) $error = 'Записи не знайдено.';
    }
}
$columns = [];
foreach ($people as $person) {
    $columns = array_unique(array_merge($columns, array_keys($person)));
}
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Лабораторна робота №8</title>
<style>
body {font: 16px Arial; margin: 40px; color: #222;}
table {border-collapse: collapse; width: 100%;}
th, td {border: 1px solid #aaa; padding: 10px; text-align: left;}
th {background: #e5edf5;}
</style>
</head>
<body>

<h1>Лабораторна робота №8 — REST API</h1>

<?php if ($testMode): ?>
<p>Тестовий режим: API університету недоступний.</p>
<?php endif; ?>

<?php if ($error): ?>
<p><?= e($error) ?></p>
<?php else: ?>
<p>Кількість записів: <?= count($people) ?></p>
<table>
<tr><?php foreach ($columns as $column): ?>
<th><?= e($column) ?></th>
<?php endforeach; ?></tr>
<?php foreach ($people as $person): ?>
<tr><?php foreach ($columns as $column): ?>
<td><?= e($person[$column] ?? '') ?></td>
<?php endforeach; ?></tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
</body>
</html>
