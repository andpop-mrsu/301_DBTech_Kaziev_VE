<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$workId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($workId === false || $workId === null || $workId <= 0) {
    http_response_code(400);
    exit('Некорректный идентификатор выполненной работы.');
}

$stmt = $pdo->prepare(
    'SELECT pw.id, pw.master_id, pw.work_name, pw.work_date, pw.cost,
            m.surname, m.first_name, m.patronymic
     FROM performed_works pw
     JOIN masters m ON m.id = pw.master_id
     WHERE pw.id = :id'
);
$stmt->execute(['id' => $workId]);
$work = $stmt->fetch();

if (!$work) {
    http_response_code(404);
    exit('Выполненная работа не найдена.');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $stmt = $pdo->prepare('DELETE FROM performed_works WHERE id = :id');
        $stmt->execute(['id' => $workId]);
        set_flash('success', 'Выполненная работа удалена.');
        redirect('works.php?master_id=' . (int) $work['master_id']);
    } catch (PDOException $exception) {
        $errors[] = 'Не удалось удалить работу.';
    }
}

$pageTitle = 'Удаление выполненной работы';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Удаление выполненной работы</h1>
        <p class="subtitle">Подтвердите удаление записи из истории работ.</p>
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
        <h2>Информация о работе</h2>
        <div class="detail-item">
            <strong>Мастер:</strong>
            <?= e($work['surname']) ?> <?= e($work['first_name']) ?> <?= e($work['patronymic'] ?? '') ?>
        </div>
        <div class="detail-item">
            <strong>Работа:</strong>
            <?= e($work['work_name']) ?>
        </div>
        <div class="detail-item">
            <strong>Дата:</strong>
            <?= e(date('d.m.Y', strtotime($work['work_date']))) ?>
        </div>
        <div class="detail-item">
            <strong>Стоимость:</strong>
            <?= number_format((float) $work['cost'], 2, ',', ' ') ?> ₽
        </div>
    </div>

    <p>Вы действительно хотите удалить эту запись?</p>

    <form method="post" action="work_delete.php?id=<?= (int) $workId ?>">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-actions">
            <button type="submit" class="btn btn-danger">Подтвердить удаление</button>
            <a href="works.php?master_id=<?= (int) $work['master_id'] ?>" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
