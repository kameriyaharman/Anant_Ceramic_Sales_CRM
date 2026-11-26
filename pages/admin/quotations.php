<?php
require_admin();
if (is_post()) {
    csrf_check();
    $act = input('action');
    if ($act === 'settings') {
        set_setting('quote_validity', max(1, (int)input('quote_validity')));
        set_setting('quote_terms', trim((string)input('quote_terms')));
        set_setting('quote_prefix', preg_replace('/[^A-Z0-9]/', '', strtoupper((string)input('quote_prefix'))) ?: 'QT');
        set_setting('prices_incl_gst', input('prices_incl_gst') === '1' ? '1' : '0');
        flash('Quotation settings saved.');
        redirect('admin/quotations');
    }
}
$status = (string)input('status', '');
$qs = trim((string)input('q', ''));
$staffF = (int)input('staff', 0);
$where = ['1=1']; $par = [];
if ($status !== '') { $where[] = 'q.status = ?'; $par[] = $status; }
if ($staffF) { $where[] = 'q.staff_id = ?'; $par[] = $staffF; }
if ($qs !== '') { $where[] = '(q.number LIKE ? OR c.name LIKE ? OR c.mobile LIKE ?)'; array_push($par, "%$qs%", "%$qs%", "%$qs%"); }
$list = rows('SELECT q.*, c.name cname, c.mobile cmobile, st.name sname, (SELECT COUNT(*) FROM quotation_items i WHERE i.quotation_id = q.id) items
    FROM quotations q LEFT JOIN customers c ON c.id = q.customer_id LEFT JOIN staff st ON st.id = q.staff_id WHERE ' . implode(' AND ', $where) . ' ORDER BY q.created_at DESC LIMIT 200', $par);

$m0 = date('Y-m-01');
$month = row('SELECT COUNT(*) n, COALESCE(SUM(total),0) v, SUM(status="won") won FROM quotations WHERE created_at >= ? AND status <> "draft"', [$m0]);
$waiting = (int)val('SELECT COUNT(*) FROM quotations WHERE status = "sent"');
$follow = (int)val('SELECT COUNT(*) FROM quotations WHERE DATE(follow_up_at) <= CURDATE() AND status IN ("sent","ready")');
$counts = []; foreach (rows('SELECT status, COUNT(*) n FROM quotations GROUP BY status') as $r) $counts[$r['status']] = $r['n'];
$staffList = rows('SELECT id, name FROM staff ORDER BY name');

$title = 'Quotations'; $active = 'quotations';
require ROOT . '/views/admin/top.php';
?>
<div class="grid g4" style="margin-bottom:18px">
  <div class="card kpi"><div class="l">This month</div><div class="v"><?= (int)$month['n'] ?><span class="s gold"><?= lakh($month['v']) ?> value</span></div></div>
  <div class="card kpi"><div class="l">Sent · awaiting reply</div><div class="v"><?= $waiting ?></div></div>
  <div class="card kpi"><div class="l">Won</div><div class="v"><?= (int)$month['won'] ?><span class="s green"><?= $month['n'] ? round($month['won'] / $month['n'] * 100) : 0 ?>%</span></div></div>
  <div class="card kpi"><div class="l">Follow-ups due today</div><div class="v"><?= $follow ?></div></div>
</div>
<div class="grid" style="grid-template-columns:1.6fr 1fr;align-items:start">
  <div class="card">
    <div class="hd wrap">
      <div class="tabs">
        <?php foreach (['' => 'All', 'draft' => 'Draft', 'ready' => 'Ready', 'sent' => 'Sent', 'won' => 'Won', 'lost' => 'Lost'] as $k => $l): ?>
          <a class="<?= $status === $k ? 'on' : '' ?>" href="<?= url('admin/quotations') . '?' . http_build_query(['status' => $k, 'staff' => $staffF ?: null, 'q' => $qs ?: null]) ?>"><?= $l ?><?php if ($k && !empty($counts[$k])): ?><span class="n"><?= $counts[$k] ?></span><?php endif ?></a>
        <?php endforeach ?>
      </div>
      <form class="row"><input type="hidden" name="status" value="<?= e($status) ?>">
        <select name="staff" onchange="this.form.submit()" style="width:auto;padding:6px 8px"><option value="">All staff</option><?php foreach ($staffList as $s): ?><option value="<?= $s['id'] ?>" <?= $staffF == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach ?></select></form>
    </div>
    <div class="tbl-wrap"><table class="t">
      <thead><tr><th>Quotation</th><th>Customer</th><th>Staff</th><th>Items</th><th>Amount</th><th>Status</th></tr></thead>
      <tbody><?php foreach ($list as $q): ?>
        <tr class="click" onclick="location='<?= url('admin/quotations/' . $q['id']) ?>'">
          <td><div class="b small"><?= e($q['number']) ?></div><div class="xs muted"><?= nice_date($q['created_at'], true) ?></div></td>
          <td class="small"><?= e($q['cname'] ?: '—') ?></td><td class="small"><?= e(explode(' ', (string)$q['sname'])[0]) ?></td>
          <td><?= $q['items'] ?></td><td class="b nowrap"><?= inr($q['total']) ?></td><td><?= status_badge($q['status']) ?></td>
        </tr>
      <?php endforeach ?></tbody>
    </table></div>
    <?php if (!$list): ?><div class="empty">No quotations here.</div><?php endif ?>
  </div>

  <div class="stack">
    <form class="card pad" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="settings">
      <h3 style="margin-bottom:12px">Quotation settings</h3>
      <div class="fgrid" style="grid-template-columns:1fr 1fr">
        <div class="field"><label class="f">Validity (days)</label><input name="quote_validity" type="number" value="<?= e(setting('quote_validity', '7')) ?>"></div>
        <div class="field"><label class="f">Number format</label><div class="row" style="gap:4px"><input name="quote_prefix" value="<?= e(setting('quote_prefix', 'QT')) ?>" style="width:70px"><span class="small muted nowrap">-YYMM-0001</span></div></div>
      </div>
      <div class="field"><label class="f">Prices are</label><select name="prices_incl_gst"><option value="0">Excluding GST (GST added on quotation)</option><option value="1" <?= setting('prices_incl_gst') === '1' ? 'selected' : '' ?>>Including GST</option></select></div>
      <div class="field"><label class="f">Terms (printed)</label><textarea name="quote_terms"><?= e(setting('quote_terms')) ?></textarea></div>
      <button class="btn dark block">Save settings</button>
    </form>
  </div>
</div>
<?php require ROOT . '/views/admin/bottom.php';
