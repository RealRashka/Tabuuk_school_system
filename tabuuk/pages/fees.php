<?php
// Biilal iyo lacag-bixin. Xaaladda (paid/unpaid) waa la xisaabiyaa, lama kaydiyo.
$write = can($u, 'fees', 2);
$year = current_year();
$scope = student_scope($u);
$paidSql = '(SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.invoice_id=i.id AND p.reversed=0)';
$methods = ['cash' => 'Cash', 'mobile_money' => 'Mobile money (EVC/Zaad)', 'bank_transfer' => 'Bank transfer'];
$status = function (array $i): string {
    if ($i['cancelled']) return 'cancelled';
    $net = $i['amount'] - $i['discount'];
    if ($i['paid'] >= $net - 0.001) return 'paid';
    if ($i['paid'] > 0) return 'partial';
    return $i['due_date'] < today() ? 'overdue' : 'unpaid';
};
$find = fn(int $id) => row("SELECT i.*, $paidSql paid, s.admission_no, CONCAT(x.first_name,' ',x.last_name) name FROM invoices i JOIN students s ON s.id=i.student_id JOIN users x ON x.id=s.user_id WHERE i.id=? AND $scope", [$id]);
$id = (int) get('invoice');

if (is_post()) {
    must_write($u, 'fees');
    $action = post('action');
    try {
        if ($action === 'invoice') {
            $classes = visible_classes($u);
            [$d, $errors] = validate_form([
                'title' => ['type' => 'title', 'maxlength' => 100], 'amount' => ['type' => 'money', 'min' => 0.01, 'max' => 100000], 'discount' => ['type' => 'money', 'min' => 0],
                'due_date' => ['type' => 'date', 'min' => today()],
            ]);
            if ($errors) throw new RuntimeException('Check: ' . implode(', ', array_keys($errors)) . '. Due date cannot be in the past.');
            if ($d['discount'] > $d['amount']) throw new RuntimeException('Discount cannot be more than the amount.');
            $one = strtoupper(post('admission_no'));
            if ($one !== '' && ($msg = validate_value(['type' => 'admission'], $one))) throw new RuntimeException("Admission no: $msg");
            $class = (int) post('class_id');
            if ($one !== '') $targets = q('SELECT id FROM students WHERE admission_no=?', [$one])->fetchAll(PDO::FETCH_COLUMN);
            elseif (isset($classes[$class])) $targets = q('SELECT student_id FROM enrollments WHERE class_id=? AND year_id=?', [$class, $year['id']])->fetchAll(PDO::FETCH_COLUMN);
            else $targets = [];
            if (!$targets) throw new RuntimeException('Enter a valid admission number or choose a class.');
            $n = transaction(function () use ($targets, $d, $year) {
                $n = 0;
                $num = next_number('invoices', 'invoice_no', 'INV');
                $start = (int) substr($num, strrpos($num, '-') + 1);
                foreach ($targets as $sid) {
                    if (val('SELECT COUNT(*) FROM invoices WHERE student_id=? AND year_id=? AND title=? AND cancelled=0', [$sid, $year['id'], $d['title']])) continue;
                    insert('invoices', $d + ['invoice_no' => sprintf('INV-%s-%04d', date('Y'), $start + $n), 'student_id' => $sid, 'year_id' => $year['id'], 'cancelled' => 0]);
                    $n++;
                }
                return $n;
            });
            flash("$n invoice(s) created. Students who already had this invoice were skipped.");
            go('fees');
        }
        if (!$find($id)) fail(404, 'Invoice not found.');
        if ($action === 'delete') {
            if ($u['role'] !== 'admin') fail(403, 'Only the admin can delete invoices.');
            transaction(function () use ($id) {
                q('DELETE FROM payments WHERE invoice_id=?', [$id]);
                q('DELETE FROM invoices WHERE id=?', [$id]);
            });
            flash('Invoice and its payments deleted.');
            go('fees');
        }
        transaction(function () use ($action, $id, $u, $find, $methods) {
            q('UPDATE invoices SET cancelled=cancelled WHERE id=?', [$id]); // quful safka si laba bixin aysan isu dhaafin
            $inv = $find($id);
            if ($action === 'pay') {
                $amount = post('amount');
                $balance = round($inv['amount'] - $inv['discount'] - $inv['paid'], 2);
                if (validate_value(['type' => 'money'], $amount) || $amount <= 0) throw new RuntimeException('Enter a valid amount.');
                if ($inv['cancelled'] || $amount > $balance + 0.001) throw new RuntimeException('Amount is more than the balance, or the invoice is cancelled.');
                if (!isset($methods[post('method')])) throw new RuntimeException('Choose a payment method.');
                insert('payments', ['receipt_no' => next_number('payments', 'receipt_no', 'RCP'), 'invoice_id' => $id, 'amount' => $amount,
                    'method' => post('method'), 'paid_at' => date('Y-m-d H:i:s'), 'received_by' => $u['id'], 'reversed' => 0]);
            } elseif ($action === 'reverse') {
                q('UPDATE payments SET reversed=1 WHERE id=? AND invoice_id=?', [(int) post('payment_id'), $id]);
            } elseif ($action === 'cancel') {
                if ($inv['paid'] > 0) throw new RuntimeException('Reverse the payments before cancelling.');
                update('invoices', ['cancelled' => 1], $id);
            }
        });
        flash('Saved successfully.');
    } catch (PDOException $ex) {
        flash(db_message($ex), 'err');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
    go('fees', $id ? ['invoice' => $id] : ['new' => 1]);
}

if ($id) {
    $inv = $find($id);
    if (!$inv) fail(404, 'Invoice not found.');
    $net = $inv['amount'] - $inv['discount'];
    app_start($u, 'Invoice ' . $inv['invoice_no']);
    echo '<div class="card print"><div class="print-head"><img src="assets/img/logo.svg" alt=""><div><h2>' . e(setting('school_name')) . '</h2><p>Invoice ' . e($inv['invoice_no']) . '</p></div></div>';
    echo '<p><b>' . e($inv['name']) . '</b> · ' . e($inv['admission_no']) . '<br>' . e($inv['title']) . ' · Due ' . e($inv['due_date']) . ' ' . badge($status($inv)) . '</p>';
    echo '<div class="summary"><span>Amount<b>' . money($inv['amount']) . '</b></span><span>Discount<b>' . money($inv['discount']) . '</b></span><span>Paid<b>' . money($inv['paid']) . '</b></span><span>Balance<b>' . money($inv['cancelled'] ? 0 : $net - $inv['paid']) . '</b></span></div>';
    $lines = [];
    foreach (rows('SELECT * FROM payments WHERE invoice_id=? ORDER BY id', [$id]) as $p) {
        $act = $p['reversed'] ? badge('reversed') : ($write ? '<form class="inline noprint" method="post" data-confirm="Reverse this payment?">' . csrf() . '<input type="hidden" name="action" value="reverse"><input type="hidden" name="payment_id" value="' . $p['id'] . '"><button class="btn small danger">Reverse</button></form>' : badge('received'));
        $lines[] = [e($p['receipt_no']), e($p['paid_at']), e($methods[$p['method']] ?? $p['method']), money($p['amount']), $act];
    }
    table(['Receipt', 'Date', 'Method', 'Amount', ''], $lines);
    echo '</div>';
    if ($write && !$inv['cancelled'] && $net - $inv['paid'] > 0.001) {
        echo '<form class="card form noprint" method="post">' . csrf() . '<input type="hidden" name="action" value="pay"><h2 class="wide">Receive payment</h2>';
        field('amount', ['label' => 'Amount', 'type' => 'money', 'min' => 0.01, 'max' => round($net - $inv['paid'], 2)]);
        field('method', ['label' => 'Method', 'type' => 'select', 'options' => $methods]);
        echo '<div class="actions"><button class="btn">Save payment</button></div></form>';
    }
    echo '<p class="noprint"><button class="btn ghost" data-print>🖨 Print</button> <a class="btn ghost" href="' . url('fees') . '">← All invoices</a></p>';
    if ($write && !$inv['cancelled'] && $inv['paid'] == 0) echo '<form class="inline noprint" method="post" data-confirm="Cancel this invoice?">' . csrf() . '<input type="hidden" name="action" value="cancel"><button class="btn danger">Cancel invoice</button></form>';
    if ($u['role'] === 'admin') echo ' <form class="inline noprint" method="post" data-confirm="Delete this invoice AND its payment records permanently?">' . csrf() . '<input type="hidden" name="action" value="delete"><button class="btn danger">Delete invoice</button></form>';
    app_end();
    return;
}

$s = get('s');
$where = $scope;
$params = [];
if ($s !== '') {
    $where .= " AND (i.invoice_no LIKE ? OR s.admission_no LIKE ? OR CONCAT(x.first_name,' ',x.last_name) LIKE ?)";
    $params = array_fill(0, 3, "%$s%");
}
$join = 'FROM invoices i JOIN students s ON s.id=i.student_id JOIN users x ON x.id=s.user_id';
$select = "SELECT i.*, $paidSql paid, s.admission_no, CONCAT(x.first_name,' ',x.last_name) name $join WHERE $where ORDER BY i.id DESC";
if (get('export')) {
    $out = array_map(fn($i) => [$i['invoice_no'], $i['admission_no'], $i['name'], $i['title'], $i['amount'], $i['discount'], $i['paid'], $status($i)], rows($select, $params));
    csv_download('fees', ['Invoice', 'Admission', 'Student', 'Title', 'Amount', 'Discount', 'Paid', 'Status'], $out);
}
app_start($u, 'Fees & payments');
if ($write && get('new')) {
    echo '<form class="card form" method="post">' . csrf() . '<input type="hidden" name="action" value="invoice"><h2 class="wide">New invoice — for one student OR a whole class</h2>';
    field('title', ['label' => 'Title', 'type' => 'title'], 'Tuition - ' . date('F Y'));
    field('amount', ['label' => 'Amount', 'type' => 'money', 'min' => 0.01]);
    field('discount', ['label' => 'Discount (0 if none)', 'type' => 'money', 'min' => 0], '0');
    field('due_date', ['label' => 'Due date', 'type' => 'date', 'min' => today()]);
    field('admission_no', ['label' => 'Admission no (one student)', 'type' => 'admission', 'required' => false]);
    field('class_id', ['label' => 'or whole class', 'type' => 'select', 'options' => visible_classes($u), 'required' => false]);
    echo '<div class="actions"><button class="btn">Create</button><a class="btn ghost" href="' . url('fees') . '">Cancel</a></div></form>';
}
echo '<div class="bar"><form method="get"><input type="hidden" name="page" value="fees"><input name="s" placeholder="Student, invoice no…" value="' . e($s) . '"><button class="btn">Search</button></form><div><a class="btn ghost" href="' . url('fees', ['export' => 1, 's' => $s]) . '">Export CSV</a> ' . ($write ? '<a class="btn" href="' . url('fees', ['new' => 1]) . '">+ New invoice</a>' : '') . '</div></div>';
$p = max(1, (int) get('p'));
$total = (int) val("SELECT COUNT(*) $join WHERE $where", $params);
$lines = [];
foreach (rows("$select LIMIT 20 OFFSET " . ($p - 1) * 20, $params) as $i) {
    $lines[] = [e($i['invoice_no']), e($i['name']), e($i['title']), money($i['amount'] - $i['discount']), money($i['paid']), badge($status($i)), '<a class="btn small" href="' . url('fees', ['invoice' => $i['id']]) . '">Open</a>'];
}
table(['Invoice', 'Student', 'Title', 'Net', 'Paid', 'Status', ''], $lines);
pager($total, $p, 20, 'fees', ['s' => $s]);
app_end();
