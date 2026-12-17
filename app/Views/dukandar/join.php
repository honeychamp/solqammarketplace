<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<div class="mp-page">
    <div class="container py-4 py-lg-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="mp-kicker">Merchant Program</div>
                <h1 class="fw-black mb-2">Join as a Merchant</h1>
                <p class="text-secondary mb-4">A new shop starts as <strong>Solqam Merchant</strong> and gives customers <strong>5%</strong> of the bill. That stays fixed until Solqam Admin changes it. After approval you can apply for Silver Solqam Merchant, Gold Solqam Merchant, Diamond Solqam Merchant, or Platinum Solqam Merchant. Admin confirms on WhatsApp, then sets the category and a benefit from 2% to 5%. Customer benefit shows <strong>pending</strong> on scan. Your reward is <strong>10% of that benefit pool only</strong>. No free trial.</p>
                <?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger rounded-4"><?= session()->getFlashdata('error') ?></div><?php endif; ?>
                <?php if (session()->getFlashdata('success')): ?><div class="alert alert-success rounded-4"><?= session()->getFlashdata('success') ?></div><?php endif; ?>
                <form method="post" enctype="multipart/form-data" class="mp-panel p-3 p-md-4">
                    <?= csrf_field() ?>
                    <div class="alert alert-light border rounded-4 mb-4">
                        <strong>Solqam Merchant · 5% benefit.</strong> This is fixed at registration. You cannot pick another category or a lower percent here.
                    </div>
                    <h5 class="fw-bold mb-3">Shop details</h5>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-semibold">Owner name <span class="text-danger">*</span></label><input class="form-control" name="owner_name" value="<?= esc(old('owner_name', session()->get('user.name') ?? '')) ?>" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Shop name <span class="text-danger">*</span></label><input class="form-control" name="shop_name" value="<?= esc(old('shop_name')) ?>" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Phone</label><input class="form-control" name="phone" value="<?= esc(old('phone', account_phone_input(session()->get('user.phone')))) ?>" placeholder="03XXXXXXXXX"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input class="form-control" name="email" type="email" value="<?= esc(old('email', session()->get('user.email') ?? '')) ?>"></div>
                        <div class="col-12">
                            <?= view('partials/geo_division_city', [
                                'prefix'         => 'join',
                                'keepDiv'        => old('division_code'),
                                'keepCity'       => old('city_code'),
                                'divisions'      => $divisions ?? [],
                                'cardType'       => 'M',
                                'categorySelect' => 'join_category',
                            ]) ?>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Area</label><input class="form-control" name="area" id="join_area" value="<?= esc(old('area')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">WhatsApp (11 digits)</label><input class="form-control font-monospace" type="tel" name="whatsapp" value="<?= esc(old('whatsapp')) ?>" placeholder="03XXXXXXXXX" maxlength="11" inputmode="numeric" pattern="[0-9]{11}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Opening hours</label><input class="form-control" name="opening_hours" value="<?= esc(old('opening_hours', '10:00 AM – 10:00 PM')) ?>" placeholder="10:00 AM – 10:00 PM"></div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Type of business</label>
                            <select name="category" id="join_category" class="form-select" required>
                                <option value="">Select shop type</option>
                                <?php foreach (($categories ?? []) as $c): ?>
                                    <option value="<?= esc($c['code'] ?? $c) ?>" <?= old('category') === ($c['code'] ?? $c) || old('category') === ($c['name'] ?? '') ? 'selected' : '' ?>><?= esc(($c['code'] ?? '') !== '' ? $c['code'] . ' — ' . $c['name'] : $c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?= view('partials/merchant_occupancy', [
                            'keepOcc'  => old('occupancy_type'),
                            'keepYear' => old('business_year'),
                            'idPrefix' => 'join',
                            'wrap'     => false,
                        ]) ?>
                        <div class="col-12"><?= view('partials/merchant_shop_gallery', ['idPrefix' => 'join']) ?></div>
                        <div class="col-12"><label class="form-label small fw-semibold">Complete address <span class="text-danger">*</span></label><textarea name="address" id="join_address" class="form-control" rows="2" required><?= esc(old('address')) ?></textarea></div>
                        <div class="col-12"><?= view('partials/merchant_shop_location', [
                            'idPrefix'     => 'join',
                            'required'     => true,
                            'addressField' => 'join_address',
                            'areaField'    => 'join_area',
                            'cityField'    => 'join_city',
                        ]) ?></div>
                    </div>
                    <button class="btn btn-solqam rounded-pill mt-4 px-4" type="submit">Submit merchant shop for approval</button>
                    <a class="btn btn-link" href="<?= site_url('merchant') ?>">Read Merchant Program</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/solqam-geo.js') ?>?v=20261110b"></script>
<script>solqamBindGeo(<?= json_encode($geoCities ?? [], JSON_UNESCAPED_UNICODE) ?>);</script>
<?= $this->endSection() ?>
