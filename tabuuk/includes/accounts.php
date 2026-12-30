<?php
// Username iyo password otomaatig ah (ardayga, waalidka, macallinka, shaqaalaha)

/** 8 xaraf oo fudud in la akhriyo (ma jiraan 0/O, 1/l), ugu yaraan hal xaraf iyo hal tiro. */
function make_password(): string
{
    $letters = 'abcdefghjkmnpqrstuvwxyz';
    $digits = '23456789';
    $p = '';
    for ($i = 0; $i < 4; $i++) $p .= $letters[random_int(0, strlen($letters) - 1)];
    for ($i = 0; $i < 4; $i++) $p .= $digits[random_int(0, strlen($digits) - 1)];
    return $p;
}

/** teacher37, parent269, accountant2 ... */
function next_username(string $prefix, int $pad = 1): string
{
    $n = 0;
    foreach (q('SELECT username FROM users WHERE username LIKE ?', ["$prefix%"])->fetchAll(PDO::FETCH_COLUMN) as $name) {
        $n = max($n, (int) substr($name, strlen($prefix)));
    }
    return $prefix . str_pad((string) ($n + 1), $pad, '0', STR_PAD_LEFT);
}

/** Samee account. Soo celi [user_id, password]. */
function create_user(array $person, string $role, string $username, string $status = 'active'): array
{
    $password = make_password();
    if (empty($person['email'])) $person['email'] = strtolower($username) . '@tabuuk.school';
    $id = insert('users', $person + ['username' => $username, 'role' => $role, 'status' => $status,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'created_at' => date('Y-m-d H:i:s')]);
    return [$id, $password];
}

/** Password cusub oo otomaatig ah. */
function reset_password(int $userId): string
{
    $password = make_password();
    update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], $userId);
    q('DELETE FROM remember_tokens WHERE user_id=?', [$userId]);
    return $password;
}

/**
 * Aabaha/Hooyada: haddii telefoonkan hore u jiro (walaalo) isla account-kii ayaa la isticmaalaa,
 * haddii kale account cusub ayaa la sameeyaa. Soo celi [user_id-ga waalidka, password ama null].
 */
function find_or_create_parent(array $g, string $status): array
{
    $old = row("SELECT id, first_name, last_name FROM users WHERE role='parent' AND phone=?", [$g['phone']]);
    if ($old) {
        if (mb_strtolower($old['first_name'] . ' ' . $old['last_name']) !== mb_strtolower($g['first_name'] . ' ' . $g['last_name'])) {
            throw new RuntimeException('This parent phone cannot be used with that name. Check the spelling and the number.');
        }
        return [(int) $old['id'], null];
    }
    return create_user($g, 'parent', next_username('parent', 3), $status);
}

/** Hal mar oo keliya ayaa la tusaa (password-ka database-ka waa hashed). */
function show_credentials(string $who, int $userId, string $password): void
{
    $x = row('SELECT first_name, last_name, username FROM users WHERE id=?', [$userId]);
    $_SESSION['credentials'][] = [$who, $x['first_name'] . ' ' . $x['last_name'], $x['username'], $password];
}
