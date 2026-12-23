<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$workId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$workId = $workId !== false && $workId !== null && $workId > 0 ? $workId : null;
$masterId = filter_input(INPUT_GET, 'master_id', FILTER_VALIDATE_INT);
$masterId = $masterId !== false && $masterId !== null && $masterId > 0 ? $masterId : null;

$isEditing = $workId !== null;
$errors = [];

$work = [
    'work_name' => '',
    'work_date' => date('Y-m-d'),
    'cost' => '',
    'notes' => '',
];

if ($isEditing) {
    $stmt = $pdo->prepare('SELECT * FROM performed_works WHERE id = :id');
    $stmt->execute(['id' => $workId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Выполненная работа не найдена.');
    }
    $masterId = (int) $existing['master_id'];
    $work = $existing;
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $work['work_name'] = trim($_POST['work_name'] ?? '');
    $work['work_date'] = trim($_POST['work_date'] ?? '');
    $work['cost'] = trim($_POST['cost'] ?? '');
    $work['notes'] = trim($_POST['notes'] ?? '');

    if ($work['work_name'] === '') {
        $errors[] = 'Введите наименование работы/услуги.';
    }

    $dateObj = DateTime::createFromFormat('!Y-m-d', $work['work_date']);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $work['work_date']) {
        $errors[] = 'Укажите корректную дату выполнения работы.';
    }

    if (!is_numeric($work['cost']) || (float) $work['cost'] < 0) {
        $errors[] = 'Стоимость должна быть неотрицательным числом.';
    }

    if (!$errors) {
        try {
            $data = [
                'work_name' => $work['work_name'],
                'work_date' => $work['work_date'],
                'cost' => (float) $work['cost'],
                'notes' => $work['notes'] !== '' ? $work['notes'] : null,
            ];

            if ($isEditing) {
                $data['id'] = $workId;
                $data['master_id'] = $masterId;
                $stmt = $pdo->prepare(
                    'UPDATE performed_works SET
                        work_name = :work_name,
                        work_date = :work_date,
                        cost = :cost,
                        notes = :notes
                     WHERE id = :id AND master_id = :master_id'
                );
                $stmt->execute($data);
            } else {
                $data['master_id'] = $masterId;
                $stmt = $pdo->prepare(
                    'INSERT INTO performed_works (master_id, work_name, work_date, cost, notes)
                     VALUES (:master_id, :work_name, :work_date, :cost, :notes)'
                );
                $stmt->execute($data);
            }

            set_flash('success', $isEditing ? 'Данные работы обновлены.' : 'Выполненная работа добавлена.');
            redirect('works.php?master_id=' . $masterId);
        } catch (PDOException $exception) {
            $errors[] = 'Не удалось сохранить работу.';
        }
    }
}

$pageTitle = $isEditing ? 'Редактирование работы' : 'Добавление выполненной работы';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1><?= $isEditing ? 'Редактирование работы' : 'Добавление выполненной работы' ?></h1>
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

    <form method="post" action="work_form.php<?= $isEditing ? '?id=' . $workId : '?master_id=' . $masterId ?>">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-group">
            <label for="work_name">Работа / услуга *</label>
            <input type="text" id="work_name" name="work_name" required maxlength="255" value="<?= e($work['work_name']) ?>">
        </div>

        <div class="form-group">
            <label for="work_date">Дата выполнения *</label>
            <input type="date" id="work_date" name="work_date" required value="<?= e($work['work_date']) ?>">
        </div>

        <div class="form-group">
            <label for="cost">Стоимость (руб.) *</label>
            <input type="number" id="cost" name="cost" min="0" step="0.01" required value="<?= e((string) $work['cost']) ?>">
        </div>

        <div class="form-group">
            <label for="notes">Комментарий</label>
            <textarea id="notes" name="notes"><?= e($work['notes'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-success"><?= $isEditing ? 'Сохранить изменения' : 'Добавить работу' ?></button>
            <a href="works.php?master_id=<?= $masterId ?>" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
