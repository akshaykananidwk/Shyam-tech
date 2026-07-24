<?php /** @var array $addresses */ ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h1 class="h4 fw-bold mb-0">My Addresses</h1>
            <a href="<?= e(base_url('/account')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Account</a>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <?php if (empty($addresses)): ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center text-muted py-5">
                            <i class="bi bi-geo-alt fs-1 d-block mb-2"></i>
                            You haven't saved any addresses yet.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($addresses as $a): ?>
                            <div class="col-md-6">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-semibold"><?= e($a['label'] ?? 'Address') ?></span>
                                            <?php if (!empty($a['is_default'])): ?>
                                                <span class="badge bg-success">Default</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted">
                                            <div class="fw-semibold text-body"><?= e($a['full_name'] ?? '') ?></div>
                                            <div><?= e($a['line1'] ?? '') ?></div>
                                            <?php if (!empty($a['line2'])): ?><div><?= e($a['line2']) ?></div><?php endif; ?>
                                            <div><?= e($a['city'] ?? '') ?>, <?= e($a['state'] ?? '') ?> <?= e($a['pincode'] ?? '') ?></div>
                                            <div><?= e($a['country'] ?? '') ?></div>
                                            <div class="mt-1"><i class="bi bi-telephone me-1"></i><?= e($a['phone'] ?? '') ?></div>
                                        </div>
                                        <form method="post" action="<?= e(base_url('/account/addresses/delete')) ?>" class="mt-3" onsubmit="return confirm('Delete this address?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= e($a['id'] ?? '') ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Add a new address</h2>
                        <form method="post" action="<?= e(base_url('/account/addresses')) ?>">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="label" class="form-label">Label</label>
                                    <input type="text" class="form-control" id="label" name="label" value="<?= e(old('label')) ?>" placeholder="Home, Office…">
                                </div>
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label">Full name</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e(old('full_name')) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="<?= e(old('phone')) ?>" required>
                                </div>
                                <div class="col-12">
                                    <label for="line1" class="form-label">Address line 1</label>
                                    <input type="text" class="form-control" id="line1" name="line1" value="<?= e(old('line1')) ?>" required>
                                </div>
                                <div class="col-12">
                                    <label for="line2" class="form-label">Address line 2</label>
                                    <input type="text" class="form-control" id="line2" name="line2" value="<?= e(old('line2')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="city" class="form-label">City</label>
                                    <input type="text" class="form-control" id="city" name="city" value="<?= e(old('city')) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="state" class="form-label">State</label>
                                    <input type="text" class="form-control" id="state" name="state" value="<?= e(old('state')) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="pincode" class="form-label">Pincode</label>
                                    <input type="text" class="form-control" id="pincode" name="pincode" value="<?= e(old('pincode')) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="country" class="form-label">Country</label>
                                    <input type="text" class="form-control" id="country" name="country" value="<?= e(old('country', 'India')) ?>" required>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_default" name="is_default" value="1">
                                        <label class="form-check-label" for="is_default">Set as default address</label>
                                    </div>
                                </div>
                            </div>
                            <div class="d-grid mt-3">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save address</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
