<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
     'SELECT CourseID, Title, Description, Link, DurationWeeks, LevelID, CourseImage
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

        $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
            'UPDATE Course
             SET Title = :title, Description = :description, Link = :link,
                 DurationWeeks = :weeks, LevelID = :level,
                 CourseImage = COALESCE(:image, CourseImage)
             WHERE CourseID = :id'
        );
        $stmt->execute([
            'title'       => $title,
            'description' => $description === '' ? null : $description,
            'link'        => $link,
            'weeks'       => $weeksInt,
            'level'       => $levelInt,
            'image'       => $imageFile, // NULL keeps the current image
            'id'          => $id,
        ]);

if ($imageFile !== null && !empty($record['CourseImage'])) {
    $oldPath = __DIR__ . '/uploads/' . basename($record['CourseImage']);
    if (is_file($oldPath)) {
        unlink($oldPath);
    }
}

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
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


<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Socrates hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <nav>
            <a href="#" class="logo">Socrates<span> Hub</span></a>
            <ul class="nav-links">
                        <li><a href="add.php">Add Course</a></li>
                <li><a href="index.php#about">About Us</a></li>
                <li><a href="index.php#courses">Courses</a></li>
                <li><a href="index.php#community">Community</a></li>
            </ul>
        </nav>
      </header>
      <br>
<form method="post" enctype="multipart/form-data">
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
     <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
    <input type="file" id="file" name="file"
           accept="image/jpeg,image/png,image/webp">

    <button type="submit">Save changes</button>

    <button type="submit">Edit</button>
</form>