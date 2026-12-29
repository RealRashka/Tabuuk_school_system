<?php
$year = current_year();
$stats = [
    'Students' => val("SELECT COUNT(*) FROM enrollments en JOIN students s ON s.id=en.student_id JOIN users x ON x.id=s.user_id WHERE en.year_id=? AND x.status='active'", [$year['id']]),
    'Teachers' => val("SELECT COUNT(*) FROM teachers t JOIN users x ON x.id=t.user_id WHERE x.status='active'"),
    'Classes'  => val('SELECT COUNT(*) FROM classes'),
    'Subjects' => val('SELECT COUNT(*) FROM subjects'),
];
page_start('Home', 'site');
$name = setting('school_name', 'TABUUK');
?>
<nav><a class="brand dark" href="index.php"><img src="assets/img/logo.svg" alt=""><?= e($name) ?></a>
  <div><a href="#about">About</a><a href="#life">School life</a><a href="#notices">News</a><a href="#contact">Contact</a></div>
  <?php if ($u): ?><a class="btn" href="<?= url('dashboard') ?>">Dashboard</a>
  <?php else: ?><span><a class="btn ghost" href="<?= url('login') ?>">Login</a> <a class="btn" href="<?= url('register') ?>">Register</a></span><?php endif; ?>
</nav>
<header class="hero">
  <div><span class="pill">Admissions open · <?= e($year['name']) ?></span><h1><?= e(setting('hero_title')) ?></h1><p><?= e(setting('hero_text')) ?></p>
    <a class="btn big" href="<?= url('register') ?>">Apply now</a> <a class="btn ghost big" href="#about">Learn more</a></div>
  <img src="assets/img/school.svg" alt="School building">
</header>
<div class="stats"><?php foreach ($stats as $label => $n) echo '<div><b>' . (int) $n . '</b><span>' . e($label) . '</span></div>'; ?></div>
<section id="about" class="band"><img src="assets/img/classroom.svg" alt="Classroom"><div><h2>About <?= e($name) ?></h2><p><?= e(setting('about')) ?></p><ul><li>Primary and secondary education, Grade 1 to 12</li><li>Daily attendance that parents can follow</li><li>Exam results and report cards online</li></ul></div></section>
<section id="life"><h2 class="center">School life</h2><div class="gallery">
  <?php foreach ([['library', 'Library & reading', 'A quiet place to read, research and do homework.'], ['lab', 'Science lab', 'Students learn science by doing experiments.'], ['sports', 'Sports', 'Football and athletics build teamwork and health.']] as [$img, $t, $d]): ?>
  <article class="card"><img src="assets/img/<?= $img ?>.svg" alt="<?= e($t) ?>"><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
  <?php endforeach; ?>
</div></section>
<section id="notices"><h2 class="center">News & notices</h2><div class="gallery">
  <?php foreach (rows("SELECT * FROM announcements WHERE audience='all' AND publish_date<=? ORDER BY publish_date DESC, id DESC LIMIT 3", [today()]) as $n): ?>
  <article class="card notice"><small><?= e($n['publish_date']) ?></small><h3><?= e($n['title']) ?></h3><p><?= e($n['body']) ?></p></article>
  <?php endforeach; ?>
</div></section>
<footer id="contact"><b><?= e($name) ?></b><p><?= e(setting('motto')) ?></p><p><?= e(setting('address')) ?> · <?= e(setting('phone')) ?> · <?= e(setting('email')) ?></p><p>© <?= date('Y') ?> <?= e($name) ?></p></footer>
<?php page_end();
