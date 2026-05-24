<?php

date_default_timezone_set('Europe/Warsaw');

$file = 'tasks.json';
$uploadDir = 'uploads/';

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

$tasks = json_decode(file_get_contents($file), true);
if (!is_array($tasks)) {
    $tasks = [];
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$errors = [];
$form = [
    'title' => '',
    'description' => '',
    'category' => '',
    'priority' => '',
    'status' => 'Nowe',
    'due_date' => ''
];

$categories = ['Domowe', 'Praca', 'Nauka', 'Hobby', 'Inne'];
$priorities = ['Wysoki', 'Średni', 'Niski'];
$statuses = ['Nowe', 'W toku', 'Zakończone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];

        if (isset($tasks[$id])) {
            if (!empty($tasks[$id]['attachment']) && file_exists($uploadDir . $tasks[$id]['attachment'])) {
                unlink($uploadDir . $tasks[$id]['attachment']);
            }

            array_splice($tasks, $id, 1);
            file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        header('Location: index.php');
        exit;
    }

    if (isset($_POST['clear_all'])) {
        foreach ($tasks as $task) {
            if (!empty($task['attachment']) && file_exists($uploadDir . $task['attachment'])) {
                unlink($uploadDir . $task['attachment']);
            }
        }

        $tasks = [];
        file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

        header('Location: index.php');
        exit;
    }

    $form['title'] = trim($_POST['title'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['category'] = trim($_POST['category'] ?? '');
    $form['priority'] = trim($_POST['priority'] ?? '');
    $form['status'] = trim($_POST['status'] ?? 'Nowe');
    $form['due_date'] = trim($_POST['due_date'] ?? '');

    if ($form['title'] === '') {
        $errors[] = 'Tytuł jest wymagany.';
    }

    if (!in_array($form['category'], $categories)) {
        $errors[] = 'Nieprawidłowa kategoria.';
    }

    if (!in_array($form['priority'], $priorities)) {
        $errors[] = 'Nieprawidłowy priorytet.';
    }

    if (!in_array($form['status'], $statuses)) {
        $errors[] = 'Nieprawidłowy status.';
    }

    if ($form['due_date'] === '') {
        $errors[] = 'Data wykonania jest wymagana.';
    }

    $attachment = '';

    if (empty($errors)) {
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $originalName = basename($_FILES['attachment']['name']);
            $tmp = $_FILES['attachment']['tmp_name'];

            $uniqueName = time() . '_' . uniqid() . '_' . $originalName;

            if (move_uploaded_file($tmp, $uploadDir . $uniqueName)) {
                $attachment = $uniqueName;
            }
        }

        $tasks[] = [
            'title' => $form['title'],
            'description' => $form['description'],
            'category' => $form['category'],
            'priority' => $form['priority'],
            'status' => $form['status'],
            'due_date' => $form['due_date'],
            'created_at' => time(),
            'attachment' => $attachment
        ];

        file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

        header('Location: index.php');
        exit;
    }
}

$totalTasks = count($tasks);
$overdueTasks = 0;

$priorityStats = [
    'Wysoki' => 0,
    'Średni' => 0,
    'Niski' => 0
];

$statusStats = [
    'Nowe' => 0,
    'W toku' => 0,
    'Zakończone' => 0
];

foreach ($tasks as $task) {
    $isOverdue = strtotime($task['due_date']) < strtotime('today') && $task['status'] !== 'Zakończone';

    if ($isOverdue) {
        $overdueTasks++;
    }

    if (isset($priorityStats[$task['priority']])) {
        $priorityStats[$task['priority']]++;
    }

    if (isset($statusStats[$task['status']])) {
        $statusStats[$task['status']]++;
    }
}

?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Menedżer Zadań</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            margin: 20px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
        }

        h1, h2 {
            margin-top: 0;
        }

        form {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
        }

        input, textarea, select {
            width: 100%;
            padding: 8px;
            margin-top: 4px;
            box-sizing: border-box;
        }

        button {
            margin-top: 12px;
            padding: 8px 14px;
            cursor: pointer;
        }

        .errors {
            background: #ffd6d6;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #cc0000;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 25px;
        }

        .card {
            background: #eeeeee;
            padding: 15px;
            border-radius: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            border: 1px solid #cccccc;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #dddddd;
        }

        .overdue {
            color: red;
            font-weight: bold;
        }

        .delete-btn {
            background: #c0392b;
            color: white;
            border: none;
        }

        .clear-btn {
            background: #8e0000;
            color: white;
            border: none;
        }
    </style>
</head>
<body>

<div class="container">

    <h1>Menedżer Zadań</h1>

    <div class="stats">
        <div class="card">
            <strong>Łączna liczba zadań</strong><br>
            <?= e($totalTasks) ?>
        </div>

        <div class="card">
            <strong>Zadania po terminie</strong><br>
            <?= e($overdueTasks) ?>
        </div>

        <div class="card">
            <strong>Priorytety</strong><br>
            Wysoki: <?= e($priorityStats['Wysoki']) ?><br>
            Średni: <?= e($priorityStats['Średni']) ?><br>
            Niski: <?= e($priorityStats['Niski']) ?>
        </div>

        <div class="card">
            <strong>Statusy</strong><br>
            Nowe: <?= e($statusStats['Nowe']) ?><br>
            W toku: <?= e($statusStats['W toku']) ?><br>
            Zakończone: <?= e($statusStats['Zakończone']) ?>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <div><?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2>Dodaj zadanie</h2>

    <form method="post" enctype="multipart/form-data">
        <label>Tytuł</label>
        <input type="text" name="title" value="<?= e($form['title']) ?>">

        <label>Opis</label>
        <textarea name="description"><?= e($form['description']) ?></textarea>

        <label>Kategoria</label>
        <select name="category">
            <option value="">-- wybierz --</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= e($category) ?>" <?= $form['category'] === $category ? 'selected' : '' ?>>
                    <?= e($category) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Priorytet</label>
        <select name="priority">
            <option value="">-- wybierz --</option>
            <?php foreach ($priorities as $priority): ?>
                <option value="<?= e($priority) ?>" <?= $form['priority'] === $priority ? 'selected' : '' ?>>
                    <?= e($priority) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Status</label>
        <select name="status">
            <?php foreach ($statuses as $status): ?>
                <option value="<?= e($status) ?>" <?= $form['status'] === $status ? 'selected' : '' ?>>
                    <?= e($status) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Data wykonania</label>
        <input type="date" name="due_date" value="<?= e($form['due_date']) ?>">

        <label>Załącznik</label>
        <input type="file" name="attachment">

        <button type="submit">Dodaj zadanie</button>
    </form>

    <form method="post" onsubmit="return confirm('Czy na pewno usunąć wszystkie zadania?');">
        <button type="submit" name="clear_all" value="1" class="clear-btn">Wyczyść wszystkie</button>
    </form>

    <h2>Lista zadań</h2>

    <table>
        <tr>
            <th>Tytuł</th>
            <th>Opis</th>
            <th>Kategoria</th>
            <th>Priorytet</th>
            <th>Status</th>
            <th>Data wykonania</th>
            <th>Utworzono</th>
            <th>Załącznik</th>
            <th>Akcja</th>
        </tr>

        <?php foreach ($tasks as $index => $task): ?>
            <?php
                $isOverdue = strtotime($task['due_date']) < strtotime('today') && $task['status'] !== 'Zakończone';
            ?>
            <tr>
                <td><?= e($task['title']) ?></td>
                <td><?= e($task['description']) ?></td>
                <td><?= e($task['category']) ?></td>
                <td><?= e($task['priority']) ?></td>
                <td><?= e($task['status']) ?></td>
                <td class="<?= $isOverdue ? 'overdue' : '' ?>">
                    <?= e($task['due_date']) ?>
                    <?php if ($isOverdue): ?>
                        <br>Po terminie!
                    <?php endif; ?>
                </td>
                <td><?= e(date('d.m.Y H:i', $task['created_at'])) ?></td>
                <td>
                    <?php if (!empty($task['attachment'])): ?>
                        <a href="uploads/<?= e($task['attachment']) ?>" download>Pobierz</a>
                    <?php else: ?>
                        brak
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" onsubmit="return confirm('Usunąć to zadanie?');">
                        <button type="submit" name="delete" value="<?= e($index) ?>" class="delete-btn">Usuń</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

    </table>

</div>

</body>
</html>