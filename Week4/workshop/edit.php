<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, Title, Description, Link, DurationWeeks, LevelID
     FROM Course WHERE CourseID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$levels = $pdo->query('SELECT LevelID, LevelName FROM Level ORDER BY LevelID')->fetchAll();
$validLevelIds = array_column($levels, 'LevelID');

$errors      = [];
$title       = $record['Title'];
$description = $record['Description'] ?? '';
$link        = $record['Link'];
$weeks       = $record['DurationWeeks'];
$levelId     = $record['LevelID'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $link        = trim($_POST['link'] ?? '');
    $weeks       = trim($_POST['weeks'] ?? '');
    $levelId     = trim($_POST['level_id'] ?? '');

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required and must be 100 characters or fewer.';
    }
    if (mb_strlen($link) > 255) {
        $errors[] = 'Link must be 255 characters or fewer.';
    }
    if ($link === '') {
        $link = '#';
    }
    $weeksInt = filter_var($weeks, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 255]]);
    if ($weeksInt === false) {
        $errors[] = 'Duration must be a whole number from 1 to 255.';
    }
    $levelInt = filter_var($levelId, FILTER_VALIDATE_INT);
    if ($levelInt === false || !in_array($levelInt, $validLevelIds, true)) {
        $errors[] = 'Please choose a valid level.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE Course
             SET Title = :title, Description = :description, Link = :link,
                 DurationWeeks = :weeks, LevelID = :level
             WHERE CourseID = :id'
        );
        $stmt->execute([
            'title'       => $title,
            'description' => $description === '' ? null : $description,
            'link'        => $link,
            'weeks'       => $weeksInt,
            'level'       => $levelInt,
            'id'          => $id,
        ]);
        header('Location: index.php');
        exit;
    }
}
?>
<?php if ($errors): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>">

    <label for="description">Description</label>
    <textarea id="description" name="description"><?= htmlspecialchars($description) ?></textarea>

    <label for="link">Link</label>
    <input type="text" id="link" name="link" value="<?= htmlspecialchars($link) ?>">

    <label for="weeks">Duration (weeks)</label>
    <input type="number" id="weeks" name="weeks" min="1" max="255" value="<?= htmlspecialchars((string) $weeks) ?>">

    <label for="level_id">Level</label>
    <select id="level_id" name="level_id">
        <option value="">Choose a level</option>
        <?php foreach ($levels as $lvl): ?>
            <option value="<?= (int) $lvl['LevelID'] ?>"
                <?= (string) $lvl['LevelID'] === (string) $levelId ? 'selected' : '' ?>>
                <?= htmlspecialchars($lvl['LevelName']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Edit</button>
</form>