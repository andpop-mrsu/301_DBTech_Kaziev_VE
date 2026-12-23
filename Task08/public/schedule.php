<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$masterId = filter_input(INPUT_GET, 'master_id', FILTER_VALIDATE_INT);
if ($masterId === false || $masterId === null || $masterId <= 0) {
    http_response_code(400);
    exit('Некорректный идентификатор мастера.');
}

$stmt = $pdo->prepare('SELECT id, surname, first_name, patronymic FROM masters WHERE id = :id');
$stmt->execute(['id' => $masterId]);
$master = $stmt->fetch();

if (!$master) {
    http_response_code(404);
    exit('Мастер не найден.');
}

$stmt = $pdo->prepare(
    'SELECT id, day_of_week, start_time, end_time
     FROM master_schedule
     WHERE master_id = :master_id
     ORDER BY day_of_week, start_time'
);
$stmt->execute(['master_id' => $masterId]);
$schedule = $stmt->fetchAll();

$weekdays = [
    1 => 'Понедельник',
    2 => 'Вторник',
    3 => 'Среда',
    4 => 'Четверг',
    5 => 'Пятница',
    6 => 'Суббота',
    7 => 'Воскресенье',
];

$pageTitle = 'График работы мастера';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1>График работы мастера</h1>
        <p class="subtitle">
            <?= e($master['surname']) ?> <?= e($master['first_name']) ?> <?= e($master['patronymic'] ?? '') ?>
        </p>
    </div>
</section>

<section class="card">
    <div class="page-heading">
        <div>
            <h2>Рабочее расписание</h2>
            <p class="subtitle">Время работы мастера по дням недели.</p>
        </div>
        <a href="schedule_form.php?master_id=<?= (int) $masterId ?>" class="btn btn-success">+ Добавить запись</a>
    </div>

    <?php if ($schedule): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>День недели</th>
                        <th>Начало работы</th>
                        <th>Окончание работы</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedule as $item): ?>
                        <tr>
                            <td><strong><?= e($weekdays[(int) $item['day_of_week']] ?? 'Неизвестный день') ?></strong></td>
                            <td><?= e(substr($item['start_time'], 0, 5)) ?></td>
                            <td><?= e(substr($item['end_time'], 0, 5)) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn" href="schedule_form.php?id=<?= (int) $item['id'] ?>">Редактировать</a>
                                    <a class="btn btn-danger" href="schedule_delete.php?id=<?= (int) $item['id'] ?>">Удалить</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h2>График пока не заполнен</h2>
            <p>Для этого мастера ещё не добавлены рабочие дни.</p>
        </div>
    <?php endif; ?>
</section>

<div class="form-actions">
    <a href="index.php" class="btn btn-secondary">Вернуться к списку мастеров</a>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
