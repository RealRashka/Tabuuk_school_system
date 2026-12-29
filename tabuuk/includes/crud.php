<?php
/**
 * List + Add + Edit + Delete oo guud, loogu talagalay jadwallada fudud.
 * $c = [route, table, title, fields, sql (list), columns [header=>fn(row)], search [columns], check fn($data,$id), can_delete]
 */
function crud(array $u, array $c): void
{
    $route = $c['route'];
    $write = can($u, $route, 2);
    $id = (int) get('id');
    $record = $id ? row("SELECT * FROM {$c['table']} WHERE id=?", [$id]) : null;
    if ($id && (!$record || !$write)) fail(404, 'Record not found.');
    $errors = [];

    if (is_post()) {
        must_write($u, $route);
        try {
            if (post('delete') !== '') {
                q("DELETE FROM {$c['table']} WHERE id=?", [(int) post('delete')]);
                audit("deleted {$c['table']} #" . (int) post('delete'));
                flash('Deleted.');
                go($route);
            }
            [$data, $errors] = validate_form($c['fields']);
            if (!$errors) {
                if (isset($c['check']) && ($msg = $c['check']($data, $id))) throw new RuntimeException($msg);
                transaction(function () use ($c, &$data, $id) {
                    $id ? update($c['table'], $data, $id) : insert($c['table'], $data + ($c['defaults'] ?? []));
                });
                audit(($id ? 'updated' : 'added') . " {$c['table']}" . ($id ? " #$id" : ''));
                flash('Saved successfully.');
                go($route);
            }
        } catch (PDOException $ex) {
            flash(db_message($ex), 'err');
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'err');
        }
    }

    app_start($u, $c['title']);
    if ($write && ($record || get('new') || $errors || (is_post() && post('delete') === ''))) {
        echo '<form class="card form" method="post" action="' . url($route, $id ? ['id' => $id] : ['new' => 1]) . '">' . csrf();
        foreach ($c['fields'] as $name => $f) field($name, $f, is_post() ? post($name) : ($record[$name] ?? ($f['default'] ?? '')), $errors[$name] ?? '');
        echo '<div class="actions"><button class="btn">Save</button><a class="btn ghost" href="' . url($route) . '">Cancel</a></div></form>';
    }

    $all = rows($c['sql']);
    $search = get('s');
    $lines = [];
    foreach ($all as $r) {
        $line = [];
        foreach ($c['columns'] as $fn) $line[] = e($fn($r));
        if ($search !== '' && mb_stripos(implode(' ', $line), e($search)) === false) continue;
        if ($write) $line[] = '<a class="btn small" href="' . url($route, ['id' => $r['id']]) . '">Edit</a> ' . delete_button($route, (int) $r['id']);
        $lines[] = $line;
    }
    $p = max(1, (int) get('p'));
    if (isset($c['extra'])) echo '<p>' . $c['extra'] . '</p>';
    echo '<div class="bar"><form method="get"><input type="hidden" name="page" value="' . e($route) . '"><input name="s" placeholder="Search…" value="' . e($search) . '"><button class="btn">Search</button></form>';
    if ($write) echo '<a class="btn" href="' . url($route, ['new' => 1]) . '">+ Add new</a>';
    echo '</div>';
    table(array_merge(array_keys($c['columns']), $write ? ['Actions'] : []), array_slice($lines, ($p - 1) * 20, 20));
    pager(count($lines), $p, 20, $route, ['s' => $search]);
    app_end();
}
