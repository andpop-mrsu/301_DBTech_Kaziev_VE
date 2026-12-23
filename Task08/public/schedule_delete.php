<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$scheduleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($scheduleId === false || $scheduleId === null || $scheduleId <= 0) {
    http_response_code(400);
    exit('Некорректный идентификатор записи графика.');
}

$stmt = $pdo->prepare(
    'SELECT ms.id, ms.master_id, ms.day_of_week, ms.start_time, ms.end_time,
            m.surname, m.first_name, m.patronymic
     FROM master_schedule ms
     JOIN masters m ON m.id = ms.master_id
     WHERE ms.id = :id'
);
$stmt->execute(['id' => $scheduleId]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    exit('Запись графика не найдена.');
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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $stmt = $pdo->prepare('DELETE FROM master_schedule WHERE id = :id');
        $stmt->execute(['id' => $scheduleId]);
        set_flash('success', 'Запись графика удалена.');
        redirect('schedule.php?master_id=' . (int) $item['master_id']);
    } catch (PDOException $exception) {
        $errors[] = 'Не удалось удалить запись графика.';
    }
}

$pageTitle = 'Удаление записи графика';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Удаление записи графика</h1>
        <p class="subtitle">Подтвердите удаление рабочего времени.</p>
    </div>
</section>

<div class="form-card">
    <?php if ($errors): ?>
        <div class="alert error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>Информация о записи</h2>
        <div class="detail-item">
            <strong>Мастер:</strong>
            <?= e($item['surname']) ?> <?= e($item['first_name']) ?> <?= e($item['patronymic'] ?? '') ?>
        </div>
        <div class="detail-item">
            <strong>День недели:</strong>
            <?= e($weekdays[(int) $item['day_of_week']] ?? 'Неизвестный день') ?>
        </div>
        <div class="detail-item">
            <strong>Время работы:</strong>
            <?= e(substr($item['start_time'], 0, 5)) ?> – <?= e(substr($item['end_time'], 0, 5)) ?>
        </div>
    </div>

    <p>Вы действительно хотите удалить эту запись из графика?</p>

    <form method="post" action="schedule_delete.php?id=<?= (int) $scheduleId ?>">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-actions">
            <button type="submit" class="btn btn-danger">Подтвердить удаление</button>
            <a href="schedule.php?master_id=<?= (int) $item['master_id'] ?>" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
