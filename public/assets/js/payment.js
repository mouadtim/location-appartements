(function () {
    var form = document.getElementById('stripe-payment-form');
    if (!form) { return; }

    var button = document.getElementById('submit-payment');
    var label = document.getElementById('submit-label');
    var message = document.getElementById('payment-message');
    if (typeof Stripe !== 'function') {
        message.textContent = 'Le formulaire de paiement Stripe n’a pas pu être chargé.';
        label.textContent = 'Paiement indisponible';
        return;
    }

    var stripe = Stripe(form.dataset.publishableKey);
    var elements;

    fetch(form.dataset.intentUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': form.dataset.csrfToken
        },
        body: JSON.stringify({ reservation_id: form.dataset.reservationId })
    })
        .then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error(data.error || 'Impossible de préparer le paiement.');
                }
                return data;
            });
        })
        .then(function (data) {
            if (!data.clientSecret) {
                throw new Error('Stripe n’a pas retourné de clé de paiement.');
            }
            elements = stripe.elements({ clientSecret: data.clientSecret });
            elements.create('payment').mount('#payment-element');
            button.disabled = false;
            label.textContent = 'Payer maintenant';
        })
        .catch(function (error) {
            message.textContent = error.message || 'Le paiement est momentanément indisponible.';
            label.textContent = 'Paiement indisponible';
        });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!elements) { return; }
        button.disabled = true;
        label.textContent = 'Traitement…';
        message.textContent = '';

        try {
            var result = await stripe.confirmPayment({
                elements: elements,
                confirmParams: { return_url: form.dataset.returnUrl }
            });

            if (result.error) {
                message.textContent = result.error.message;
                button.disabled = false;
                label.textContent = 'Payer maintenant';
            }
        } catch (error) {
            message.textContent = error.message || 'Le paiement n’a pas pu être confirmé.';
            button.disabled = false;
            label.textContent = 'Payer maintenant';
        }
    });
})();
