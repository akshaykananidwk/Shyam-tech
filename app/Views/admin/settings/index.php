<?php
/**
 * Admin — Settings.
 * @var array $settings Assoc key => value of all settings. Secret values are decrypted
 *                      but password fields are left blank on purpose.
 */
$settings = $settings ?? [];
$val = static fn(string $key, string $default = ''): string => (string) ($settings[$key] ?? $default);
?>
<form method="post" enctype="multipart/form-data" action="<?= e(base_url('/admin/settings')) ?>">
    <?= csrf_field() ?>

    <div class="card-box p-3 mb-3">
        <h2 class="h6 mb-3"><i class="bi bi-shop"></i> Store</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Site name</label>
                <input type="text" name="site_name" class="form-control" value="<?= e($val('site_name')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Tagline</label>
                <input type="text" name="site_tagline" class="form-control" value="<?= e($val('site_tagline')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Logo</label>
                <?php if (!empty($settings['logo'])): ?>
                    <div class="mb-2"><img src="<?= e(upload_url($settings['logo'])) ?>" alt="Logo" style="height:48px;border-radius:8px;"></div>
                <?php endif; ?>
                <input type="file" name="logo" class="form-control" accept="image/*">
            </div>
            <div class="col-md-6">
                <label class="form-label">Favicon</label>
                <input type="file" name="favicon" class="form-control" accept="image/*">
            </div>
            <div class="col-md-6">
                <label class="form-label">Contact email</label>
                <input type="email" name="contact_email" class="form-control" value="<?= e($val('contact_email')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Contact phone</label>
                <input type="text" name="contact_phone" class="form-control" value="<?= e($val('contact_phone')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">WhatsApp number</label>
                <input type="text" name="whatsapp_number" class="form-control" value="<?= e($val('whatsapp_number')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="<?= e($val('address')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Facebook URL</label>
                <input type="url" name="facebook_url" class="form-control" value="<?= e($val('facebook_url')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Instagram URL</label>
                <input type="url" name="instagram_url" class="form-control" value="<?= e($val('instagram_url')) ?>">
            </div>
        </div>
    </div>

    <div class="card-box p-3 mb-3">
        <h2 class="h6 mb-3"><i class="bi bi-translate"></i> Localization &amp; Tax</h2>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Currency symbol</label>
                <input type="text" name="currency_symbol" class="form-control" value="<?= e($val('currency_symbol')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Currency code</label>
                <input type="text" name="currency_code" class="form-control" value="<?= e($val('currency_code')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">GST number</label>
                <input type="text" name="gst_number" class="form-control" value="<?= e($val('gst_number')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Default tax %</label>
                <input type="number" step="0.01" name="default_tax_percent" class="form-control" value="<?= e($val('default_tax_percent')) ?>">
            </div>
        </div>
    </div>

    <div class="card-box p-3 mb-3">
        <h2 class="h6 mb-3"><i class="bi bi-truck"></i> Shipping</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Flat rate</label>
                <input type="number" step="0.01" name="shipping_flat_rate" class="form-control" value="<?= e($val('shipping_flat_rate')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Free shipping minimum</label>
                <input type="number" step="0.01" name="free_shipping_min" class="form-control" value="<?= e($val('free_shipping_min')) ?>">
            </div>
        </div>
    </div>

    <div class="card-box p-3 mb-3">
        <h2 class="h6 mb-3"><i class="bi bi-credit-card"></i> Payments</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="codEnabled" name="cod_enabled" value="1" <?= !empty($settings['cod_enabled']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="codEnabled">Cash on delivery enabled</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="razorpayEnabled" name="razorpay_enabled" value="1" <?= !empty($settings['razorpay_enabled']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="razorpayEnabled">Razorpay enabled</label>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Razorpay key ID</label>
                <input type="text" name="razorpay_key_id" class="form-control" value="<?= e($val('razorpay_key_id')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Razorpay key secret</label>
                <input type="password" name="razorpay_key_secret" class="form-control" value="" placeholder="leave blank to keep current" autocomplete="new-password">
            </div>
        </div>
    </div>

    <div class="card-box p-3 mb-3">
        <h2 class="h6 mb-3"><i class="bi bi-envelope"></i> SMTP Email</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">SMTP host</label>
                <input type="text" name="smtp_host" class="form-control" value="<?= e($val('smtp_host')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">SMTP port</label>
                <input type="number" name="smtp_port" class="form-control" value="<?= e($val('smtp_port')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">SMTP user</label>
                <input type="text" name="smtp_user" class="form-control" value="<?= e($val('smtp_user')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">SMTP password</label>
                <input type="password" name="smtp_pass" class="form-control" value="" placeholder="leave blank to keep current" autocomplete="new-password">
            </div>
            <div class="col-md-6">
                <label class="form-label">SMTP security</label>
                <select name="smtp_secure" class="form-select">
                    <?php $sec = $val('smtp_secure', 'tls'); ?>
                    <option value="tls" <?= $sec === 'tls' ? 'selected' : '' ?>>TLS</option>
                    <option value="ssl" <?= $sec === 'ssl' ? 'selected' : '' ?>>SSL</option>
                    <option value="none" <?= $sec === 'none' ? 'selected' : '' ?>>None</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Mail from email</label>
                <input type="email" name="mail_from_email" class="form-control" value="<?= e($val('mail_from_email')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Mail from name</label>
                <input type="text" name="mail_from_name" class="form-control" value="<?= e($val('mail_from_name')) ?>">
            </div>
        </div>
    </div>

    <div class="card-box p-3 mb-3">
        <h2 class="h6 mb-3"><i class="bi bi-cone-striped"></i> Maintenance</h2>
        <div class="mb-2">
            <label class="form-label">Maintenance message</label>
            <textarea name="maintenance_message" class="form-control" rows="3"><?= e($val('maintenance_message')) ?></textarea>
        </div>
    </div>

    <div class="mb-4">
        <button type="submit" class="btn btn-primary" style="background:#4361ee;border-color:#4361ee;"><i class="bi bi-save"></i> Save Settings</button>
    </div>
</form>
