<?php
// Jadwalka xisooyinka. Macallin laba fasal isku mar ma geli karo.
const DAYS = [1 => 'Saturday', 2 => 'Sunday', 3 => 'Monday', 4 => 'Tuesday', 5 => 'Wednesday', 6 => 'Thursday'];
const PERIODS = [1 => '7:30', 2 => '8:15', 3 => '9:00', 4 => '10:00', 5 => '10:45', 6 => '11:30'];
$classes = visible_classes($u);
$class = (int) get('class') ?: (int) array_key_first($classes);
if ($class && !isset($classes[$class])) fail(403, 'Not your class.');
$write = can($u, 'timetable', 2);
$subjects = rows("SELECT cs.id, cs.teacher_id, s.name, CONCAT(x.first_name,' ',x.last_name) teacher FROM class_subjects cs JOIN subjects s ON s.id=cs.subject_id JOIN teachers t ON t.id=cs.teacher_id JOIN users x ON x.id=t.user_id WHERE cs.class_id=? ORDER BY s.name", [$class]);
$byId = array_column($subjects, null, 'id');

if (is_post()) {
    must_write($u, 'timetable');
    try {
        transaction(function () use ($class, $byId) {
            q('DELETE FROM timetable WHERE class_subject_id IN (SELECT id FROM class_subjects WHERE class_id=?)', [$class]);
            foreach (DAYS as $d => $day) foreach (PERIODS as $p => $time) {
                $cs = (int) ($_POST['slot'][$d][$p] ?? 0);
                if (!$cs) continue;
                if (!isset($byId[$cs])) throw new RuntimeException('Invalid subject.');
                $clash = val('SELECT COUNT(*) FROM timetable t JOIN class_subjects c ON c.id=t.class_subject_id WHERE t.day_no=? AND t.period_no=? AND c.teacher_id=?', [$d, $p, $byId[$cs]['teacher_id']]);
                if ($clash) throw new RuntimeException("{$byId[$cs]['teacher']} is already teaching on $day at $time. Nothing was saved.");
                insert('timetable', ['class_subject_id' => $cs, 'day_no' => $d, 'period_no' => $p]);
            }
        });
        audit("updated timetable class #$class");
        flash('Timetable saved.');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
    go('timetable', ['class' => $class]);
}

$slots = [];
foreach (rows('SELECT t.* FROM timetable t JOIN class_subjects c ON c.id=t.class_subject_id WHERE c.class_id=?', [$class]) as $t) $slots[$t['day_no']][$t['period_no']] = $t['class_subject_id'];
app_start($u, 'Timetable');
filter_bar('timetable', ['class' => ['label' => 'Class', 'type' => 'select', 'options' => $classes]], ['class' => $class]);
$edit = $write && get('edit');
if ($edit) echo '<form method="post">' . csrf();
$lines = [];
foreach (PERIODS as $p => $time) {
    $line = ["<b>$time</b>"];
    foreach (DAYS as $d => $day) {
        $cs = $slots[$d][$p] ?? 0;
        if ($edit) {
            $html = "<select name=\"slot[$d][$p]\"><option value=\"\">Free</option>";
            foreach ($subjects as $s) $html .= '<option value="' . $s['id'] . '"' . ($s['id'] == $cs ? ' selected' : '') . '>' . e($s['name']) . '</option>';
            $line[] = $html . '</select>';
        } else {
            $line[] = isset($byId[$cs]) ? '<div class="slot"><b>' . e($byId[$cs]['name']) . '</b><small>' . e($byId[$cs]['teacher']) . '</small></div>' : '<span class="muted">Free</span>';
        }
    }
    $lines[] = $line;
}
table(array_merge(['Time'], array_values(DAYS)), $lines);
if ($edit) echo '<button class="btn">Save timetable</button> <a class="btn ghost" href="' . url('timetable', ['class' => $class]) . '">Cancel</a></form>';
elseif ($write) echo '<a class="btn" href="' . url('timetable', ['class' => $class, 'edit' => 1]) . '">Edit timetable</a> ';
if (!$edit) echo '<button class="btn ghost" data-print>🖨 Print</button>';
app_end();
