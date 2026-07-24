<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-md-5 mx-auto">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h4 fw-bold mb-1 text-center">Welcome back</h1>
                        <p class="text-muted text-center mb-4">Login to your account</p>

                        <form method="post" action="<?= e(base_url('/login')) ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="email">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="<?= e(base_url('/forgot-password')) ?>" class="small text-decoration-none">Forgot password?</a>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">Login</button>
                            </div>
                        </form>

                        <p class="text-center text-muted mt-4 mb-0">
                            Don't have an account?
                            <a href="<?= e(base_url('/register')) ?>" class="text-decoration-none fw-semibold">Create account</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
