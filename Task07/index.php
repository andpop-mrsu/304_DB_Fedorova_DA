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

// Получение списка врачей из базы данных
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

$doctorIds = array_map(
    static fn(array $doctor): int => (int)$doctor['id'],
    $doctors
);

// Получение выбранного номера врача
$rawDoctorId = $_GET['doctor_id'] ?? '';
$selectedDoctor = null;
$errorMessage = '';

if ($rawDoctorId !== '') {
    if (
        ctype_digit((string)$rawDoctorId) &&
        in_array((int)$rawDoctorId, $doctorIds, true)
    ) {
        $selectedDoctor = (int)$rawDoctorId;
    } else {
        $errorMessage = 'Выбран некорректный номер врача. Показаны все выполненные процедуры.';
    }
}

// Запрос выполненных процедур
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
$procedures = $stmt->fetchAll();

// Безопасное отображение данных в HTML
$escape = static function ($value): string {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Выполненные услуги стоматологической клиники</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 32px 16px;
            background-color: #f1f5f9;
            color: #1e293b;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 28px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.07);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 24px;
            font-size: 24px;
            color: #0f172a;
        }

        .filter-form {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        label {
            font-weight: 600;
        }

        select,
        button {
            padding: 10px 14px;
            font-size: 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
        }

        select {
            min-width: 260px;
            background-color: #ffffff;
        }

        button {
            background-color: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
            cursor: pointer;
        }

        button:hover {
            background-color: #1d4ed8;
        }

        .alert {
            margin-bottom: 20px;
            padding: 12px 16px;
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 6px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th,
        td {
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 600;
        }

        tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        tbody tr:hover {
            background-color: #eff6ff;
        }

        .empty {
            padding: 24px;
            text-align: center;
            color: #64748b;
        }

        .count {
            margin-top: 18px;
            color: #64748b;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            .container {
                padding: 18px;
            }

            h1 {
                font-size: 20px;
            }

            .filter-form {
                align-items: stretch;
                flex-direction: column;
            }

            select,
            button {
                width: 100%;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <h1>Список оказанных услуг стоматологической клиники</h1>

    <form method="get" action="index.php" class="filter-form">

        <label for="doctor-select">Выберите врача:</label>

        <select name="doctor_id" id="doctor-select">

            <option value="">Все врачи</option>

            <?php foreach ($doctors as $doctor): ?>

                <option
                    value="<?= $escape($doctor['id']) ?>"
                    <?= $selectedDoctor === (int)$doctor['id'] ? 'selected' : '' ?>
                >
                    <?= $escape($doctor['id'] . ' — ' . $doctor['full_name']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Показать</button>

    </form>

    <?php if ($errorMessage !== ''): ?>

        <div class="alert">
            <?= $escape($errorMessage) ?>
        </div>

    <?php endif; ?>

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>№ врача</th>
                    <th>ФИО врача</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th>Стоимость, руб.</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($procedures)): ?>

                    <tr>
                        <td colspan="5" class="empty">
                            Выполненные процедуры не найдены.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($procedures as $procedure): ?>

                        <tr>
                            <td>
                                <?= $escape($procedure['doctor_id']) ?>
                            </td>

                            <td>
                                <?= $escape($procedure['doctor_name']) ?>
                            </td>

                            <td>
                                <?= $escape($procedure['work_date']) ?>
                            </td>

                            <td>
                                <?= $escape($procedure['service_title']) ?>
                            </td>

                            <td>
                                <?= $escape(number_format(
                                    (float)$procedure['actual_price'],
                                    2,
                                    '.',
                                    ' '
                                )) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="count">
        Всего записей: <?= count($procedures) ?>
    </div>

</div>
</body>
</html>
