<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-md-5 mx-auto">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h4 fw-bold mb-1 text-center">Create your account</h1>
                        <p class="text-muted text-center mb-4">Join S.M. and start shopping</p>

                        <form method="post" action="<?= e(base_url('/register')) ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="name" class="form-label">Full name</label>
                                <input type="text" class="form-control" id="name" name="name" value="<?= e(old('name')) ?>" required autofocus autocomplete="name">
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email">
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required autocomplete="new-password">
                                <div class="form-text">Use at least 6 characters.</div>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">Create account</button>
                            </div>
                        </form>

                        <div class="text-center mt-3">
                            <button class="btn btn-link btn-sm text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#otpBox" aria-expanded="false" aria-controls="otpBox">
                                <i class="bi bi-shield-check"></i> Have an OTP? Verify email
                            </button>
                        </div>
                        <div class="collapse" id="otpBox">
                            <div class="alert alert-info small mb-3">
                                After registering, we email you a one-time password (OTP). Enter it below to verify your account.
                            </div>
                            <form id="otpForm" onsubmit="return false;">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="otpInput" name="otp" inputmode="numeric" placeholder="Enter OTP" autocomplete="one-time-code">
                                    <button type="submit" class="btn btn-outline-primary" id="otpVerifyBtn">Verify</button>
                                </div>
                                <div class="small mt-2" id="otpResult"></div>
                            </form>
                        </div>

                        <p class="text-center text-muted mt-4 mb-0">
                            Already have an account?
                            <a href="<?= e(base_url('/login')) ?>" class="text-decoration-none fw-semibold">Login</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var form = document.getElementById('otpForm');
    if (!form) { return; }
    var token = document.querySelector('meta[name="csrf-token"]');
    form.addEventListener('submit', function () {
        var otp = document.getElementById('otpInput').value.trim();
        var result = document.getElementById('otpResult');
        var btn = document.getElementById('otpVerifyBtn');
        if (!otp) { result.className = 'small mt-2 text-danger'; result.textContent = 'Please enter the OTP.'; return; }
        btn.disabled = true;
        fetch('<?= e(base_url('/otp/verify')) ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': token ? token.getAttribute('content') : ''
            },
            body: 'otp=' + encodeURIComponent(otp)
        }).then(function (r) { return r.json().catch(function () { return {}; }); })
          .then(function (data) {
              result.className = 'small mt-2 ' + (data && data.success ? 'text-success' : 'text-danger');
              result.textContent = (data && data.message) ? data.message : (data && data.success ? 'Verified!' : 'Verification failed.');
          })
          .catch(function () {
              result.className = 'small mt-2 text-danger';
              result.textContent = 'Something went wrong. Please try again.';
          })
          .finally(function () { btn.disabled = false; });
    });
})();
</script>
