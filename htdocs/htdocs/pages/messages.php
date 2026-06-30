<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Messages';
$u   = currentUser();
$uid = $u['user_id'];
$pdo = db();

// Threads: group by the "other" user
$threads = $pdo->query("
    SELECT
        CASE WHEN m.sender_id=$uid THEN m.receiver_id ELSE m.sender_id END AS other_uid,
        MAX(m.message_id) AS last_mid,
        MAX(m.sent_at)    AS last_at,
        SUM(CASE WHEN m.receiver_id=$uid AND m.is_read=0 THEN 1 ELSE 0 END) AS unread_cnt
    FROM messages m
    WHERE m.sender_id=$uid OR m.receiver_id=$uid
    GROUP BY other_uid
    ORDER BY last_at DESC
")->fetchAll();

// Enrich with user info and last message preview
$enriched=[];
foreach ($threads as $th){
    $ou=$pdo->prepare('SELECT user_id,username,first_name,last_name FROM users WHERE user_id=?');
    $ou->execute([$th['other_uid']]); $ou=$ou->fetch();
    $lm=$pdo->prepare('SELECT body,listing_id,sent_at FROM messages WHERE message_id=?');
    $lm->execute([$th['last_mid']]); $lm=$lm->fetch();
    $enriched[]=['other'=>$ou,'last'=>$lm,'unread'=>$th['unread_cnt']];
}

// Active thread
$activeUid = (int)($_GET['with'] ?? 0);
$threadMessages=[];
$otherUser=null;
if ($activeUid){
    // Mark as read
    $pdo->prepare('UPDATE messages SET is_read=1 WHERE receiver_id=? AND sender_id=?')->execute([$uid,$activeUid]);
    $threadMessages=$pdo->query("
        SELECT m.*, us.username AS s_user FROM messages m
        JOIN users us ON m.sender_id=us.user_id
        WHERE (m.sender_id=$uid AND m.receiver_id=$activeUid)
           OR (m.sender_id=$activeUid AND m.receiver_id=$uid)
        ORDER BY m.sent_at ASC
    ")->fetchAll();
    $otherUser=$pdo->query("SELECT * FROM users WHERE user_id=$activeUid")->fetch();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:12px;">Inbox</p>
    <h1><em>Messages</em></h1>
  </div>
</div>

<section style="padding: calc(var(--nav-h, 72px)) 0 80px; padding-top: 0;">
  <div class="container" style="padding-top:44px;">
    <div style="display:grid; grid-template-columns:300px 1fr; gap:2px; background:var(--border-2); min-height:580px;">

      <!-- Thread list -->
      <div style="background:var(--surface); overflow-y:auto;">
        <div style="padding:16px 18px; border-bottom:1px solid var(--border-2); font-size:0.68rem; letter-spacing:0.2em; text-transform:uppercase; color:var(--text-lt);">Conversations</div>
        <?php if (empty($enriched)): ?>
          <div style="padding:32px 18px; text-align:center; color:var(--text-lt); font-size:0.8rem;">No conversations yet.</div>
        <?php endif; ?>
        <?php foreach ($enriched as $th): ?>
        <?php $isActive=$activeUid===$th['other']['user_id']; ?>
        <a href="?with=<?= $th['other']['user_id'] ?>"
           style="display:block; padding:14px 18px; border-bottom:1px solid var(--border-2);
                  background:<?= $isActive?'var(--gold-pale)':'var(--surface)' ?>;
                  transition:background var(--trans);"
           onmouseover="if(!<?= $isActive?'true':'false' ?>)this.style.background='var(--bg-3)'"
           onmouseout="this.style.background='<?= $isActive?'var(--gold-pale)':'var(--surface)' ?>'">
          <div style="display:flex; align-items:center; gap:10px;">
            <div style="width:34px;height:34px;border-radius:50%;background:var(--bg-3);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:0.72rem;font-weight:600;color:var(--gold);flex-shrink:0;">
              <?= strtoupper(substr($th['other']['first_name'],0,1).substr($th['other']['last_name'],0,1)) ?>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:0.8rem;font-weight:<?= $th['unread']>0?'700':'500' ?>;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                @<?= e($th['other']['username']) ?>
                <?php if ($th['unread']>0): ?>
                  <span style="background:var(--gold);color:var(--bg);font-size:0.56rem;font-weight:700;padding:1px 5px;border-radius:99px;margin-left:4px;"><?= $th['unread'] ?></span>
                <?php endif; ?>
              </div>
              <div style="font-size:0.68rem;color:var(--text-lt);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">
                <?= e(mb_strimwidth(strip_tags($th['last']['body']),0,40,'…')) ?>
              </div>
            </div>
            <div style="font-size:0.62rem;color:var(--text-lt);flex-shrink:0;"><?= timeAgo($th['last']['sent_at']) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Message thread / empty state -->
      <div style="background:var(--bg-2); display:flex; flex-direction:column;">
        <?php if ($activeUid && $otherUser): ?>
          <!-- Thread header -->
          <div style="padding:14px 20px; border-bottom:1px solid var(--border-2); display:flex; align-items:center; gap:12px;">
            <div style="width:34px;height:34px;border-radius:50%;background:var(--bg-3);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:0.72rem;font-weight:600;color:var(--gold);">
              <?= strtoupper(substr($otherUser['first_name'],0,1).substr($otherUser['last_name'],0,1)) ?>
            </div>
            <div>
              <div style="font-size:0.86rem;font-weight:600;">@<?= e($otherUser['username']) ?></div>
              <div style="font-size:0.7rem;color:var(--text-lt);"><?= e($otherUser['first_name'].' '.$otherUser['last_name']) ?></div>
            </div>
            <a href="<?= SITE_URL ?>/pages/seller.php?id=<?= $otherUser['user_id'] ?>" class="btn btn-ghost btn-sm" style="margin-left:auto;">View Profile</a>
          </div>

          <!-- Messages -->
          <div style="flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:12px; max-height:420px;" id="messageThread">
            <?php foreach ($threadMessages as $msg): ?>
            <?php $isMe=$msg['sender_id']===$uid; ?>
            <div style="display:flex; justify-content:<?= $isMe?'flex-end':'flex-start' ?>;">
              <div style="max-width:72%; padding:12px 16px; border:1px solid var(--border-2);
                          background:<?= $isMe?'rgba(201,168,76,0.1)':'var(--surface)' ?>;
                          border-color:<?= $isMe?'rgba(201,168,76,0.25)':'var(--border-2)' ?>;">
                <div style="font-size:0.8rem; color:var(--text); line-height:1.65; white-space:pre-wrap;"><?= e($msg['body']) ?></div>
                <div style="font-size:0.62rem; color:var(--text-lt); margin-top:6px; text-align:<?= $isMe?'right':'left' ?>;">
                  <?= $isMe?'You':'@'.e($msg['s_user']) ?> &middot; <?= timeAgo($msg['sent_at']) ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($threadMessages)): ?>
              <div style="text-align:center;color:var(--text-lt);font-size:0.8rem;padding:32px;">No messages in this conversation yet.</div>
            <?php endif; ?>
          </div>

          <!-- Reply form -->
          <div style="padding:16px 20px; border-top:1px solid var(--border-2);">
            <form id="replyForm">
              <?= csrfField() ?>
              <input type="hidden" name="receiver_id" value="<?= $activeUid ?>">
              <div style="display:flex; gap:10px; align-items:flex-end;">
                <textarea name="body" class="form-control" rows="2"
                          placeholder="Type a message&hellip;"
                          style="flex:1; resize:none; font-size:0.84rem;" required minlength="2"></textarea>
                <button type="submit" class="btn btn-gold" style="padding:12px 20px; align-self:flex-end;">Send</button>
              </div>
            </form>
          </div>

        <?php else: ?>
          <div style="flex:1; display:flex; align-items:center; justify-content:center; color:var(--text-lt); font-size:0.82rem; text-align:center; padding:40px;">
            <?php if (empty($enriched)): ?>
              <div>
                <p style="margin-bottom:16px;">No messages yet.</p>
                <a href="<?= SITE_URL ?>/pages/browse.php" class="btn btn-gold btn-sm">Browse listings to contact sellers</a>
              </div>
            <?php else: ?>
              Select a conversation from the left.
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</section>

<?php
$extraScripts = <<<JS
<script>
const thread = document.getElementById('messageThread');
if (thread) thread.scrollTop = thread.scrollHeight;

(function () {
  let _sending = false;

  \$('#replyForm').off('submit').on('submit', function (e) {
    e.preventDefault();
    e.stopImmediatePropagation();
    if (_sending) return;
    _sending = true;

    const \$f   = \$(this);
    const \$btn = \$f.find('[type=submit]').prop('disabled', true).text('Sending\u2026');

    \$.post(ED.baseUrl + '/api/messages/send.php', \$f.serialize())
      .done(function (r) {
        if (r.status === 'success') {
          location.reload();
        } else {
          toast(r.message || 'Could not send message.', 'error');
          _sending = false;
          \$btn.prop('disabled', false).text('Send');
        }
      })
      .fail(function () {
        toast('Send failed \u2014 please try again.', 'error');
        _sending = false;
        \$btn.prop('disabled', false).text('Send');
      });
  });
})();
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>


