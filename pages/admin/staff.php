<?php
require_admin();
if (is_post()) {
    csrf_check();
    $sid = (int)input('id');
    $back = 'admin/staff' . ($sid ? "?id=$sid" : '?new=1');
    $mobile = clean_mobile((string)input('mobile'));
    $data = ['name' => trim((string)input('name')), 'mobile' => $mobile,
        'showroom' => trim((string)input('showroom')) ?: null, 'status' => input('status') === 'blocked' ? 'blocked' : 'active'];
    $pin = trim((string)input('pin'));
    if ($data['name'] === '' || strlen($mobile) !== 10) { flash('Enter a name and a 10-digit mobile number.', 'err'); redirect($back); }
    if ($pin !== '' && !preg_match('/^\d{4}$/', $pin)) { flash('PIN must be 4 digits.', 'err'); redirect($back); }
    if (val('SELECT id FROM staff WHERE mobile = ? AND id <> ?', [$mobile, $sid])) { flash('Another staff member already uses this mobile.', 'err'); redirect($back); }
    if ($pin !== '') $data['pin_hash'] = password_hash($pin, PASSWORD_DEFAULT);
    if ($sid) { update('staff', $data, 'id = ?', [$sid]); flash('Staff saved.' . ($pin ? ' New PIN set.' : '')); }
    else {
        if ($pin === '') { flash('Set a 4-digit PIN for the new staff member.', 'err'); redirect($back); }
        $sid = insert('staff', $data); flash('Staff added. They can now log in to the staff app with their mobile and PIN.');
    }
    redirect('admin/staff?id=' . $sid);
}

$today = date('Y-m-d');
$list = rows('SELECT s.*,
    (SELECT COUNT(*) FROM scans x WHERE x.staff_id = s.id AND DATE(x.created_at) = ?) scans,
    (SELECT COUNT(*) FROM quotations q WHERE q.staff_id = s.id AND DATE(q.created_at) = ? AND q.status <> "draft") quotes
    FROM staff s ORDER BY s.status, s.id', [$today, $today]);
$sel = input('id') ? row('SELECT * FROM staff WHERE id = ?', [(int)input('id')]) : null;
$isNew = input('new') === '1' || (!$sel && !$list);

$title = 'Staff'; $active = 'staff';
$actions = '<a class="btn gold" href="' . url('admin/staff?new=1') . '">' . icon('plus') . 'Add staff</a>';
require ROOT . '/views/admin/top.php';
?>
<div class="grid" style="grid-template-columns:1.5fr 1fr;align-items:start">
  <div class="card"><div class="tbl-wrap"><table class="t">
    <thead><tr><th>Staff</th><th>Login</th><th>Showroom</th><th>Today</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($list as $s): ?>
      <tr class="click" onclick="location='<?= url('admin/staff?id=' . $s['id']) ?>'" style="<?= ($sel['id'] ?? 0) == $s['id'] ? 'background:#fcf7ec' : '' ?>">
        <td><div class="row"><span class="av"><?= e(initials($s['name'])) ?></span><div><div class="b"><?= e($s['name']) ?></div><div class="xs muted"><?= e(mask_mobile($s['mobile'])) ?></div></div></div></td>
        <td class="small muted">App · PIN</td>
        <td class="small"><?= e($s['showroom'] ?: '—') ?></td>
        <td class="small"><?= $s['scans'] ?> scans<?= $s['quotes'] ? ' · ' . $s['quotes'] . ' QT' : '' ?></td>
        <td><?= $s['status'] === 'active' ? '<span class="badge b-green">Active</span>' : '<span class="badge b-red">Blocked</span>' ?></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
  <?php if (!$list): ?><div class="empty">No staff yet. Add your first staff member →</div><?php endif ?>
  </div>

  <div class="stack">
    <?php if ($sel || $isNew): $s = $sel ?: ['id' => 0, 'name' => '', 'mobile' => '', 'showroom' => 'Showroom · Chikhli', 'status' => 'active']; ?>
    <form class="card pad" method="post">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>">
      <h3 style="margin-bottom:14px"><?= $s['id'] ? 'Edit staff' : 'Add staff' ?></h3>
      <div class="field"><label class="f">Name</label><input name="name" value="<?= e($s['name']) ?>" required></div>
      <div class="field"><label class="f">Mobile (login)</label><input name="mobile" type="tel" value="<?= e($s['mobile']) ?>" placeholder="10-digit mobile" required></div>
      <div class="field"><label class="f"><?= $s['id'] ? 'Reset PIN (leave blank to keep)' : '4-digit PIN' ?></label><input name="pin" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" autocomplete="off"></div>
      <div class="fgrid" style="grid-template-columns:1fr 1fr">
        <div class="field"><label class="f">Showroom / branch</label><input name="showroom" value="<?= e($s['showroom']) ?>"></div>
        <div class="field"><label class="f">Status</label><select name="status"><option value="active">Active</option><option value="blocked" <?= $s['status'] === 'blocked' ? 'selected' : '' ?>>Blocked</option></select></div>
      </div>
      <button class="btn gold block">Save staff</button>
      <p class="xs muted" style="margin-top:10px">Staff see what is switched on in the <a class="gold" href="<?= url('admin/visibility') ?>">Staff scan</a> column of Scan visibility.</p>
    </form>
    <?php endif ?>
  </div>
</div>
<?php require ROOT . '/views/admin/bottom.php';
