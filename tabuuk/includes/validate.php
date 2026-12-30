<?php
// Hal meel ayay xeerarka xogtu ku yaallaan. Column kasta waxay leedahay type.
// Field: ['label'=>, 'type'=>, 'required'=>true, 'options'=>[], 'min'=>, 'max'=>]

function validate_value(array $f, string $v): string
{
    $type = $f['type'] ?? 'title';
    if (mb_strlen($v) > ($f['maxlength'] ?? ($type === 'textarea' ? 2000 : 190))) {
        return 'Too long.';
    }
    switch ($type) {
        case 'name':       // xarfo keliya
            return mb_strlen($v) >= 2 && mb_strlen($v) <= 60 && preg_match("/^\p{L}+(?:[ '\-]\p{L}+)*$/u", $v) ? '' : 'Letters only (2 to 60). No numbers or symbols.';
        case 'username':
            return preg_match('/^[A-Za-z0-9_.\-]{4,60}$/', $v) ? '' : '4+ letters, numbers, dot, dash or underscore.';
        case 'phone':      // tirooyin keliya
            return preg_match('/^\+?[0-9]{7,15}$/', $v) ? '' : 'Numbers only (7 to 15 digits), may start with +.';
        case 'email':
            return filter_var($v, FILTER_VALIDATE_EMAIL) ? '' : 'Enter a valid email.';
        case 'title':      // magacyo, cinwaan, shahaado: waa inay xarfo leeyihiin
            return preg_match("/^[\p{L}\p{M}\p{N} .,;:'’\"()&\/\-+!?%#]+$/u", $v) && preg_match_all('/\p{L}/u', $v) >= 2
                ? '' : 'Must contain words (at least 2 letters), not only numbers or symbols.';
        case 'textarea':
            return preg_match_all('/\p{L}/u', $v) >= 2 ? '' : 'Write a real message.';
        case 'code':
            return preg_match('/^[A-Za-z][A-Za-z0-9\-]{1,9}$/', $v) ? '' : 'Start with a letter; 2 to 10 letters or numbers.';
        case 'room':
            return preg_match("/^[\p{L}\p{N}][\p{L}\p{N} \-]{0,29}$/u", $v) ? '' : 'Letters, numbers, space or dash.';
        case 'admission':
            return preg_match('/^STU-\d{4}-\d{4,}$/', $v) ? '' : 'Format: STU-2026-0001.';
        case 'year':
            return preg_match('/^20\d\d-20\d\d$/', $v) ? '' : 'Use the format 2027-2028.';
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
            return 'Unknown field type.';
    }
}

/** Akhri POST, hubi, soo celi [xogta, khaladaadka]. Meel banaan lama oggola ilaa required=false. */
function validate_form(array $fields): array
{
    $data = [];
    $errors = [];
    foreach ($fields as $name => $f) {
        $v = preg_replace('/\s+/u', ' ', post($name));
        if (($f['type'] ?? '') === 'textarea') $v = post($name);
        if (($f['type'] ?? '') === 'phone') $v = str_replace([' ', '-'], '', $v);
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
