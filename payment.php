<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/uploads.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/payments.php';

$currentUser = require_login();
$currentInitials = user_initials($currentUser['name']);
$pdo = db();

$courseId = (int) ($_GET['course_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
$stmt->execute([$courseId]);
$course = $stmt->fetch();
if (!$course || $course['status'] !== 'published' || (float) $course['price'] <= 0) {
    header('Location: courses.php');
    exit;
}
if (is_admin_role($currentUser['role']) || is_enrolled($currentUser['id'], $courseId)) {
    header('Location: course-overview.php?id=' . $courseId);
    exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check_form()) {
        $error = 'Session expirée. Merci de réessayer.';
    } else {
        $pending = $pdo->prepare('SELECT 1 FROM payments WHERE user_id = ? AND course_id = ? AND status = "pending"');
        $pending->execute([$currentUser['id'], $courseId]);
        if ($pending->fetchColumn()) {
            $error = 'Un paiement est déjà en attente de vérification pour ce cours.';
        } elseif (empty($_FILES['proof']) || $_FILES['proof']['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'Merci de joindre une preuve de virement (capture d\'écran ou PDF).';
        } else {
            $upload = handle_secure_upload($_FILES['proof'], $courseId, 'payment_proof');
            if (!$upload['ok']) {
                $error = $upload['error'];
            } else {
                $reference = trim($_POST['reference'] ?? '');
                $transferDate = trim($_POST['transfer_date'] ?? '') ?: null;
                $note = trim($_POST['note'] ?? '');

                $ins = $pdo->prepare(
                    'INSERT INTO payments (user_id, course_id, amount, reference, transfer_date, note, proof_file_path, proof_original_name, status)
                     VALUES (?,?,?,?,?,?,?,?,"pending")'
                );
                $ins->execute([
                    $currentUser['id'], $courseId, $course['price'],
                    $reference !== '' ? $reference : null, $transferDate, $note !== '' ? $note : null,
                    $upload['path'], $upload['original_name'],
                ]);

                $adminId = admin_user_id();
                if ($adminId) {
                    create_notification($adminId, 'payment_submitted', "Nouveau paiement à vérifier de {$currentUser['name']}.", 'admin.php');
                }
                app_log('payment_submitted', ['course_id' => $courseId, 'user_id' => $currentUser['id']]);

                $success = true;
            }
        }
    }
}

$settingsStmt = $pdo->query('SELECT bank_name, account_holder, iban, account_number, instructions, reference_note, contact_email FROM payment_settings WHERE id = 1');
$settings = $settingsStmt->fetch() ?: [];

$latestStmt = $pdo->prepare('SELECT * FROM payments WHERE user_id = ? AND course_id = ? ORDER BY created_at DESC LIMIT 1');
$latestStmt->execute([$currentUser['id'], $courseId]);
$latest = $latestStmt->fetch();

$onlineProvider = active_online_provider();

// Returning from Stripe/PayPal after checkout. The redirect itself
// proves nothing — only the actual payment row (updated exclusively by
// the provider's webhook) reflects reality, so we just read it back.
$checkoutReturn = $_GET['checkout'] ?? '';
$checkoutPayment = null;
if ($checkoutReturn && !empty($_GET['payment_id'])) {
    $cp = $pdo->prepare('SELECT status, provider FROM payments WHERE id = ? AND user_id = ? AND course_id = ?');
    $cp->execute([(int) $_GET['payment_id'], $currentUser['id'], $courseId]);
    $checkoutPayment = $cp->fetch();
    // The webhook may have already confirmed it by the time the
    // browser gets here — if so, just go straight to the course.
    if ($checkoutPayment && $checkoutPayment['status'] === 'approved') {
        header('Location: course-overview.php?id=' . $courseId);
        exit;
    }
}

$activeNav = 'courses';
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<script>(function(){try{if(localStorage.getItem('lf_theme')==='light')document.documentElement.setAttribute('data-theme','light');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'><circle cx='24' cy='24' r='22' fill='%230a0d16' stroke='%23f2a93b' stroke-width='1.6'/><path d='M24 12 L38 17.5 L24 23 L10 17.5 Z' fill='%23f2a93b'/><path d='M17 19.5 L17 25.7 Q24 29.2 31 25.7 L31 19.5' stroke='%23ffc266' stroke-width='1.4' fill='none' stroke-linecap='round'/><circle cx='38' cy='17.5' r='1.4' fill='%23f2a93b'/><path d='M38 17.5 L38 24.2' stroke='%23f2a93b' stroke-width='1.4' stroke-linecap='round'/><path d='M12 33.6 Q24 29.8 36 33.6 L36 37 Q24 33.3 12 37 Z' fill='%23ffffff' fill-opacity='.92'/></svg>">
<meta name="csrf-token" content="<?= htmlspecialchars(csrf_token()) ?>">
<title>Paiement — <?= htmlspecialchars($course['title']) ?> — Nexas Académie</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .pay-shell{display:grid; grid-template-columns:1fr 1fr; gap:22px; align-items:start; max-width:920px;}
  .pay-row{display:flex; justify-content:space-between; font-size:13px; padding:8px 0; border-bottom:1px solid var(--line-soft);}
  .pay-row:last-child{border:none;}
  @media (max-width: 860px){ .pay-shell{grid-template-columns:1fr;} }
</style>
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/includes/student-nav.php'; ?>

  <div class="app-main">
    <div class="app-topbar">
      <a href="course-overview.php?id=<?= (int) $courseId ?>" class="back-link"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg><span>Retour au cours</span></a>
      <?php include __DIR__ . '/includes/notif-bell.php'; ?>
      <div class="user-chip"><div class="avatar"><?= htmlspecialchars($currentInitials) ?></div></div>
    </div>

    <div class="app-body">
      <h2 style="font-size:22px; margin-bottom:4px;">Paiement — <?= htmlspecialchars($course['title']) ?></h2>
      <p style="font-size:13.5px; margin-bottom:22px;">Montant : <strong><?= number_format((float) $course['price'], 2) ?> MAD</strong></p>

      <?php if ($checkoutPayment && $checkoutReturn === 'success' && $checkoutPayment['status'] === 'pending'): ?>
        <div class="card card-pad" style="max-width:600px;">
          <span class="badge badge-gold">Confirmation en cours</span>
          <p style="font-size:13.5px; margin:14px 0;">Nous confirmons votre paiement auprès de <?= htmlspecialchars($checkoutPayment['provider'] === 'stripe' ? 'Stripe' : 'PayPal') ?> — cela ne prend généralement que quelques secondes. Rechargez cette page dans un instant, ou attendez la notification de confirmation.</p>
          <a href="payment.php?course_id=<?= (int) $courseId ?>" class="btn btn-ghost btn-sm">Actualiser</a>
        </div>
      <?php elseif ($checkoutReturn === 'cancel'): ?>
        <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px; max-width:600px;">
          Paiement annulé. Vous pouvez réessayer ci-dessous.
        </div>
      <?php endif; ?>

      <?php if ($latest && $latest['status'] === 'pending' && $latest['provider'] === 'bank_transfer'): ?>
        <div class="card card-pad" style="max-width:600px;">
          <span class="badge badge-gold">En attente de vérification</span>
          <p style="font-size:13.5px; margin:14px 0;">Votre paiement a été soumis le <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($latest['created_at']))) ?> et sera vérifié par l'Admin/Mentor prochainement. Vous recevrez une notification dès qu'il sera traité.</p>
          <div class="pay-row"><span class="text-low">Référence</span><span><?= htmlspecialchars($latest['reference'] ?: '—') ?></span></div>
          <div class="pay-row"><span class="text-low">Date du virement</span><span><?= htmlspecialchars($latest['transfer_date'] ?: '—') ?></span></div>
        </div>
      <?php else: ?>

        <?php if ($success): ?>
          <div style="background:rgba(62,207,142,.12); border:1px solid rgba(62,207,142,.35); color:var(--green); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px; max-width:600px;">
            Votre paiement a été soumis. L'Admin/Mentor le vérifiera prochainement — vous serez inscrit(e) automatiquement dès son approbation.
          </div>
        <?php else: ?>

        <?php if ($latest && $latest['status'] === 'rejected'): ?>
          <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px; max-width:600px;">
            Votre précédent paiement a été refusé<?= $latest['admin_feedback'] ? ' : ' . htmlspecialchars($latest['admin_feedback']) : '.' ?> Vous pouvez soumettre un nouveau paiement ci-dessous.
          </div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div style="background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:18px; max-width:600px;">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <?php if ($onlineProvider): ?>
          <div class="card card-pad mb-24" style="max-width:600px;">
            <span class="eyebrow">Paiement en ligne (rapide)</span>
            <p style="font-size:13px; margin:10px 0 14px;">Payez immédiatement par <?= $onlineProvider === 'stripe' ? 'carte bancaire (Stripe)' : 'PayPal' ?> — l'inscription est activée automatiquement dès la confirmation du paiement.</p>
            <div id="onlinePayError" style="display:none; background:rgba(239,106,106,.12); border:1px solid rgba(239,106,106,.35); color:var(--red); border-radius:9px; padding:11px 14px; font-size:13px; margin-bottom:12px;"></div>
            <button type="button" class="btn btn-gold btn-block" id="onlinePayBtn"><?= $onlineProvider === 'stripe' ? 'Payer par carte' : 'Payer avec PayPal' ?></button>
          </div>
          <div class="auth-divider" style="max-width:600px; margin-bottom:22px;">ou par virement bancaire</div>
        <?php endif; ?>

        <div class="pay-shell">
          <div class="card card-pad">
            <span class="eyebrow">Coordonnées bancaires</span>
            <?php if (!$settings['iban'] && !$settings['bank_name']): ?>
              <p style="font-size:13px; margin-top:12px;">Les coordonnées de paiement ne sont pas encore configurées. Merci de contacter l'administration.</p>
            <?php else: ?>
              <div class="pay-row"><span class="text-low">Banque</span><span><?= htmlspecialchars($settings['bank_name'] ?: '—') ?></span></div>
              <div class="pay-row"><span class="text-low">Titulaire du compte</span><span><?= htmlspecialchars($settings['account_holder'] ?: '—') ?></span></div>
              <div class="pay-row"><span class="text-low">IBAN / RIB</span><span><?= htmlspecialchars($settings['iban'] ?: '—') ?></span></div>
              <?php if ($settings['account_number']): ?>
              <div class="pay-row"><span class="text-low">N° de compte</span><span><?= htmlspecialchars($settings['account_number']) ?></span></div>
              <?php endif; ?>
              <?php if ($settings['instructions']): ?>
                <p class="mt-16" style="font-size:13px; white-space:pre-wrap;"><?= htmlspecialchars($settings['instructions']) ?></p>
              <?php endif; ?>
              <?php if ($settings['reference_note']): ?>
                <p class="mt-8" style="font-size:12.5px; color:var(--text-low);">⚠️ <?= htmlspecialchars($settings['reference_note']) ?></p>
              <?php endif; ?>
              <?php if ($settings['contact_email']): ?>
                <p class="mt-16" style="font-size:12.5px;">Une question ? <a href="mailto:<?= htmlspecialchars($settings['contact_email']) ?>" class="text-gold"><?= htmlspecialchars($settings['contact_email']) ?></a></p>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <div class="card card-pad">
            <span class="eyebrow">Soumettre votre paiement</span>
            <form method="post" action="payment.php?course_id=<?= (int) $courseId ?>" enctype="multipart/form-data" class="mt-16">
              <?= csrf_field() ?>
              <div class="field"><label>Référence / numéro de virement</label><input type="text" name="reference" placeholder="Ex. VIR20260813-001"></div>
              <div class="field"><label>Date du virement</label><input type="date" name="transfer_date" max="<?= date('Y-m-d') ?>"></div>
              <div class="field"><label>Note (facultatif)</label><textarea name="note" rows="2"></textarea></div>
              <div class="field">
                <label>Preuve de virement (PDF ou image, 10 Mo max)</label>
                <input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
              </div>
              <button type="submit" class="btn btn-gold btn-block mt-16">Soumettre le paiement</button>
            </form>
          </div>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="js/capacitor-bridge.js"></script>
<script src="js/theme.js"></script>
<script src="js/main.js"></script>
<script src="js/notifications.js"></script>
<script>
document.getElementById('onlinePayBtn')?.addEventListener('click', async (e) => {
  const btn = e.target;
  const errBox = document.getElementById('onlinePayError');
  errBox.style.display = 'none';
  btn.disabled = true;
  btn.textContent = 'Redirection...';
  const fd = new FormData();
  fd.append('action', 'create_checkout');
  fd.append('course_id', <?= (int) $courseId ?>);
  try {
    const res = await fetch('api/payments.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok && data.redirect) {
      window.location.href = data.redirect;
      return;
    }
    errBox.textContent = data.error || 'Une erreur est survenue.';
    errBox.style.display = 'block';
  } catch (err) {
    errBox.textContent = 'Une erreur est survenue. Veuillez réessayer.';
    errBox.style.display = 'block';
  }
  btn.disabled = false;
  btn.textContent = '<?= $onlineProvider === 'stripe' ? 'Payer par carte' : 'Payer avec PayPal' ?>';
});
</script>
</body>
</html>
