<?php /** @var string $token @var string $email */ ?>
<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-md-5 mx-auto">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h4 fw-bold mb-1 text-center">Reset password</h1>
                        <p class="text-muted text-center mb-4">Choose a new password for your account.</p>

                        <form method="post" action="<?= e(base_url('/reset-password')) ?>" id="resetForm">
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <input type="hidden" name="email" value="<?= e($email) ?>">
                            <div class="mb-3">
                                <label for="email_display" class="form-label">Email address</label>
                                <input type="email" class="form-control" id="email_display" value="<?= e($email) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">New password</label>
                                <input type="password" class="form-control" id="password" name="password" required autocomplete="new-password">
                                <div class="form-text">Use at least 6 characters.</div>
                            </div>
                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label">Confirm password</label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                                <div class="form-text text-danger d-none" id="matchHint">Passwords do not match.</div>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg" id="resetSubmit">Update password</button>
                            </div>
                        </form>

                        <p class="text-center text-muted mt-4 mb-0">
                            <a href="<?= e(base_url('/login')) ?>" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to login
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var form = document.getElementById('resetForm');
    if (!form) { return; }
    var pw = document.getElementById('password');
    var cf = document.getElementById('password_confirmation');
    var hint = document.getElementById('matchHint');
    function check() {
        var mismatch = cf.value !== '' && pw.value !== cf.value;
        hint.classList.toggle('d-none', !mismatch);
        return !mismatch;
    }
    pw.addEventListener('input', check);
    cf.addEventListener('input', check);
    form.addEventListener('submit', function (ev) {
        if (!check()) {
            ev.preventDefault();
            cf.focus();
        }
    });
})();
</script>
