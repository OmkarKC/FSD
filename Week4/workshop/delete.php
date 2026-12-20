<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT CourseID, Title, CourseImage FROM Course WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Course WHERE CourseID = :id');
        $del->execute(['id' => $id]);
        if (!empty($record['CourseImage'])) {
        $path = __DIR__ . '/uploads/' . basename($record['CourseImage']);
        if (is_file($path)) {
            unlink($path);
        }
        }
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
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

<p>Are you sure you want to delete
   <strong><?= htmlspecialchars($record['Title']) ?></strong>?</p>
<p>This will also delete all community posts for this course.</p>


<form method="post">
    <button type="submit">Yes, delete</button>
    <a href="index.php">Cancel</a>
</form>