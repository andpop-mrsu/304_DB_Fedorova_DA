<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();

function generateAvailableSlots(PDO $pdo, int $doctorId, int $duration, string $date): array
{
    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
        return [];
    }

    $weekday = (int) $dateObject->format('N');

    $stmt = $pdo->prepare("
        SELECT start_time, end_time
        FROM doctor_schedules
        WHERE doctor_id = ? AND weekday = ?
        ORDER BY start_time
    ");
    $stmt->execute([$doctorId, $weekday]);
    $schedules = $stmt->fetchAll();

    $slots = [];

    foreach ($schedules as $schedule) {
        $shiftStart = new DateTimeImmutable($date . ' ' . $schedule['start_time']);
        $shiftEnd = new DateTimeImmutable($date . ' ' . $schedule['end_time']);

        $slot = $shiftStart;

        while (true) {
            $slotEnd = $slot->modify('+' . $duration . ' minutes');

            if ($slotEnd > $shiftEnd) {
                break;
            }

            if ($slot > new DateTimeImmutable()) {
                $start = $slot->format('Y-m-d H:i');
                $end = $slotEnd->format('Y-m-d H:i');

                $check = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM appointments
                    WHERE doctor_id = ?
                      AND start_time < ?
                      AND end_time > ?
                      AND status NOT IN ('cancelled', 'no_show')
                ");
                $check->execute([$doctorId, $end, $start]);

                if ((int) $check->fetchColumn() === 0) {
                    $slots[] = $start;
                }
            }

            $slot = $slot->modify('+30 minutes');
        }
    }

    return $slots;
}

$services = $pdo->query("
    SELECT services.id, services.title, services.duration_minutes, services.price,
           service_categories.name AS category
    FROM services
    JOIN service_categories ON service_categories.id = services.category_id
    ORDER BY services.title
")->fetchAll();

$patients = $pdo->query("
    SELECT id, full_name, phone
    FROM patients
    ORDER BY full_name
")->fetchAll();

$selectedServiceId = (int) ($_GET['service_id'] ?? $_POST['service_id'] ?? 0);
$selectedDoctorId = (int) ($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$appointmentDate = $_GET['appointment_date'] ?? $_POST['appointment_date'] ?? '';
$error = '';
$success = '';

$selectedService = null;

foreach ($services as $service) {
    if ((int) $service['id'] === $selectedServiceId) {
        $selectedService = $service;
        break;
    }
}

$doctors = [];

if ($selectedService) {
    $stmt = $pdo->prepare("
        SELECT doctors.id, doctors.full_name, specializations.name AS specialization
        FROM doctors
        JOIN specializations ON specializations.id = doctors.specialization_id
        JOIN specialization_services
            ON specialization_services.specialization_id = doctors.specialization_id
        WHERE specialization_services.service_id = ?
          AND doctors.status = 'active'
        ORDER BY doctors.full_name
    ");
    $stmt->execute([$selectedServiceId]);
    $doctors = $stmt->fetchAll();
}

$selectedDoctor = null;

foreach ($doctors as $doctor) {
    if ((int) $doctor['id'] === $selectedDoctorId) {
        $selectedDoctor = $doctor;
        break;
    }
}

$availableSlots = [];

if (
    $selectedService &&
    $selectedDoctor &&
    $appointmentDate !== ''
) {
    $availableSlots = generateAvailableSlots(
        $pdo,
        $selectedDoctorId,
        (int) $selectedService['duration_minutes'],
        $appointmentDate
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $selectedSlot = $_POST['slot'] ?? '';

    $validPatient = false;

    foreach ($patients as $patient) {
        if ((int) $patient['id'] === $patientId) {
            $validPatient = true;
            break;
        }
    }

    if (!$selectedService || !$selectedDoctor || !$validPatient) {
        $error = 'Проверьте выбранную услугу, врача и пациента.';
    } elseif (!in_array($selectedSlot, $availableSlots, true)) {
        $error = 'Выбранное время уже недоступно. Обновите список свободного времени.';
    } else {
        $start = new DateTimeImmutable($selectedSlot);
        $end = $start->modify('+' . (int) $selectedService['duration_minutes'] . ' minutes');

        try {
            $stmt = $pdo->prepare("
                INSERT INTO appointments (
                    doctor_id,
                    patient_id,
                    service_id,
                    start_time,
                    end_time,
                    status
                )
                VALUES (?, ?, ?, ?, ?, 'scheduled')
            ");

            $stmt->execute([
                $selectedDoctorId,
                $patientId,
                $selectedServiceId,
                $start->format('Y-m-d H:i'),
                $end->format('Y-m-d H:i')
            ]);

            $success = 'Предварительная запись успешно создана.';
            $availableSlots = [];
        } catch (PDOException $e) {
            $error = 'Не удалось создать запись. Попробуйте выбрать другое время.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Предварительная запись</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 750px;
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
            margin-top: 20px;
        }
        label {
            display: block;
            margin: 15px 0;
        }
        select, input {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            margin-top: 6px;
        }
        button {
            margin-top: 15px;
            padding: 11px 20px;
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
        .success {
            color: #287c68;
        }
    </style>
</head>
<body>
    <h1>Предварительная запись к врачу</h1>

    <?php if ($error !== ''): ?>
        <p class="error"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p class="success"><?= h($success) ?></p>
    <?php endif; ?>

    <form method="get">
        <label>
            1. Выберите услугу:
            <select name="service_id" required>
                <option value="">Выберите услугу</option>
                <?php foreach ($services as $service): ?>
                    <option value="<?= (int) $service['id'] ?>"
                        <?= $selectedServiceId === (int) $service['id'] ? 'selected' : '' ?>>
                        <?= h($service['title']) ?> — <?= h($service['category']) ?>
                        (<?= (int) $service['duration_minutes'] ?> мин.)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            2. Выберите дату:
            <input type="date" name="appointment_date"
                   min="<?= date('Y-m-d') ?>"
                   value="<?= h($appointmentDate) ?>" required>
        </label>

        <?php if ($selectedService): ?>
            <label>
                3. Выберите врача:
                <select name="doctor_id" required>
                    <option value="">Выберите врача</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?= (int) $doctor['id'] ?>"
                            <?= $selectedDoctorId === (int) $doctor['id'] ? 'selected' : '' ?>>
                            <?= h($doctor['full_name']) ?> — <?= h($doctor['specialization']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>

        <button type="submit">Показать доступное время</button>
    </form>

    <?php if ($selectedService && $selectedDoctor && $appointmentDate !== '' && $success === ''): ?>
        <?php if (count($availableSlots) > 0): ?>
            <form method="post">
                <input type="hidden" name="service_id" value="<?= $selectedServiceId ?>">
                <input type="hidden" name="doctor_id" value="<?= $selectedDoctorId ?>">
                <input type="hidden" name="appointment_date" value="<?= h($appointmentDate) ?>">

                <h2>4. Выберите время</h2>

                <label>
                    Доступное время:
                    <select name="slot" required>
                        <option value="">Выберите время</option>
                        <?php foreach ($availableSlots as $slot): ?>
                            <option value="<?= h($slot) ?>">
                                <?= h((new DateTimeImmutable($slot))->format('H:i')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    5. Выберите пациента:
                    <select name="patient_id" required>
                        <option value="">Выберите пациента</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?= (int) $patient['id'] ?>">
                                <?= h($patient['full_name']) ?> — <?= h($patient['phone']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <button type="submit">Записать пациента</button>
            </form>
        <?php else: ?>
            <p>На выбранную дату свободного времени нет.</p>
        <?php endif; ?>
    <?php elseif ($selectedService && count($doctors) === 0): ?>
        <p>Для этой услуги пока нет доступных врачей.</p>
    <?php endif; ?>

    <a href="index.php">Вернуться к списку врачей</a>
</body>
</html>
