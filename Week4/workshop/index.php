<?php
  require_once 'functions.php';
  require __DIR__ . '/connect.php';

  $levels = $pdo->query('SELECT LevelID, LevelName FROM Level ORDER BY LevelID')->fetchAll();

  $search  = trim($_GET['q'] ?? '');
  $filter  = trim($_GET['filter'] ?? '');
  $page    = max(1, (int) ($_GET['page'] ?? 1));
  $perPage = 4;

  $where  = [];
  $params = [];

  if ($search !== '') {
    $where[] = 'c.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
  }
  if ($filter !== '') {
    $where[] = 'c.LevelID = :filter';
    $params['filter'] = $filter;
  }

  $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
  $fromSql  = ' FROM Course c INNER JOIN Level l ON c.LevelID = l.LevelID';

  $count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
  $count->execute($params);
  $totalRecords = (int) $count->fetchColumn();
  $totalPages   = max(1, (int) ceil($totalRecords / $perPage));
  $page         = min($page, $totalPages);
  $offset       = ($page - 1) * $perPage;

  $sql = 'SELECT c.CourseID, c.Title, c.Description, c.Link, c.DurationWeeks, c.CourseImage, l.LevelName'
       . $fromSql . $whereSql
       . ' ORDER BY c.CourseID DESC LIMIT :limit OFFSET :offset';
  $stmt = $pdo->prepare($sql);
  foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
  }
  $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
  $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
  $stmt->execute();
  $rows = $stmt->fetchAll();

  $featuredCourses = array_map(fn($r) => [
    "title"       => $r["Title"],
    "description" => $r["Description"] ?? "",
    "link"        => $r["Link"],
    "category"    => ["Level" => $r["LevelName"], "Length" => $r["DurationWeeks"]]
  ], $rows);

  $beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
  $courseSummaries = getCourseSummaries($featuredCourses);
  $totalWeeks = getTotalWeeks($featuredCourses);
?>

<!DOCTYPE html>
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
		        <li><a href="#about">About Us</a></li>
		        <li><a href="#courses">Courses</a></li>
		        <li><a href="#community">Community</a></li>
      		</ul>
      	</nav>
      </header>
      	<section class="hero">
			<div class="hero-text">
				<blockquote class="quote">
					"The only true wisdom is in knowing you know nothing."
					<cite>— Socrates</cite>
				</blockquote>
				<audio controls>
					<source src="randomAudio.mp3" type="audio/mpeg">
					Your browser does not support the audio element.
				</audio>
			</div>

			<aside class="notifications">
				<h2>Notifications</h2>
				<ul>
					<li>New Python course starts Monday</li>
					<li>Java quiz results are now out</li>
					<li>Community Q&amp;A session this Friday</li>
					<li>Website maintenance on Sunday night</li>
				</ul>
			</aside>

			<img src="images/FSDimage1.jpeg" alt="Statue of Socrates." class="hero-image">
</section>
	<main>
		<section class = "about" id="about">
			<h2>About us</h2>
			<p>Socrates Hub is a learning platform built for students to learn a wide variety of information with the help of the multitude courses provided, as well as engaging in helpful discussions or observing such discussions through the community. It is one of the most helpful resources available in the web for your learning journey to move towards the right direction.</p>
			<video controls>
				<source src="sample_Video.mp4" type="video/mp4">
				Your browser does not support the video element.
			</video>
		</section>
		<section class = "search-bar">
					<form method="get" action="index.php">
			  		<input type="search" name="q" placeholder="Search courses"
			         value="<?= htmlspecialchars($search) ?>">

					  <select name="filter">
					    <option value="">All levels</option>
					    <?php foreach ($levels as $lvl): ?>
					      <option value="<?= (int) $lvl['LevelID'] ?>"
					        <?= (string) $lvl['LevelID'] === $filter ? 'selected' : '' ?>>
					        <?= htmlspecialchars($lvl['LevelName']) ?>
					      </option>
					    <?php endforeach; ?>
					  </select>

					  <button type="submit">Search</button>
					  <a href="index.php">Reset</a>
					</form>
				</section>

			<section class="courses" id="courses">
			  <h2>Our available Courses</h2>
			  <div class="course-list">
			    <?php foreach ($rows as $row): ?>
				    <article class="course-card">
				    	<?php if (!empty($row["CourseImage"])): ?>
						  <img src="uploads/<?= htmlspecialchars(basename($row["CourseImage"])) ?>"
						       alt="<?= htmlspecialchars($row["Title"]) ?>">
							<?php endif; ?>
				      <h3><?= htmlspecialchars($row["Title"]) ?></h3>
				      <p><?= htmlspecialchars($row["Description"] ?? "") ?></p>
				      <a href="<?= htmlspecialchars($row["Link"]) ?>">View course</a>
				      <a href="edit.php?id=<?= (int) $row["CourseID"] ?>">Edit</a>
				      <a href="delete.php?id=<?= (int) $row["CourseID"] ?>">Delete</a>
				    </article>
  				<?php endforeach; ?>
  				</div>
			   <div class="pagination">
			    <?php
			    for ($i = 1; $i <= $totalPages; $i++) {
			        $linkParams = ['page' => $i];
			        if ($search !== '') {
			            $linkParams['q'] = $search;
			        }
			        if ($filter !== '') {
			            $linkParams['filter'] = $filter;
			        }
			        $url = 'index.php?' . http_build_query($linkParams);
			        echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
			    }
			    ?>
			  </div>

			  <h2>Beginner Courses</h2>
			  <div class="course-list">
			    <?php foreach ($beginnerCourses as $course): ?>
			      <article class="course-card">
			        <h3><?= htmlspecialchars($course["title"]) ?></h3>
							<p><?= htmlspecialchars($course["description"]) ?></p>
							<a href="<?= htmlspecialchars($course["link"]) ?>">View course</a>
			      </article>
			    <?php endforeach; ?>
			  </div>

			  <h2>Course at a glance</h2>
			  <ul>
			    <?php foreach ($courseSummaries as $summary): ?>
			      <li><?= htmlspecialchars($summary) ?></li>
			    <?php endforeach; ?>
			  </ul>

			  <p>Total study time: <?= formatDuration($totalWeeks) ?></p>
			</section>
					<section class="community" id="community">
				<h2>Community</h2>
				<div class="community-body">
				<div class="threads">
					<article class="thread">
						<h3>Pointers keep confusing me, any tips?</h3>
						<p>Posted by Sita in C++ · 12 replies</p>
					</article>

					<article class="thread">
						<h3>What's the difference between let and var?</h3>
						<p>Posted by Rohan in JavaScript · 8 replies</p>
					</article>

					<article class="thread">
						<h3>Do I need to learn Java before Spring?</h3>
						<p>Posted by Bibek in Java · 3 replies</p>
					</article>
				</div>
				<figure class="community-figure">
				<img src="images/imagee2.png" alt="Student studying on a laptop with headphones">			<figcaption>Learning is better together.</figcaption>
				</figure>
				<a href="#" class="view-all">View all discussions</a>
			</div>
			</section>
		</main>
			<footer class="site-footer">
				<p><a href="tel:+9779843421124">+977 9843421124</a> · <a href="mailto:Socrates@gmail.com">Socrates@gmail.com</a></p>
				<p class="copyright">&copy; 2026 Socrates Hub. All rights reserved.</p>
			</footer>



      	
    


</body>
</html>
