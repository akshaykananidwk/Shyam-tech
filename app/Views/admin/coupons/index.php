<?php
/**
 * Admin — Coupons.
 * @var array $coupons Rows: id,code,type,value,min_order,max_discount,usage_limit,used_count,starts_at,expires_at,is_active
 */
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-box p-3">
            <h2 class="h6 mb-3"><i class="bi bi-ticket-perforated"></i> Add coupon</h2>
            <form method="post" action="<?= e(base_url('/admin/coupons/store')) ?>">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label">Code</label>
                    <input type="text" name="code" class="form-control" value="<?= e(old('code')) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="percent" <?= old('type') === 'fixed' ? '' : 'selected' ?>>Percent (%)</option>
                        <option value="fixed" <?= old('type') === 'fixed' ? 'selected' : '' ?>>Fixed amount</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Value</label>
                    <input type="number" step="0.01" name="value" class="form-control" value="<?= e(old('value')) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Minimum order</label>
                    <input type="number" step="0.01" name="min_order" class="form-control" value="<?= e(old('min_order', '0')) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Max discount</label>
                    <input type="number" step="0.01" name="max_discount" class="form-control" value="<?= e(old('max_discount')) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Usage limit <span class="text-muted small">(0 = unlimited)</span></label>
                    <input type="number" name="usage_limit" class="form-control" value="<?= e(old('usage_limit', '0')) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Starts at</label>
                    <input type="date" name="starts_at" class="form-control" value="<?= e(old('starts_at')) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Expires at</label>
                    <input type="date" name="expires_at" class="form-control" value="<?= e(old('expires_at')) ?>">
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="couponActive" name="is_active" value="1" checked>
                    <label class="form-check-label" for="couponActive">Active</label>
                </div>
                <button type="submit" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;">Add coupon</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-box p-3">
            <h2 class="h6 mb-3">Existing coupons</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Discount</th>
                            <th>Min order</th>
                            <th>Usage</th>
                            <th>Window</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($coupons)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No coupons yet.</td></tr>
                        <?php else: foreach ($coupons as $c): ?>
                            <tr>
                                <td><strong><?= e($c['code']) ?></strong></td>
                                <td>
                                    <?php if (($c['type'] ?? '') === 'percent'): ?>
                                        <?= e((string) $c['value']) ?>%
                                    <?php else: ?>
                                        <?= e(money($c['value'])) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(money($c['min_order'] ?? 0)) ?></td>
                                <td>
                                    <?= e((string) ($c['used_count'] ?? 0)) ?>
                                    / <?= ((int) ($c['usage_limit'] ?? 0)) === 0 ? '∞' : e((string) $c['usage_limit']) ?>
                                </td>
                                <td class="small text-muted">
                                    <?= e($c['starts_at'] ? substr((string) $c['starts_at'], 0, 10) : '—') ?>
                                    → <?= e($c['expires_at'] ? substr((string) $c['expires_at'], 0, 10) : '—') ?>
                                </td>
                                <td>
                                    <?php if (!empty($c['is_active'])): ?>
                                        <span class="badge-status badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge-status badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="post" action="<?= e(base_url('/admin/coupons/' . $c['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this coupon?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
