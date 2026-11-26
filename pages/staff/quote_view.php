<?php
$me = require_staff();
$id = (int)$params[0];
$q = quote_full($id);
if (!$q || !can_see_quote($me, $q)) not_found('Quotation not found');
$own = (int)$q['staff_id'] === (int)$me['id'];

if ((input('resume') || input('action') === 'resume') && $own && $q['status'] === 'draft') { $_SESSION['draft_id'] = $id; redirect('app/quote'); }
if (is_post() && $own) {
    csrf_check();
    $a = input('action');
    if ($a === 'send') {
        if (in_array($q['status'], ['ready', 'sent'], true)) update('quotations', ['status' => 'sent', 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
        redirect(wa_link((string)$q['cmobile'], quote_share_text($q)));
    }
    if (in_array($a, ['won', 'lost'], true) && in_array($q['status'], ['ready', 'sent', 'won', 'lost'], true)) {
        update('quotations', ['status' => $a, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
        flash($a === 'won' ? 'Marked as won 🎉' : 'Marked as lost.');
    }
    if ($a === 'follow') { $f = (string)input('follow_up_at'); update('quotations', ['follow_up_at' => $f ? date('Y-m-d H:i:s', strtotime($f)) : null], 'id = ?', [$id]); flash('Follow-up saved.'); }
    redirect('app/quotes/' . $id);
}
$q = quote_full($id);
$items = quote_items($id);
$title = $q['status'] === 'draft' ? 'Quotation' : 'Quotation ready';
$back = url('app/quotes');
require ROOT . '/views/staff/top.php';
?>
<div class="ab" style="padding-bottom:40px">
  <?php if ($q['status'] !== 'draft'): ?>
    <div class="c" style="margin:6px 0 16px"><div style="width:56px;height:56px;border-radius:50%;background:var(--greenbg);color:var(--green);display:flex;align-items:center;justify-content:center;margin:0 auto 8px"><span style="width:28px"><?= icon('check') ?></span></div>
      <b><?= e($q['number']) ?></b> · <?= inr($q['total']) ?><div class="xs muted"><?= status_badge($q['status']) ?></div></div>
  <?php endif ?>

  <div class="qi" style="background:#faf8f4">
    <div class="xs b gold" style="letter-spacing:.1em">QUOTATION · <?= e($q['number']) ?></div>
    <b><?= e($q['cname'] ?: 'Customer') ?></b><span class="small muted"><?= $q['ccity'] ? ' · ' . e($q['ccity']) : '' ?></span>
    <?php foreach ($items as $i): ?>
      <div class="row sb small" style="padding:6px 0;border-bottom:1px solid #eee6d8"><span class="grow"><?= e($i['name']) ?><span class="xs muted"> · <?= e(item_qty_label($i)) ?> @ <?= money($i['rate']) ?></span></span><b class="nowrap"><?= money($i['amount']) ?></b></div>
    <?php endforeach ?>
    <div class="row sb" style="margin-top:8px"><span class="b">Total</span><b style="font-size:16px"><?= inr($q['total']) ?></b></div>
  </div>

  <?php if ($own && $q['status'] === 'draft'): ?>
    <a class="btn dark block lg" href="<?= url('app/quotes/' . $id . '?resume=1') ?>">Continue editing</a>
  <?php else: ?>
    <?php if ($own): ?><form method="post" target="_blank"><?= csrf_field() ?><input type="hidden" name="action" value="send"><button class="btn wa block lg" onclick="setTimeout(()=>location.reload(),1500)"><?= icon('wa') ?>Send on WhatsApp</button></form><?php endif ?>
    <div class="row" style="margin-top:10px"><a class="btn grow" target="_blank" href="<?= url('quotation/' . $q['share_token']) ?>"><?= icon('doc') ?>PDF</a><a class="btn grow" target="_blank" href="<?= url('quotation/' . $q['share_token'] . '?print=1') ?>"><?= icon('print') ?>Print</a></div>
    <?php if ($own): ?>
    <div class="sect">Status</div>
    <form method="post" class="row"><?= csrf_field() ?><button class="btn grow <?= $q['status'] === 'won' ? 'gold' : '' ?>" name="action" value="won">Won</button><button class="btn grow <?= $q['status'] === 'lost' ? 'red' : '' ?>" name="action" value="lost">Lost</button></form>
    <form method="post" class="row" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="action" value="follow"><input type="datetime-local" name="follow_up_at" value="<?= $q['follow_up_at'] ? date('Y-m-d\TH:i', strtotime($q['follow_up_at'])) : '' ?>"><button class="btn sm">Save follow-up</button></form>
    <a class="btn block" style="margin-top:10px" href="tel:+91<?= e($q['cmobile']) ?>"><?= icon('phone') ?>Call customer</a>
    <?php endif ?>
  <?php endif ?>
</div>
<?php require ROOT . '/views/staff/bottom.php';
