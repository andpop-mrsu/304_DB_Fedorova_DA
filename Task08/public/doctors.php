<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$action = $_GET['action'] ?? 'add';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error = '';

$specializations = $pdo->query("SELECT id, name FROM specializations ORDER BY name")->fetchAll();

$doctor = [
    'full_name' => '',
    'specialization_id' => '',
    'phone' => '',
    'salary_percent' => '35',
    'hire_date' => date('Y-m-d'),
    'dismissal_date' => '',
    'status' => 'active'
];

if (in_array($action, ['edit', 'delete'], true)) {
    $stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ?");
    $stmt->execute([$id]);
    $existingDoctor = $stmt->fetch();

    if (!$existingDoctor) {
        exit('Врач не найден.');
    }

    $doctor = $existingDoctor;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM doctors WHERE id = ?");
            $stmt->execute([$id]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Не удалось удалить врача. Возможно, с ним связаны записи или оказанные услуги.';
        }
    } else {
        $doctor = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'specialization_id' => (int) ($_POST['specialization_id'] ?? 0),
            'phone' => trim($_POST['phone'] ?? ''),
            'salary_percent' => (float) ($_POST['salary_percent'] ?? 0),
            'hire_date' => $_POST['hire_date'] ?? '',
            'dismissal_date' => $_POST['dismissal_date'] ?? '',
            'status' => $_POST['status'] ?? 'active'
        ];

        if (
            $doctor['full_name'] === '' ||
            $doctor['specialization_id'] <= 0 ||
            $doctor['phone'] === '' ||
            $doctor['hire_date'] === '' ||
            $doctor['salary_percent'] <= 0 ||
            $doctor['salary_percent'] > 100 ||
            !in_array($doctor['status'], ['active', 'dismissed'], true)
        ) {
            $error = 'Проверьте заполнение полей.';
        } elseif (
            $doctor['status'] === 'dismissed' &&
            $doctor['dismissal_date'] === ''
        ) {
            $error = 'Для уволенного врача укажите дату увольнения.';
        } elseif (
            $doctor['status'] === 'active' &&
            $doctor['dismissal_date'] !== ''
        ) {
            $error = 'У работающего врача не должна быть указана дата увольнения.';
        } else {
            try {
                if ($action === 'edit') {
                    $stmt = $pdo->prepare("
                        UPDATE doctors
                        SET full_name = ?,
                            specialization_id = ?,
                            phone = ?,
                            salary_percent = ?,
                            hire_date = ?,
                            dismissal_date = ?,
                            status = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $doctor['full_name'],
                        $doctor['specialization_id'],
                        $doctor['phone'],
                        $doctor['salary_percent'],
                        $doctor['hire_date'],
                        $doctor['dismissal_date'] ?: null,
                        $doctor['status'],
                        $id
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO doctors (
                            full_name,
                            specialization_id,
                            phone,
                            salary_percent,
                            hire_date,
                            dismissal_date,
                            status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $doctor['full_name'],
                        $doctor['specialization_id'],
                        $doctor['phone'],
                        $doctor['salary_percent'],
                        $doctor['hire_date'],
                        $doctor['dismissal_date'] ?: null,
                        $doctor['status']
                    ]);
                }

                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Не удалось сохранить данные. Проверьте правильность заполнения.';
            }
        }
    }
}

$isDelete = $action === 'delete';
$isEdit = $action === 'edit';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isDelete ? 'Удаление врача' : ($isEdit ? 'Редактирование врача' : 'Добавление врача') ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 650px;
            margin: 35px auto;
            padding: 0 20px;
            background: #f5f7fa;
            color: #263238;
        }
        h1 {
            color: #245b75;
        }
        form {
            background: white;
            padding: 22px;
            border-radius: 8px;
        }
        label {
            display: block;
            margin-top: 15px;
        }
        input, select {
            width: 100%;
            box-sizing: border-box;
            padding: 9px;
            margin-top: 6px;
        }
        button {
            margin-top: 20px;
            padding: 10px 18px;
            background: #287c68;
            color: white;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            color: #176b87;
        }
        .error {
            color: #a33;
        }
    </style>
</head>
<body>
    <h1>
        <?= $isDelete ? 'Удаление врача' : ($isEdit ? 'Редактирование врача' : 'Добавление врача') ?>
    </h1>

    <?php if ($error !== ''): ?>
        <p class="error"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if ($isDelete): ?>
        <form method="post">
            <p>Вы действительно хотите удалить врача?</p>
            <p><strong><?= h($doctor['full_name']) ?></strong></p>
            <button type="submit">Подтвердить удаление</button>
        </form>
    <?php else: ?>
        <form method="post">
            <label>
                ФИО:
                <input type="text" name="full_name" value="<?= h($doctor['full_name']) ?>" required>
            </label>

            <label>
                Специализация:
                <select name="specialization_id" required>
                    <option value="">Выберите специализацию</option>
                    <?php foreach ($specializations as $specialization): ?>
                        <option value="<?= (int) $specialization['id'] ?>"
                            <?= (int) $doctor['specialization_id'] === (int) $specialization['id'] ? 'selected' : '' ?>>
                            <?= h($specialization['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Телефон:
                <input type="tel" name="phone" value="<?= h($doctor['phone']) ?>" required>
            </label>

            <label>
                Процент зарплаты:
                <input type="number" name="salary_percent" min="0.01" max="100" step="0.01" value="<?= h($doctor['salary_percent']) ?>" required>
            </label>

            <label>
                Дата приёма на работу:
                <input type="date" name="hire_date" value="<?= h($doctor['hire_date']) ?>" required>
            </label>

            <label>
                Статус:
                <select name="status">
                    <option value="active" <?= $doctor['status'] === 'active' ? 'selected' : '' ?>>Работает</option>
                    <option value="dismissed" <?= $doctor['status'] === 'dismissed' ? 'selected' : '' ?>>Уволен</option>
                </select>
            </label>

            <label>
                Дата увольнения:
                <input type="date" name="dismissal_date" value="<?= h($doctor['dismissal_date'] ?? '') ?>">
            </label>

            <button type="submit">Сохранить</button>
        </form>
    <?php endif; ?>

    <a href="index.php">Вернуться к списку врачей</a>
</body>
</html>
