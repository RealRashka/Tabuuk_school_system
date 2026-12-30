<?php
// Natiijada: wadarta, celceliska iyo kaalinta (fasalka iyo dugsiga oo dhan)

function grade_letter(float $p): string { return $p >= 85 ? 'A' : ($p >= 75 ? 'B' : ($p >= 65 ? 'C' : ($p >= 50 ? 'D' : 'F'))); }

/** Imtixaannada la isku darayo: kuwa buundo la geliyey oo keliya. */
function marked_exams(array $exams): array
{
    $marked = pairs('SELECT exam_id, COUNT(*) FROM marks GROUP BY exam_id');
    return array_values(array_filter(array_keys($exams), fn($id) => isset($marked[$id])));
}

/** Magaca "dhammaan": wuxuu sheegaa inta ay ka tahay maaddo kasta. */
function year_total_label(array $ids): string
{
    if (!$ids) return 'All exams together';
    return 'All exams together (out of ' . (int) val('SELECT SUM(max_marks) FROM exams WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')') . ')';
}

/**
 * Arday kasta oo firfircoon: [enrollment_id => xogtiisa].
 * Kaalin waxaa hela keliya ardayga maaddooyinkiisa oo dhan buundo leeyihiin.
 */
function exam_results(int $yearId, array $examIds): array
{
    if (!$examIds) return [];
    $in = implode(',', array_map('intval', $examIds));
    $expected = pairs('SELECT class_id, COUNT(*) FROM class_subjects GROUP BY class_id');
    $list = rows("SELECT en.id eid, s.id sid, s.admission_no, x.first_name, x.last_name, c.id class_id, c.grade, c.section,
            COUNT(m.id) n, COALESCE(SUM(m.score),0) total, COALESCE(SUM(ex.max_marks),0) mx
        FROM enrollments en JOIN students s ON s.id=en.student_id JOIN users x ON x.id=s.user_id AND x.status='active'
        JOIN classes c ON c.id=en.class_id
        LEFT JOIN marks m ON m.enrollment_id=en.id AND m.exam_id IN ($in)
        LEFT JOIN exams ex ON ex.id=m.exam_id
        WHERE en.year_id=?
        GROUP BY en.id, s.id, s.admission_no, x.first_name, x.last_name, c.id, c.grade, c.section", [$yearId]);
    $out = [];
    foreach ($list as $r) {
        $need = (int) ($expected[$r['class_id']] ?? 0) * count($examIds);
        $r['complete'] = $need > 0 && $r['n'] >= $need;
        $r['name'] = $r['first_name'] . ' ' . $r['last_name'];
        $r['pct'] = $r['mx'] > 0 ? $r['total'] / $r['mx'] * 100 : 0.0;
        $r['class_pos'] = $r['school_pos'] = null;
        $out[$r['eid']] = $r;
    }
    // sida ugu sarreysa marka hore; kuwa isku celcelis ah isku kaalin bay helaan
    uasort($out, fn($a, $b) => [$b['complete'], round($b['pct'], 4), $a['name']] <=> [$a['complete'], round($a['pct'], 4), $b['name']]);
    $seen = [];
    foreach ($out as &$r) {
        if (!$r['complete']) continue;
        foreach (['school_pos' => 'all', 'class_pos' => $r['class_id']] as $field => $group) {
            $g = $seen[$group] ?? ['count' => 0, 'pos' => 0, 'pct' => null];
            $g['count']++;
            $pct = round($r['pct'], 4);
            if ($g['pct'] !== $pct) { $g['pos'] = $g['count']; $g['pct'] = $pct; }
            $seen[$group] = $g;
            $r[$field] = $g['pos'];
        }
    }
    unset($r);
    return $out;
}
