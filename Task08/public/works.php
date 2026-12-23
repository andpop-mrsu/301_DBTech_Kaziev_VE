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
    'SELECT id, work_name, work_date, cost, notes
     FROM performed_works
     WHERE master_id = :master_id
     ORDER BY work_date DESC, id DESC'
);
$stmt->execute(['master_id' => $masterId]);
$works = $stmt->fetchAll();

$totalCost = 0.0;
foreach ($works as $work) {
    $totalCost += (float) $work['cost'];
}

$pageTitle = 'Выполненные работы';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Выполненные работы</h1>
        <p class="subtitle">
            Мастер: <?= e($master['surname']) ?> <?= e($master['first_name']) ?> <?= e($master['patronymic'] ?? '') ?>
        </p>
    </div>
</section>

<section class="card">
    <div class="page-heading">
        <div>
            <h2>Список выполненных работ</h2>
            <p class="subtitle">Услуги, оказанные мастером, с указанием даты и стоимости.</p>
        </div>
        <a href="work_form.php?master_id=<?= (int) $masterId ?>" class="btn btn-success">+ Добавить работу</a>
    </div>

    <?php if ($works): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Работа / услуга</th>
                        <th>Стоимость</th>
                        <th>Комментарий</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($works as $work): ?>
                        <tr>
                            <td><?= e(date('d.m.Y', strtotime($work['work_date']))) ?></td>
                            <td><strong><?= e($work['work_name']) ?></strong></td>
                            <td><strong><?= number_format((float) $work['cost'], 2, ',', ' ') ?> ₽</strong></td>
                            <td><?= e($work['notes'] ?? '') !== '' ? e($work['notes']) : '—' ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn" href="work_form.php?id=<?= (int) $work['id'] ?>">Редактировать</a>
                                    <a class="btn btn-danger" href="work_delete.php?id=<?= (int) $work['id'] ?>">Удалить</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="form-actions">
            <span class="badge">Всего работ: <?= count($works) ?></span>
            <span class="badge badge-success">Общая стоимость: <?= number_format($totalCost, 2, ',', ' ') ?> ₽</span>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h2>Выполненных работ пока нет</h2>
            <p>Для этого мастера ещё не добавлены выполненные работы.</p>
        </div>
    <?php endif; ?>
</section>

<div class="form-actions">
    <a href="index.php" class="btn btn-secondary">Вернуться к списку мастеров</a>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
