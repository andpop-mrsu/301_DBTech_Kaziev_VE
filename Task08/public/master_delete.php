<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$masterId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $stmt = $pdo->prepare('DELETE FROM masters WHERE id = :id');
        $stmt->execute(['id' => $masterId]);
        set_flash('success', 'Мастер успешно удалён.');
        redirect('index.php');
    } catch (PDOException $exception) {
        $errors[] = 'Не удалось удалить мастера. Проверьте связанные записи.';
    }
}

$pageTitle = 'Удаление мастера';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1>Удаление мастера</h1>
        <p class="subtitle">Подтвердите удаление записи из базы данных.</p>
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
        <h2>Информация о мастере</h2>
        <div class="detail-item">
            <strong>ФИО:</strong>
            <?= e($master['surname']) ?> <?= e($master['first_name']) ?> <?= e($master['patronymic'] ?? '') ?>
        </div>
        <p class="info-text">
            После подтверждения мастер будет удалён. Связанные записи графика и выполненных работ также будут удалены.
        </p>
    </div>

    <form method="post" action="master_delete.php?id=<?= (int) $masterId ?>">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-actions">
            <button type="submit" class="btn btn-danger">Подтвердить удаление</button>
            <a href="index.php" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
