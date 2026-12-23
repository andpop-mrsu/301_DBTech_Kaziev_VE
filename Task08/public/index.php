<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$pageTitle = 'Мастера СТО';
$flash = get_flash();

$stmt = $pdo->prepare(
    "SELECT
        m.id,
        m.surname,
        m.first_name,
        m.patronymic,
        m.phone,
        s.name AS specialization
     FROM masters m
     JOIN specializations s ON s.id = m.specialization_id
     ORDER BY m.surname COLLATE NOCASE, m.first_name COLLATE NOCASE"
);

$stmt->execute();
$masters = $stmt->fetchAll();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Мастера СТО</h1>
        <p class="subtitle">Управление мастерами, графиком работы и выполненными работами</p>
    </div>
    <span class="badge">Всего мастеров: <?= count($masters) ?></span>
</section>

<section class="card">
    <?php if (count($masters) > 0): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>№</th>
                        <th>ФИО мастера</th>
                        <th>Специализация</th>
                        <th>Телефон</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($masters as $index => $master): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <strong>
                                    <?= e($master['surname']) ?>
                                    <?= e($master['first_name']) ?>
                                    <?= e($master['patronymic'] ?? '') ?>
                                </strong>
                            </td>
                            <td><?= e($master['specialization']) ?></td>
                            <td><?= e($master['phone']) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn" href="master_form.php?id=<?= (int) $master['id'] ?>">Редактировать</a>
                                    <a class="btn btn-danger" href="master_delete.php?id=<?= (int) $master['id'] ?>">Удалить</a>
                                    <a class="btn btn-secondary" href="schedule.php?master_id=<?= (int) $master['id'] ?>">График</a>
                                    <a class="btn btn-success" href="works.php?master_id=<?= (int) $master['id'] ?>">Выполненные работы</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h2>Мастеров пока нет</h2>
            <p>Добавьте первого мастера СТО.</p>
        </div>
    <?php endif; ?>
</section>

<div class="form-actions">
    <a href="master_form.php" class="btn btn-success">+ Добавить мастера</a>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
