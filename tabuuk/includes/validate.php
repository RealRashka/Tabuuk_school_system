<?php
// Hal meel ayay xeerarka xogtu ku yaallaan.
// Field: ['label'=>, 'type'=>, 'required'=>true, 'options'=>[], 'min'=>, 'max'=>]

function validate_value(array $f, string $v): string
{
    $type = $f['type'] ?? 'text';
    if (mb_strlen($v) > ($f['maxlength'] ?? ($type === 'textarea' ? 2000 : 190))) {
        return 'Too long.';
    }
    switch ($type) {
        case 'name':
            return preg_match("/^\p{L}[\p{L}' \-]{1,59}$/u", $v) ? '' : 'Letters only (2 to 60).';
        case 'username':
            return preg_match('/^[A-Za-z0-9_.\-]{4,60}$/', $v) ? '' : '4+ letters, numbers, dot, dash or underscore.';
        case 'phone':
            return preg_match('/^\+?[0-9 \-]{7,20}$/', $v) ? '' : 'Numbers only (7 to 20), may start with +.';
        case 'email':
            return filter_var($v, FILTER_VALIDATE_EMAIL) ? '' : 'Enter a valid email.';
        case 'date':
            $d = DateTime::createFromFormat('!Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) return 'Enter a real date.';
            if (isset($f['min']) && $v < $f['min']) return 'Date must be on or after ' . $f['min'] . '.';
            if (isset($f['max']) && $v > $f['max']) return 'Date must be on or before ' . $f['max'] . '.';
            return '';
        case 'int':
        case 'money':
            $ok = $type === 'int' ? preg_match('/^\d{1,6}$/', $v) : preg_match('/^\d{1,7}(\.\d{1,2})?$/', $v);
            if (!$ok) return $type === 'int' ? 'Whole numbers only.' : 'Numbers only, e.g. 25 or 25.50.';
            if (isset($f['min']) && $v < $f['min']) return 'Minimum is ' . $f['min'] . '.';
            if (isset($f['max']) && $v > $f['max']) return 'Maximum is ' . $f['max'] . '.';
            return '';
        case 'select':
            return array_key_exists($v, $f['options']) ? '' : 'Choose a value from the list.';
        default:
            return preg_match('/\p{L}|\p{N}/u', $v) ? '' : 'Enter real text.';
    }
}

/** Akhri POST, hubi, soo celi [xogta, khaladaadka]. Meel banaan lama oggola ilaa required=false. */
function validate_form(array $fields): array
{
    $data = [];
    $errors = [];
    foreach ($fields as $name => $f) {
        $v = post($name);
        if ($v === '') {
            if ($f['required'] ?? true) $errors[$name] = 'This field is required.';
            $data[$name] = null;
            continue;
        }
        if ($msg = validate_value($f, $v)) $errors[$name] = $msg;
        $data[$name] = $v;
    }
    return [$data, $errors];
}

function password_error(string $p): string
{
    return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p)
        ? '' : 'Password needs 8+ characters with letters and numbers.';
}
