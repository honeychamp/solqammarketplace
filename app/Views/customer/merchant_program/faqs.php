<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/solqam-merchant-program.css') ?>?v=20261210a">
<div class="mp-page">
    <div class="container py-4 py-lg-5">
        <div class="mp-kicker mb-2">FAQs</div>
        <h1 class="fw-black mb-4">Merchant Program questions</h1>
        <div class="mp-panel p-3 p-md-4">
            <?php
            $faqs = [
                ['Is there a free trial?', 'No. Merchants join one of the five categories directly after approval.'],
                ['How much benefit can I offer?', 'A new shop starts at 5%. You cannot pick another percent at registration. After approval, Solqam Admin can set the benefit from 2% to 5%.'],
                ['What does the customer see after scan?', 'Their benefit % shows immediately as PENDING on their Solqam Card / wallet. It is not spendable until you pay Solqam and Admin approves.'],
                ['What do I earn?', 'Reward base = 10% of the customer benefit pool only — never 10% of the full bill. Example: Rs. 1,00,000 at 5% → benefit Rs. 5,000 → your reward base Rs. 500. Diamond Solqam Merchant: 25% of 500 = Rs. 125 to Solqam Card (MBF), 75% = Rs. 375 digital marketing.'],
                ['Must I pay Solqam after every sale?', 'No. The day’s benefits accumulate. Send them once at day end, with a screenshot. If one day is too busy, pay the next day, or together with the next day’s benefit. Partial payment is allowed. A screenshot already waiting for Admin does not count as unpaid. If benefit stays unpaid for a full week, the merchant app is suspended until that amount is paid.'],
                ['What happens after Admin approves my payment?', 'Admin divides by category, oldest customers first: immediate → customer wallet; rest held as installments. Your MBF (from 10% of benefit pool) goes to your Solqam Card; marketing credits unlock.'],
                ['Do I deduct my own MBF?', 'No. Merchants never self-deduct. Admin credits MBF to your Solqam Card after approving your benefit payment (Solqam Merchant gets installments).'],
                ['What are the five categories?', 'Solqam Merchant, Silver Solqam Merchant, Gold Solqam Merchant, Diamond Solqam Merchant and Platinum Solqam Merchant. They set customer immediate vs installment mix, and how your 10%-of-benefit-pool reward splits between Solqam Card MBF and marketing.'],
                ['Can customers find my shop?', 'Yes. After they create an account with an address, they see merchant lists, nearby shops, addresses and map directions.'],
                ['Can I change category later?', 'Yes. After approval you can apply for Silver Solqam Merchant, Gold Solqam Merchant, Diamond Solqam Merchant, or Platinum Solqam Merchant. Solqam Admin confirms on WhatsApp, then sets the category and the benefit. You cannot change these yourself.'],
            ];
            foreach ($faqs as $f): ?>
                <div class="border-bottom py-3">
                    <div class="fw-bold"><?= esc($f[0]) ?></div>
                    <div class="small text-secondary"><?= esc($f[1]) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
