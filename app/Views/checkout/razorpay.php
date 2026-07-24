<?php
/**
 * Razorpay payment page (inner content, loads external checkout script).
 * @var array $order
 * @var string $razorpayKey
 * @var string $razorpayOrderId
 * @var int $amount
 */
$siteName = (string) setting('site_name', 'S.M.');
$orderNumber = (string) ($order['order_number'] ?? '');
?>
<section class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card text-center">
                <div class="card-body p-5">
                    <i class="bi bi-credit-card-2-front display-4 text-primary"></i>
                    <h2 class="mt-3">Complete Your Payment</h2>
                    <p class="text-muted">Order <strong><?= e($orderNumber) ?></strong></p>
                    <p class="h4"><?= e(money($order['grand_total'] ?? 0)) ?></p>
                    <button type="button" class="btn btn-primary btn-lg mt-3" id="rzpPayNow"><i class="bi bi-lock"></i> Pay Now</button>
                    <p class="small text-muted mt-3">Do not refresh or close this page while payment is processing.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
    var options = {
        key: <?= json_encode((string) $razorpayKey) ?>,
        order_id: <?= json_encode((string) $razorpayOrderId) ?>,
        amount: <?= (int) $amount ?>,
        currency: 'INR',
        name: <?= json_encode($siteName) ?>,
        description: 'Order ' + <?= json_encode($orderNumber) ?>,
        prefill: {
            name: <?= json_encode((string) ($order['customer_name'] ?? '')) ?>,
            email: <?= json_encode((string) ($order['customer_email'] ?? '')) ?>,
            contact: <?= json_encode((string) ($order['customer_phone'] ?? '')) ?>
        },
        handler: function (response) {
            var fd = new FormData();
            fd.append('razorpay_order_id', response.razorpay_order_id);
            fd.append('razorpay_payment_id', response.razorpay_payment_id);
            fd.append('razorpay_signature', response.razorpay_signature);
            fd.append('order_number', <?= json_encode($orderNumber) ?>);
            SM.api(<?= json_encode(base_url('/checkout/razorpay/verify')) ?>, fd).then(function (res) {
                if (res && res.ok) {
                    window.location = res.redirect;
                } else {
                    smToast((res && res.message) || 'Payment verification failed.', false);
                }
            }).catch(function () { smToast('Verification error. Please contact support.', false); });
        }
    };

    function openCheckout() {
        if (typeof Razorpay === 'undefined') { smToast('Payment gateway failed to load.', false); return; }
        var rzp = new Razorpay(options);
        rzp.open();
    }

    var btn = document.getElementById('rzpPayNow');
    if (btn) { btn.addEventListener('click', openCheckout); }
    window.addEventListener('load', openCheckout);
})();
</script>
