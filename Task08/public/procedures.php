<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$doctorId = (int) ($_GET['doctor_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id, full_name FROM doctors WHERE id = ?");
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();

if (!$doctor) {
    exit('Врач не найден.');
}

$stmt = $pdo->prepare("
    SELECT
        completed_procedures.performed_at,
        completed_procedures.actual_price,
        patients.full_name AS patient_name,
        services.title AS service_title
    FROM completed_procedures
    JOIN patients
        ON patients.id = completed_procedures.patient_id
    JOIN services
        ON services.id = completed_procedures.service_id
    WHERE completed_procedures.doctor_id = ?
    ORDER BY completed_procedures.performed_at DESC
");

$stmt->execute([$doctorId]);
$procedures = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оказанные услуги врача</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1000px;
            margin: 35px auto;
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
            display: inline-block;
            margin-top: 20px;
            color: #176b87;
        }
    </style>
</head>
<body>
    <h1>Оказанные услуги</h1>
    <h2>Врач: <?= h($doctor['full_name']) ?></h2>

    <?php if (count($procedures) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Дата и время</th>
                    <th>Пациент</th>
                    <th>Услуга</th>
                    <th>Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($procedures as $procedure): ?>
                    <tr>
                        <td><?= h($procedure['performed_at']) ?></td>
                        <td><?= h($procedure['patient_name']) ?></td>
                        <td><?= h($procedure['service_title']) ?></td>
                        <td><?= number_format((float) $procedure['actual_price'], 2, ',', ' ') ?> руб.</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>У этого врача пока нет оказанных услуг.</p>
    <?php endif; ?>

    <a href="index.php">Вернуться к списку врачей</a>
</body>
</html>
