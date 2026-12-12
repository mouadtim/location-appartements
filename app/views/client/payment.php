<?php

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7 col-xl-6">
        <section class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <a class="small text-decoration-none"
                   href="<?= BASE_URL ?>/index.php?page=my-reservations">
                    &larr; Retour à mes réservations
                </a>
                <h1 class="h3 fw-bold mt-3 mb-1">Finaliser le paiement</h1>
                <p class="text-muted mb-4">
                    La réservation a été confirmée par le propriétaire.
                </p>

                <div class="rounded-3 bg-light p-3 mb-4">
                    <h2 class="h5 fw-bold mb-1"><?= e($reservation['apartment_title']) ?></h2>
                    <p class="text-muted mb-2"><?= e($reservation['city']) ?></p>
                    <p class="mb-1">
                        <?= e(date('d/m/Y', strtotime($reservation['start_date']))) ?>
                        au <?= e(date('d/m/Y', strtotime($reservation['end_date']))) ?>
                    </p>
                    <p class="mb-0 fw-semibold">
                        Total du séjour : <?= number_format((float) $reservation['total_price'], 2, ',', ' ') ?> DH
                    </p>
                </div>

                <?php if ($paymentError !== null): ?>
                    <div class="alert alert-warning" role="alert"><?= e($paymentError) ?></div>
                <?php else: ?>
                    <p class="fw-semibold mb-1">Montant facturé : <?= e($chargedAmount) ?></p>
                    <p class="small text-muted mb-4">
                        Conversion appliquée côté serveur à partir du taux configuré.
                        Le prix du séjour reste affiché en DH.
                    </p>
                    <form id="stripe-payment-form"
                          data-intent-url="<?= e(BASE_URL) ?>/index.php?page=payment-intent"
                          data-return-url="<?= e($returnUrl) ?>"
                          data-reservation-id="<?= (int) $reservation['id'] ?>"
                          data-csrf-token="<?= e(generateCsrfToken()) ?>"
                          data-publishable-key="<?= e($stripeConfig['publishable_key']) ?>">
                        <div id="payment-element" class="mb-3"></div>
                        <div id="payment-message" class="small text-danger mb-3"
                             role="alert" aria-live="polite"></div>
                        <button id="submit-payment" class="btn btn-primary btn-lg w-100" type="submit" disabled>
                            <span id="submit-label">Chargement du paiement…</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php if ($paymentError === null): ?>
    <script src="https://js.stripe.com/v3/"></script>
    <script src="<?= e(BASE_URL) ?>/assets/js/payment.js"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
