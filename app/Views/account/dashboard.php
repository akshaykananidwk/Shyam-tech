<?php /** @var array $user @var array $orders */ ?>
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-person-circle fs-2 text-secondary me-2"></i>
                            <div>
                                <div class="fw-semibold"><?= e($user['name'] ?? '') ?></div>
                                <div class="small text-muted"><?= e($user['email'] ?? '') ?></div>
                            </div>
                        </div>
                        <div class="list-group list-group-flush account-nav">
                            <a class="list-group-item list-group-item-action active" href="<?= e(base_url('/account')) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                            <a class="list-group-item list-group-item-action" href="<?= e(base_url('/account/orders')) ?>"><i class="bi bi-bag me-2"></i>My Orders</a>
                            <a class="list-group-item list-group-item-action" href="<?= e(base_url('/account/addresses')) ?>"><i class="bi bi-geo-alt me-2"></i>Addresses</a>
                            <a class="list-group-item list-group-item-action" href="<?= e(base_url('/wishlist')) ?>"><i class="bi bi-heart me-2"></i>Wishlist</a>
                            <form method="post" action="<?= e(base_url('/logout')) ?>" class="list-group-item p-0 border-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-link text-danger text-decoration-none w-100 text-start px-3 py-2"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                <h1 class="h4 fw-bold mb-4">Hello, <?= e($user['name'] ?? 'there') ?> 👋</h1>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Profile details</h2>
                        <form method="post" action="<?= e(base_url('/account/profile')) ?>">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Full name</label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?= e(old('name', $user['name'] ?? '')) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="<?= e(old('phone', $user['phone'] ?? '')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email address</label>
                                    <input type="email" class="form-control" id="email" value="<?= e($user['email'] ?? '') ?>" readonly>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save changes</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="h6 fw-bold mb-0">Recent orders</h2>
                            <a href="<?= e(base_url('/account/orders')) ?>" class="small text-decoration-none">View all</a>
                        </div>
                        <?php if (empty($orders)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-bag fs-1 d-block mb-2"></i>
                                You haven't placed any orders yet.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Payment</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $o): ?>
                                            <?php
                                            $status = strtolower((string) ($o['status'] ?? ''));
                                            $statusClass = in_array($status, ['delivered', 'completed'], true) ? 'success'
                                                : ($status === 'cancelled' ? 'danger'
                                                : (in_array($status, ['shipped', 'processing'], true) ? 'info' : 'secondary'));
                                            $pay = strtolower((string) ($o['payment_status'] ?? ''));
                                            $payClass = $pay === 'paid' ? 'success' : ($pay === 'failed' ? 'danger' : 'warning');
                                            ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= e(base_url('/account/orders/' . $o['order_number'])) ?>" class="text-decoration-none fw-semibold">
                                                        #<?= e($o['order_number']) ?>
                                                    </a>
                                                </td>
                                                <td class="small text-muted"><?= e(date('d M Y', strtotime((string) ($o['created_at'] ?? 'now')))) ?></td>
                                                <td><span class="badge bg-<?= e($statusClass) ?>"><?= e(ucfirst($status ?: 'pending')) ?></span></td>
                                                <td><span class="badge bg-<?= e($payClass) ?>"><?= e(ucfirst($pay ?: 'pending')) ?></span></td>
                                                <td class="text-end fw-semibold"><?= e(money($o['grand_total'] ?? 0)) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
