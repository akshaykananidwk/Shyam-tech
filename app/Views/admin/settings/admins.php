<?php
/**
 * Admin — Admin users.
 * @var array $admins Rows: id,name,email,role,is_active,last_login_at
 * @var array $roles  Assoc role_key => Label
 */
$roles = $roles ?? [];
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-box p-3">
            <h2 class="h6 mb-3"><i class="bi bi-shield-lock"></i> Add admin user</h2>
            <form method="post" action="<?= e(base_url('/admin/admins/store')) ?>">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="<?= e(old('name')) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e(old('email')) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <?php foreach ($roles as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= old('role') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;">Add admin</button>
            </form>
            <p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle"></i> Only a Super Admin can manage admin users.</p>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-box p-3">
            <h2 class="h6 mb-3">Admin users</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Last login</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($admins)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No admin users.</td></tr>
                        <?php else: foreach ($admins as $a): ?>
                            <tr>
                                <td><strong><?= e($a['name']) ?></strong></td>
                                <td><?= e($a['email']) ?></td>
                                <td><span class="badge-status badge bg-info text-dark"><?= e($roles[$a['role']] ?? $a['role']) ?></span></td>
                                <td class="small text-muted"><?= e($a['last_login_at'] ? substr((string) $a['last_login_at'], 0, 16) : 'Never') ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= e(base_url('/admin/admins/' . $a['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this admin user?');">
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
