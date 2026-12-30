<?php
// Tirtirid dhab ah. Had iyo jeer ku wac gudaha transaction(): dhammaan ama waxba.

function delete_student(int $id): void
{
    $s = row('SELECT * FROM students WHERE id=?', [$id]) ?? fail(404, 'Student not found.');
    $mine = 'SELECT id FROM enrollments WHERE student_id=?';
    q("DELETE FROM marks WHERE enrollment_id IN ($mine)", [$id]);
    q("DELETE FROM attendance WHERE enrollment_id IN ($mine)", [$id]);
    q('DELETE FROM enrollments WHERE student_id=?', [$id]);
    q('DELETE FROM payments WHERE invoice_id IN (SELECT id FROM invoices WHERE student_id=?)', [$id]);
    q('DELETE FROM invoices WHERE student_id=?', [$id]);
    q('DELETE FROM students WHERE id=?', [$id]);
    q('DELETE FROM users WHERE id=?', [$s['user_id']]);
    // Waalidka aan ilmo kale lahayn isagana waa la tirtiraa
    if (!val('SELECT COUNT(*) FROM students WHERE parent_id=?', [$s['parent_id']])) {
        q('DELETE FROM users WHERE id=?', [$s['parent_id']]);
    }
}

/** Diiwaannada uu qofkan qoray (attendance, marks, lacag) waxaa lagu wareejiyaa admin-ka. */
function reassign_records(int $from, int $to): void
{
    q('UPDATE attendance SET marked_by=? WHERE marked_by=?', [$to, $from]);
    q('UPDATE marks SET entered_by=? WHERE entered_by=?', [$to, $from]);
    q('UPDATE payments SET received_by=? WHERE received_by=?', [$to, $from]);
}

/** Soo celi inta xiiso ee jadwalka laga saaray sababtoo ah macallinka cusub ayaa mashquul ahaa. */
function delete_teacher(int $id, int $replacement, int $adminId): int
{
    $t = row('SELECT * FROM teachers WHERE id=?', [$id]) ?? fail(404, 'Teacher not found.');
    $busy = (int) val('SELECT COUNT(*) FROM class_subjects WHERE teacher_id=?', [$id]) + (int) val('SELECT COUNT(*) FROM classes WHERE class_teacher_id=?', [$id]);
    $removed = 0;
    if ($busy) {
        if ($replacement === $id || !val('SELECT COUNT(*) FROM teachers WHERE id=?', [$replacement])) {
            throw new RuntimeException('Choose another teacher to take over the classes.');
        }
        $clashes = q('SELECT a.id FROM timetable a JOIN class_subjects ca ON ca.id=a.class_subject_id
            JOIN timetable b ON b.day_no=a.day_no AND b.period_no=a.period_no JOIN class_subjects cb ON cb.id=b.class_subject_id
            WHERE ca.teacher_id=? AND cb.teacher_id=?', [$id, $replacement])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($clashes as $slot) q('DELETE FROM timetable WHERE id=?', [$slot]);
        $removed = count($clashes);
        q('UPDATE class_subjects SET teacher_id=? WHERE teacher_id=?', [$replacement, $id]);
        q('UPDATE classes SET class_teacher_id=? WHERE class_teacher_id=?', [$replacement, $id]);
    }
    reassign_records((int) $t['user_id'], $adminId);
    q('DELETE FROM teachers WHERE id=?', [$id]);
    q('DELETE FROM users WHERE id=?', [$t['user_id']]);
    return $removed;
}

function delete_parent(int $userId): void
{
    if (val('SELECT COUNT(*) FROM students WHERE parent_id=?', [$userId])) {
        throw new RuntimeException('This parent has children in the school. Delete the students or give them another parent first.');
    }
    q("DELETE FROM users WHERE id=? AND role='parent'", [$userId]);
}

/** Admin ama accountant */
function delete_staff(int $userId, int $adminId): void
{
    reassign_records($userId, $adminId);
    q("DELETE FROM users WHERE id=? AND role IN ('admin','accountant')", [$userId]);
}

function delete_assignment(int $id): void
{
    q('DELETE FROM marks WHERE class_subject_id=?', [$id]);
    q('DELETE FROM timetable WHERE class_subject_id=?', [$id]);
    q('DELETE FROM class_subjects WHERE id=?', [$id]);
}

function delete_class(int $id): void
{
    if (val('SELECT COUNT(*) FROM enrollments WHERE class_id=?', [$id])) {
        throw new RuntimeException('This class has students. Move them to another class (Students > Edit) or delete them first.');
    }
    foreach (q('SELECT id FROM class_subjects WHERE class_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $a) delete_assignment((int) $a);
    q('DELETE FROM classes WHERE id=?', [$id]);
}

function delete_subject(int $id): void
{
    foreach (q('SELECT id FROM class_subjects WHERE subject_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $a) delete_assignment((int) $a);
    q('DELETE FROM subjects WHERE id=?', [$id]);
}

function delete_exam(int $id): void
{
    q('DELETE FROM marks WHERE exam_id=?', [$id]);
    q('DELETE FROM exams WHERE id=?', [$id]);
}

function delete_year(int $id): void
{
    if (val('SELECT is_current FROM academic_years WHERE id=?', [$id])) throw new RuntimeException('You cannot delete the current year.');
    if (val('SELECT COUNT(*) FROM enrollments WHERE year_id=?', [$id]) || val('SELECT COUNT(*) FROM invoices WHERE year_id=?', [$id])) {
        throw new RuntimeException('This year has student history (enrollments or invoices), so it is kept.');
    }
    foreach (q('SELECT id FROM exams WHERE year_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $e) delete_exam((int) $e);
    q('DELETE FROM academic_years WHERE id=?', [$id]);
}
