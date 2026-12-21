<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$doctorId = (int) ($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
$error = '';

$doctorStmt = $pdo->prepare("SELECT id, full_name FROM doctors WHERE id = ?");
$doctorStmt->execute([$doctorId]);
$doctor = $doctorStmt->fetch();

if (!$doctor) {
    exit('Врач не найден.');
}

$weekdays = [
    1 => 'Понедельник',
    2 => 'Вторник',
    3 => 'Среда',
    4 => 'Четверг',
    5 => 'Пятница',
    6 => 'Суббота',
    7 => 'Воскресенье'
];

$schedule = [
    'weekday' => 1,
    'start_time' => '09:00',
    'end_time' => '18:00'
];

if (in_array($action, ['edit', 'delete'], true)) {
    $stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE id = ? AND doctor_id = ?");
    $stmt->execute([$id, $doctorId]);
    $existingSchedule = $stmt->fetch();

    if (!$existingSchedule) {
        exit('Запись графика не найдена.');
    }

    $schedule = $existingSchedule;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM doctor_schedules WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$id, $doctorId]);
        header('Location: schedule.php?doctor_id=' . $doctorId);
        exit;
    }

    $schedule = [
        'weekday' => (int) ($_POST['weekday'] ?? 0),
        'start_time' => $_POST['start_time'] ?? '',
        'end_time' => $_POST['end_time'] ?? ''
    ];

    if (
        !isset($weekdays[$schedule['weekday']]) ||
        $schedule['start_time'] === '' ||
        $schedule['end_time'] === '' ||
        $schedule['end_time'] <= $schedule['start_time']
    ) {
        $error = 'Проверьте день недели и время работы.';
    } else {
        try {
            if ($action === 'edit') {
                $stmt = $pdo->prepare("
                    UPDATE doctor_schedules
                    SET weekday = ?, start_time = ?, end_time = ?
                    WHERE id = ? AND doctor_id = ?
                ");
                $stmt->execute([
                    $schedule['weekday'],
                    $schedule['start_time'],
                    $schedule['end_time'],
                    $id,
                    $doctorId
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO doctor_schedules (doctor_id, weekday, start_time, end_time)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $doctorId,
                    $schedule['weekday'],
                    $schedule['start_time'],
                    $schedule['end_time']
                ]);
            }

            header('Location: schedule.php?doctor_id=' . $doctorId);
            exit;
        } catch (PDOException $e) {
            $error = 'Не удалось сохранить график. Возможно, такое рабочее время уже существует.';
        }
    }
}

$stmt = $pdo->prepare("
    SELECT *
    FROM doctor_schedules
    WHERE doctor_id = ?
    ORDER BY weekday, start_time
");
$stmt->execute([$doctorId]);
$schedules = $stmt->fetchAll();

$isForm = in_array($action, ['add', 'edit'], true);
$isDelete = $action === 'delete';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>График работы врача</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 35px auto;
            padding: 0 20px;
            background: #f5f7fa;
            color: #263238;
        }
        h1 {
            color: #245b75;
        }
        table, form {
            width: 100%;
            background: white;
            border-collapse: collapse;
            padding: 20px;
            box-sizing: border-box;
        }
        th, td {
            padding: 12px;
            border: 1px solid #dce3e8;
            text-align: left;
        }
        th {
            background: #e5eff4;
        }
        label {
            display: block;
            margin: 15px 0;
        }
        input, select {
            display: block;
            width: 100%;
            padding: 9px;
            margin-top: 6px;
            box-sizing: border-box;
        }
        button, .add {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #287c68;
            color: white;
            border: 0;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }
        a {
            color: #176b87;
            margin-right: 8px;
        }
        .error {
            color: #a33;
        }
    </style>
</head>
<body>
    <h1>График работы: <?= h($doctor['full_name']) ?></h1>

    <?php if ($error !== ''): ?>
        <p class="error"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if ($isDelete): ?>
        <form method="post">
            <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
            <p>Удалить эту запись графика?</p>
            <p>
                <?= h($weekdays[$schedule['weekday']]) ?>,
                <?= h($schedule['start_time']) ?>–<?= h($schedule['end_time']) ?>
            </p>
            <button type="submit">Подтвердить удаление</button>
        </form>
    <?php elseif ($isForm): ?>
        <form method="post">
            <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">

            <label>
                День недели:
                <select name="weekday" required>
                    <?php foreach ($weekdays as $number => $name): ?>
                        <option value="<?= $number ?>" <?= (int) $schedule['weekday'] === $number ? 'selected' : '' ?>>
                            <?= h($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Начало работы:
                <input type="time" name="start_time" value="<?= h($schedule['start_time']) ?>" required>
            </label>

            <label>
                Окончание работы:
                <input type="time" name="end_time" value="<?= h($schedule['end_time']) ?>" required>
            </label>

            <button type="submit">Сохранить</button>
        </form>
    <?php else: ?>
        <?php if (count($schedules) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>День недели</th>
                        <th>Начало</th>
                        <th>Окончание</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedules as $item): ?>
                        <tr>
                            <td><?= h($weekdays[$item['weekday']]) ?></td>
                            <td><?= h($item['start_time']) ?></td>
                            <td><?= h($item['end_time']) ?></td>
                            <td>
                                <a href="schedule.php?doctor_id=<?= $doctorId ?>&action=edit&id=<?= (int) $item['id'] ?>">Редактировать</a>
                                <a href="schedule.php?doctor_id=<?= $doctorId ?>&action=delete&id=<?= (int) $item['id'] ?>">Удалить</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>График пока не заполнен.</p>
        <?php endif; ?>

        <a class="add" href="schedule.php?doctor_id=<?= $doctorId ?>&action=add">Добавить рабочее время</a>
    <?php endif; ?>

    <p><a href="index.php">Вернуться к списку врачей</a></p>
</body>
</html>
