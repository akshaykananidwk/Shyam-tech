<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-md-5 mx-auto">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h4 fw-bold mb-1 text-center">Forgot password?</h1>
                        <p class="text-muted text-center mb-4">Enter your email and we'll send you a reset link.</p>

                        <form method="post" action="<?= e(base_url('/forgot-password')) ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="email">
                                </div>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">Send reset link</button>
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
