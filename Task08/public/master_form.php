<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/db.php';
require_once dirname(__DIR__) . '/app/helpers.php';

$masterId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$masterId = $masterId !== false && $masterId !== null && $masterId > 0 ? $masterId : null;
$isEditing = $masterId !== null;
$errors = [];

$master = [
    'surname' => '',
    'first_name' => '',
    'patronymic' => '',
    'phone' => '',
    'specialization_id' => '',
];

$stmtSpec = $pdo->prepare('SELECT id, name FROM specializations ORDER BY name');
$stmtSpec->execute();
$specializations = $stmtSpec->fetchAll();

if ($isEditing) {
    $stmt = $pdo->prepare('SELECT * FROM masters WHERE id = :id');
    $stmt->execute(['id' => $masterId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Мастер не найден.');
    }
    $master = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $master['surname'] = trim($_POST['surname'] ?? '');
    $master['first_name'] = trim($_POST['first_name'] ?? '');
    $master['patronymic'] = trim($_POST['patronymic'] ?? '');
    $master['phone'] = trim($_POST['phone'] ?? '');
    $master['specialization_id'] = trim($_POST['specialization_id'] ?? '');

    if ($master['surname'] === '') {
        $errors[] = 'Введите фамилию мастера.';
    }
    if ($master['first_name'] === '') {
        $errors[] = 'Введите имя мастера.';
    }
    if ($master['phone'] === '') {
        $errors[] = 'Введите телефон мастера.';
    }
    if (
        !ctype_digit((string) $master['specialization_id'])
        || (int) $master['specialization_id'] <= 0
    ) {
        $errors[] = 'Выберите специализацию.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM specializations WHERE id = :id');
        $stmt->execute(['id' => (int) $master['specialization_id']]);
        if ((int) $stmt->fetchColumn() === 0) {
            $errors[] = 'Указана недопустимая специализация.';
        }
    }

    if (!$errors) {
        try {
            $data = [
                'surname' => $master['surname'],
                'first_name' => $master['first_name'],
                'patronymic' => $master['patronymic'] !== '' ? $master['patronymic'] : null,
                'phone' => $master['phone'],
                'specialization_id' => (int) $master['specialization_id'],
            ];

            if ($isEditing) {
                $data['id'] = $masterId;
                $stmt = $pdo->prepare(
                    'UPDATE masters SET
                        surname = :surname,
                        first_name = :first_name,
                        patronymic = :patronymic,
                        phone = :phone,
                        specialization_id = :specialization_id
                     WHERE id = :id'
                );
                $stmt->execute($data);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO masters (surname, first_name, patronymic, phone, specialization_id)
                     VALUES (:surname, :first_name, :patronymic, :phone, :specialization_id)'
                );
                $stmt->execute($data);
            }

            set_flash('success', $isEditing ? 'Данные мастера обновлены.' : 'Мастер успешно добавлен.');
            redirect('index.php');
        } catch (PDOException $exception) {
            $errors[] = 'Не удалось сохранить мастера. Возможно, телефон уже используется.';
        }
    }
}

$pageTitle = $isEditing ? 'Редактирование мастера' : 'Добавление мастера';
$flash = get_flash();

require dirname(__DIR__) . '/app/views/header.php';
?>

<section class="page-heading">
    <div>
        <h1><?= $isEditing ? 'Редактирование мастера' : 'Добавление мастера' ?></h1>
        <p class="subtitle">Персональные данные и специализация мастера СТО.</p>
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

    <form method="post" action="master_form.php<?= $isEditing ? '?id=' . $masterId : '' ?>">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="surname">Фамилия *</label>
                <input type="text" id="surname" name="surname" required maxlength="100" value="<?= e($master['surname']) ?>">
            </div>
            <div class="form-group">
                <label for="first_name">Имя *</label>
                <input type="text" id="first_name" name="first_name" required maxlength="100" value="<?= e($master['first_name']) ?>">
            </div>
            <div class="form-group">
                <label for="patronymic">Отчество</label>
                <input type="text" id="patronymic" name="patronymic" maxlength="100" value="<?= e($master['patronymic'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="phone">Телефон *</label>
                <input type="tel" id="phone" name="phone" required maxlength="30" value="<?= e($master['phone']) ?>">
            </div>
            <div class="form-group">
                <label for="specialization_id">Специализация *</label>
                <select id="specialization_id" name="specialization_id" required>
                    <option value="">Выберите специализацию</option>
                    <?php foreach ($specializations as $spec): ?>
                        <option value="<?= (int) $spec['id'] ?>" <?= (int) $master['specialization_id'] === (int) $spec['id'] ? 'selected' : '' ?>>
                            <?= e($spec['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-success"><?= $isEditing ? 'Сохранить изменения' : 'Добавить мастера' ?></button>
            <a href="index.php" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/app/views/footer.php'; ?>
