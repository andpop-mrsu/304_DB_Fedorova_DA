<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/clinic.db';
$initSqlPath = __DIR__ . '/db_init.sql';

// Подключение к базе данных
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON;');

// Проверка существования таблицы doctors
$tableExists = (int)$pdo->query(
    "SELECT COUNT(*) FROM sqlite_master
     WHERE type = 'table' AND name = 'doctors'"
)->fetchColumn();

// Создание базы данных при первом запуске
if ($tableExists === 0) {
    if (!file_exists($initSqlPath)) {
        throw new RuntimeException('Файл db_init.sql не найден.');
    }

    $initSql = file_get_contents($initSqlPath);

    if ($initSql === false) {
        throw new RuntimeException('Не удалось прочитать db_init.sql.');
    }

    $pdo->exec($initSql);
}

// Получение списка врачей непосредственно из базы данных
$doctorsSql = "
    SELECT id, full_name
    FROM doctors
    ORDER BY
        CASE
            WHEN instr(full_name, ' ') > 0
            THEN substr(full_name, 1, instr(full_name, ' ') - 1)
            ELSE full_name
        END,
        full_name
";

$doctors = $pdo->query($doctorsSql)->fetchAll();

if (empty($doctors)) {
    echo 'В базе данных нет врачей.' . PHP_EOL;
    exit(0);
}

// Получение доступных номеров врачей
$doctorIds = array_map(
    static fn(array $doctor): int => (int)$doctor['id'],
    $doctors
);

// Вывод списка врачей
echo PHP_EOL . 'СПИСОК ВРАЧЕЙ КЛИНИКИ' . PHP_EOL;
echo str_repeat('-', 50) . PHP_EOL;

foreach ($doctors as $doctor) {
    echo $doctor['id'] . ' — ' . $doctor['full_name'] . PHP_EOL;
}

echo PHP_EOL;

// Ввод номера врача
$selectedDoctor = null;

while (true) {
    echo 'Введите номер врача или нажмите Enter для вывода всех: ';

    $line = fgets(STDIN);

    if ($line === false) {
        exit(0);
    }

    $input = trim($line);

    if ($input === '') {
        break;
    }

    if (
        ctype_digit($input) &&
        in_array((int)$input, $doctorIds, true)
    ) {
        $selectedDoctor = (int)$input;
        break;
    }

    echo 'Некорректный номер врача. Доступные номера: '
        . implode(', ', $doctorIds) . PHP_EOL;
}

// Запрос списка выполненных процедур
$sql = "
    SELECT
        d.id AS doctor_id,
        d.full_name AS doctor_name,
        cp.performed_at AS work_date,
        s.title AS service_title,
        cp.actual_price AS actual_price
    FROM completed_procedures cp
    JOIN doctors d ON cp.doctor_id = d.id
    JOIN services s ON cp.service_id = s.id
";

if ($selectedDoctor !== null) {
    $sql .= " WHERE d.id = :doctor_id";
}

$sql .= "
    ORDER BY
        CASE
            WHEN instr(d.full_name, ' ') > 0
            THEN substr(d.full_name, 1, instr(d.full_name, ' ') - 1)
            ELSE d.full_name
        END,
        cp.performed_at ASC
";

$stmt = $pdo->prepare($sql);

if ($selectedDoctor !== null) {
    $stmt->bindValue(':doctor_id', $selectedDoctor, PDO::PARAM_INT);
}

$stmt->execute();

$rows = $stmt->fetchAll();

// Заголовки таблицы
$headers = [
    'doctor_id' => '№ врача',
    'doctor_name' => 'ФИО врача',
    'work_date' => 'Дата работы',
    'service_title' => 'Услуга',
    'actual_price' => 'Стоимость'
];

// Вычисление ширины строк с учётом кириллицы
$length = static function (string $value): int {
    if (function_exists('mb_strwidth')) {
        return mb_strwidth($value, 'UTF-8');
    }

    preg_match_all('/./us', $value, $matches);
    return count($matches[0]);
};

// Дополнение строки пробелами
$pad = static function (string $value, int $width) use ($length): string {
    return $value . str_repeat(' ', max(0, $width - $length($value)));
};

// Определение ширины столбцов
$widths = [];

foreach ($headers as $key => $header) {
    $widths[$key] = $length($header);
}

foreach ($rows as $row) {
    foreach ($headers as $key => $header) {
        $value = (string)($row[$key] ?? '');

        if ($key === 'actual_price') {
            $value = number_format((float)$row[$key], 2, '.', '');
        }

        $widths[$key] = max($widths[$key], $length($value));
    }
}

// Формирование горизонтальных границ таблицы
$keys = array_keys($headers);
$lastKey = end($keys);

$top = '┌';
$middle = '├';
$bottom = '└';

foreach ($keys as $key) {
    $segment = str_repeat('─', $widths[$key] + 2);

    $top .= $segment . ($key === $lastKey ? '┐' : '┬');
    $middle .= $segment . ($key === $lastKey ? '┤' : '┼');
    $bottom .= $segment . ($key === $lastKey ? '┘' : '┴');
}

// Вывод таблицы
echo PHP_EOL . $top . PHP_EOL . '│';

foreach ($headers as $key => $header) {
    echo ' ' . $pad($header, $widths[$key]) . ' │';
}

echo PHP_EOL . $middle . PHP_EOL;

if (empty($rows)) {
    echo '│ ' . $pad('Нет выполненных процедур.', array_sum($widths) + count($widths) * 3 - 1) . '│' . PHP_EOL;
} else {
    foreach ($rows as $row) {
        echo '│';

        foreach ($keys as $key) {
            $value = (string)($row[$key] ?? '');

            if ($key === 'actual_price') {
                $value = number_format((float)$row[$key], 2, '.', '');
            }

            echo ' ' . $pad($value, $widths[$key]) . ' │';
        }

        echo PHP_EOL;
    }
}

echo $bottom . PHP_EOL;
