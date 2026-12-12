<?php

require_once __DIR__ . '/../layouts/header.php';
$isPaid = ($reservation['payment_status'] ?? null) === 'succeeded';
$isRefunded = ($reservation['payment_status'] ?? null) === 'refunded';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <section class="card border-0 shadow-sm text-center">
            <div class="card-body p-5">
                <div class="display-4 text-<?= $isPaid ? 'success' : ($isRefunded ? 'warning' : 'primary') ?> mb-3">
                    <i class="bi bi-<?= $isPaid ? 'check-circle-fill' : ($isRefunded ? 'arrow-counterclockwise' : 'hourglass-split') ?>"></i>
                </div>
                <h1 class="h3 fw-bold">
                    <?= $isPaid
                        ? 'Paiement confirmé'
                        : ($isRefunded ? 'Paiement remboursé' : 'Confirmation du paiement en cours') ?>
                </h1>
                <p id="payment-result-message" class="text-muted"
                   data-status-url="<?= e(BASE_URL) ?>/index.php?page=payment-status&amp;id=<?= (int) $reservation['id'] ?>">
                    <?= $isPaid
                        ? 'Votre réservation est payée. Un reçu a été envoyé par email.'
                        : ($isRefunded
                            ? 'La réservation a été annulée et le paiement a été remboursé.'
                            : 'Stripe traite encore la confirmation. Cette page se mettra à jour automatiquement.') ?>
                </p>
                <a class="btn btn-primary mt-2"
                   href="<?= BASE_URL ?>/index.php?page=my-reservations">Voir mes réservations</a>
            </div>
        </section>
    </div>
</div>

<?php if (!$isPaid && !$isRefunded): ?>
    <script>
    (function () {
        var message = document.getElementById('payment-result-message');
        var statusUrl = message.getAttribute('data-status-url');
        var attempts = 0;
        var timer = window.setInterval(function () {
            attempts += 1;
            fetch(statusUrl, { headers: { 'Accept': 'application/json' } })
                .then(function (response) {
                    if (!response.ok) { throw new Error('Impossible de vérifier le paiement.'); }
                    return response.json();
                })
                .then(function (data) {
                    if (data.status === 'succeeded') {
                        message.textContent = 'Votre réservation est payée. Un reçu a été envoyé par email.';
                        window.clearInterval(timer);
                    } else if (data.status === 'refunded') {
                        message.textContent = 'La réservation a été annulée et le paiement a été remboursé.';
                        window.clearInterval(timer);
                    }
                })
                .catch(function () {
                    window.clearInterval(timer);
                    message.textContent = 'Le statut du paiement sera actualisé dans vos réservations.';
                });
            if (attempts >= 8) { window.clearInterval(timer); }
        }, 2000);
    })();
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
