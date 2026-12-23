<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$scheduleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$scheduleId = $scheduleId !== false && $scheduleId !== null && $scheduleId > 0 ? $scheduleId : null;
$masterId = filter_input(INPUT_GET, 'master_id', FILTER_VALIDATE_INT);
$masterId = $masterId !== false && $masterId !== null && $masterId > 0 ? $masterId : null;

$isEditing = $scheduleId !== null;
$errors = [];

$item = [
    'day_of_week' => '1',
    'start_time' => '09:00',
    'end_time' => '18:00',
];

if ($isEditing) {
    $stmt = $pdo->prepare('SELECT * FROM master_schedule WHERE id = :id');
    $stmt->execute(['id' => $scheduleId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Запись графика не найдена.');
    }
    $masterId = (int) $existing['master_id'];
    $item = $existing;
}

if ($masterId === null) {
    http_response_code(400);
    exit('Не указан мастер.');
}

$stmt = $pdo->prepare('SELECT id, surname, first_name, patronymic FROM masters WHERE id = :id');
$stmt->execute(['id' => $masterId]);
$master = $stmt->fetch();
if (!$master) {
    http_response_code(404);
    exit('Мастер не найден.');
}

$weekdays = [
    1 => 'Понедельник',
    2 => 'Вторник',
    3 => 'Среда',
    4 => 'Четверг',
    5 => 'Пятница',
    6 => 'Суббота',
    7 => 'Воскресенье',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $item['day_of_week'] = trim($_POST['day_of_week'] ?? '');
    $item['start_time'] = trim($_POST['start_time'] ?? '');
    $item['end_time'] = trim($_POST['end_time'] ?? '');

    if (
        !ctype_digit((string) $item['day_of_week'])
        || (int) $item['day_of_week'] < 1
        || (int) $item['day_of_week'] > 7
    ) {
        $errors[] = 'Выберите корректный день недели.';
    }

    $timePattern = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/';
    if (!preg_match($timePattern, $item['start_time'])) {
        $errors[] = 'Укажите корректное время начала работы.';
    }
    if (!preg_match($timePattern, $item['end_time'])) {
        $errors[] = 'Укажите корректное время окончания работы.';
    }
    if (
        preg_match($timePattern, $item['start_time'])
        && preg_match($timePattern, $item['end_time'])
        && $item['start_time'] >= $item['end_time']
    ) {
        $errors[] = 'Время окончания должно быть позже времени начала.';
    }

    if (!$errors) {
        try {
            if ($isEditing) {
                $stmt = $pdo->prepare(
                    'UPDATE master_schedule
                     SET day_of_week = :day_of_week,
                         start_time = :start_time,
                         end_time = :end_time
                     WHERE id = :id AND master_id = :master_id'
                );
                $stmt->execute([
                    'day_of_week' => (int) $item['day_of_week'],
                    'start_time' => $item['start_time'],
                    'end_time' => $item['end_time'],
                    'id' => $scheduleId,
                    'master_id' => $masterId,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO master_schedule (master_id, day_of_week, start_time, end_time)
                     VALUES (:master_id, :day_of_week, :start_time, :end_time)'
                );
                $stmt->execute([
                    'master_id' => $masterId,
                    'day_of_week' => (int) $item['day_of_week'],
                    'start_time' => $item['start_time'],
                    'end_time' => $item['end_time'],
                ]);
            }

            set_flash('success', $isEditing ? 'Запись графика обновлена.' : 'Рабочее время добавлено.');
            redirect('schedule.php?master_id=' . $masterId);
        } catch (PDOException $exception) {
            $errors[] = 'Не удалось сохранить запись графика.';
        }
    }
}

$pageTitle = $isEditing ? 'Редактирование графика' : 'Добавление рабочего времени';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1><?= $isEditing ? 'Редактирование графика' : 'Добавление рабочего времени' ?></h1>
        <p class="subtitle">
            Мастер: <?= e($master['surname']) ?> <?= e($master['first_name']) ?> <?= e($master['patronymic'] ?? '') ?>
        </p>
    </div>
</section>

<div class="form-card">
    <?php if ($errors): ?>
        <div class="alert error">
            <strong>Обнаружены ошибки:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="schedule_form.php<?= $isEditing ? '?id=' . $scheduleId : '?master_id=' . $masterId ?>">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-group">
            <label for="day_of_week">День недели *</label>
            <select id="day_of_week" name="day_of_week" required>
                <?php foreach ($weekdays as $number => $day): ?>
                    <option value="<?= $number ?>" <?= (int) $item['day_of_week'] === $number ? 'selected' : '' ?>>
                        <?= e($day) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="start_time">Начало работы *</label>
            <input type="time" id="start_time" name="start_time" required value="<?= e(substr($item['start_time'], 0, 5)) ?>">
        </div>

        <div class="form-group">
            <label for="end_time">Окончание работы *</label>
            <input type="time" id="end_time" name="end_time" required value="<?= e(substr($item['end_time'], 0, 5)) ?>">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-success"><?= $isEditing ? 'Сохранить изменения' : 'Добавить рабочее время' ?></button>
            <a href="schedule.php?master_id=<?= $masterId ?>" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
