<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();

$stmt = $pdo->query("
    SELECT
        doctors.id,
        doctors.full_name,
        doctors.phone,
        doctors.status,
        specializations.name AS specialization
    FROM doctors
    JOIN specializations
        ON specializations.id = doctors.specialization_id
    ORDER BY
        CASE
            WHEN instr(doctors.full_name, ' ') > 0
            THEN substr(doctors.full_name, 1, instr(doctors.full_name, ' ') - 1)
            ELSE doctors.full_name
        END COLLATE NOCASE
");

$doctors = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Клиника — врачи</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
            background: #f5f7fa;
            color: #263238;
        }
        h1 {
            color: #245b75;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            border: 1px solid #dce3e8;
            text-align: left;
        }
        th {
            background: #e5eff4;
        }
        a {
            color: #176b87;
            margin-right: 8px;
        }
        .add {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 18px;
            background: #287c68;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .status {
            color: #287c68;
        }
        .dismissed {
            color: #a33;
        }
    </style>
</head>
<body>
    <h1>Список врачей клиники</h1>

    <?php if (count($doctors) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ФИО</th>
                    <th>Специализация</th>
                    <th>Телефон</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($doctors as $doctor): ?>
                    <tr>
                        <td><?= h($doctor['full_name']) ?></td>
                        <td><?= h($doctor['specialization']) ?></td>
                        <td><?= h($doctor['phone']) ?></td>
                        <td class="<?= $doctor['status'] === 'active' ? 'status' : 'dismissed' ?>">
                            <?= $doctor['status'] === 'active' ? 'Работает' : 'Уволен' ?>
                        </td>
                        <td>
                            <a href="doctors.php?action=edit&id=<?= (int) $doctor['id'] ?>">Редактировать</a>
                            <a href="doctors.php?action=delete&id=<?= (int) $doctor['id'] ?>">Удалить</a>
                            <a href="schedule.php?doctor_id=<?= (int) $doctor['id'] ?>">График</a>
                            <a href="procedures.php?doctor_id=<?= (int) $doctor['id'] ?>">Оказанные услуги</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>В базе пока нет врачей.</p>
    <?php endif; ?>

    <a class="add" href="doctors.php?action=add">Добавить врача</a>
    <a class="add" href="appointments.php">Предварительная запись</a>
</body>
</html>
