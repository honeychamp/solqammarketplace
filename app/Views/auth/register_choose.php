<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $formError = session()->getFlashdata('error'); ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-sm border-0 rounded-4 p-4 p-md-5 bg-white">
                <div class="text-center mb-4">
                    <img src="<?= base_url('assets/images/solqam-logo.svg') ?>?v=20261212d" alt="Solqam Marketplace" class="auth-brand-logo mb-2">
                    <h3 class="fw-bold text-dark mb-1">Create an account</h3>
                    <p class="text-secondary small mb-0">Choose the registration that matches how you will use Solqam.</p>
                </div>
                <?php if ($formError): ?>
                    <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4"><?= esc($formError) ?></div>
                <?php endif; ?>
                <div class="d-grid gap-3">
                    <a href="<?= site_url('register/customer') ?>" class="btn btn-sol-primary rounded-4 text-start px-4 py-3">
                        <span class="fw-bold d-block"><i class="bi bi-person-fill me-1"></i> Customer registration</span>
                        <span class="small">Shop, track orders, and use Solqam Card.</span>
                    </a>
                    <a href="<?= site_url('register/merchant') ?>" class="btn btn-outline-primary rounded-4 text-start px-4 py-3">
                        <span class="fw-bold d-block"><i class="bi bi-shop me-1"></i> Merchant registration</span>
                        <span class="small">Register a physical shop that accepts Solqam Card.</span>
                    </a>
                    <a href="<?= site_url('register/seller') ?>" class="btn btn-outline-primary rounded-4 text-start px-4 py-3">
                        <span class="fw-bold d-block"><i class="bi bi-shop-window me-1"></i> Online seller registration</span>
                        <span class="small">Open an online store and list products.</span>
                    </a>
                </div>
                <div class="text-center mt-4 small text-secondary">
                    Already registered? <a href="<?= site_url('login') ?>" class="fw-bold text-decoration-none" style="color: var(--sol-primary);">Sign In</a>
                </div>
                <?= view('partials/guest_cta') ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
