<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <?= view('customer/pages/_lang_tabs', ['tabPrefix' => 'terms']) ?>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="terms-en" role="tabpanel" lang="en">
                        <h1 class="h3 fw-bold mb-2">Terms &amp; Conditions</h1>
                        <p class="text-muted">How Solqam works for customers, sellers, and merchants. Last updated 10 December 2026.</p>

                        <h5 class="fw-bold">1. What Solqam is</h5>
                        <p class="text-secondary">Solqam Marketplace is a Pakistan platform with two parts that work together. The online shop lists products from sellers. The Solqam Card network lets a customer get a benefit when they buy at a partner merchant shop. Solqam Admin runs the system: approvals, payment checks, and records. By creating an account or placing an order you agree to these terms.</p>
                        <p class="text-secondary"><strong>Admin does not keep the customer benefit as profit.</strong> When a merchant pays the benefit pool, that money is for the customer (wallet now, or installments). The merchant’s own reward is a share of that same pool and goes back to the merchant (Solqam Card balance and marketing credits). Admin only checks the payment screenshot and releases the amounts by the shop’s category.</p>

                        <h5 class="fw-bold">2. The people on Solqam</h5>
                        <ul class="text-secondary">
                            <li><strong>Customer</strong> — shops online, uses a wallet, and can hold a Solqam Card for in-shop benefit.</li>
                            <li><strong>Seller</strong> — lists products on the marketplace, packs orders, and receives payouts after delivery.</li>
                            <li><strong>Merchant</strong> — a physical shop that scans Solqam Cards and offers a 2–5% customer benefit.</li>
                            <li><strong>Admin</strong> — approves shops and sellers, checks payment screenshots, and sets a merchant’s category or benefit percent when asked. Admin is the operator, not the owner of the customer’s benefit.</li>
                        </ul>

                        <h5 class="fw-bold">3. Customer — online shop</h5>
                        <ul class="text-secondary">
                            <li>Create an account with a true name, phone, and email. Keep the password and OTP private.</li>
                            <li>Browse the shop, add items to the cart, and check out with Cash on Delivery or a supported online method (including PayFast partners such as JazzCash and EasyPaisa where shown).</li>
                            <li>An order is between you and the seller of each item. Solqam provides checkout, tracking, and support.</li>
                            <li>Product cashback, where shown, is credited to your Solqam wallet after the order is delivered. Guests do not receive cashback.</li>
                            <li>Returns follow <a href="<?= site_url('returns-policy') ?>">Returns &amp; Refunds</a>. Approved refunds go to the Solqam wallet unless we say otherwise.</li>
                        </ul>

                        <h5 class="fw-bold">4. Customer — Solqam Card at a shop</h5>
                        <ul class="text-secondary">
                            <li>Your Solqam Card is an identity and benefit card on this network. It is not a bank Visa or Mastercard.</li>
                            <li>At an approved merchant, the shop scans your card and enters the bill. You see a success tick. Your benefit is <strong>pending</strong> — it is not spendable yet.</li>
                            <li>The benefit is the percent that shop chose (2%, 3%, 4%, or 5% of the bill). Example: bill Rs. 10,000 at 5% means a customer benefit of Rs. 500.</li>
                            <li>The amount stays pending until the merchant pays that benefit to Solqam and Admin approves the payment screenshot.</li>
                            <li>After approval, your benefit is released by the shop’s category: part may arrive in the wallet immediately, and the rest on a weekly installment schedule. You can spend what is in the wallet.</li>
                        </ul>

                        <h5 class="fw-bold">5. Seller — how selling works</h5>
                        <ul class="text-secondary">
                            <li>Register a store, wait for Admin approval, then list genuine products with true stock and prices in PKR.</li>
                            <li>When a customer orders, pack and hand over on time. Update the order: confirmed, shipped (courier and tracking), then delivered.</li>
                            <li>You can ship yourself, or send stock inbound so Solqam ships it, when that option is used.</li>
                            <li>A published marketplace service fee may apply as shown on the <a href="<?= site_url('commission') ?>">Commission Structure</a> page and in your seller statements. That fee runs the marketplace tools. It is separate from the Solqam Card benefit, which is never kept as Admin profit.</li>
                            <li>Payouts, COD handling, and conduct follow <a href="<?= site_url('seller-policies') ?>">Seller Policies</a>.</li>
                        </ul>

                        <h5 class="fw-bold">6. Merchant — how the shop program works</h5>
                        <p class="text-secondary">A merchant is a physical shop (grocery, pharmacy, and other listed types). There is no free trial.</p>
                        <ul class="text-secondary">
                            <li><strong>Join.</strong> Sign in and open Merchant Join. Choose a program category (Solqam Merchant, Silver Solqam Merchant, Gold Solqam Merchant, Diamond Solqam Merchant, or Platinum Solqam Merchant) and the customer benefit you will give (2%, 3%, 4%, or 5%). Then enter shop details. Admin approves the shop before you can scan cards.</li>
                            <li><strong>Scan.</strong> Scan the customer’s Solqam Card and enter the bill. The customer sees a tick. Their benefit is pending. You send the day’s benefit once at day end.</li>
                            <li><strong>Pay at day end.</strong> Collect the day’s benefit and send it once at night, in full or in part. If one day is too busy, pay the next day, or together with the next day’s benefit. If payment is not sent for a full week, the merchant app is suspended until that benefit is paid. Pay Solqam on JazzCash or EasyPaisa, upload the screenshot, and type the amount written on that screenshot.</li>
                            <li><strong>Waiting.</strong> After you submit, the payment shows as waiting for Admin. The customer’s wallet does not change until Admin accepts the screenshot.</li>
                            <li><strong>Admin accepts.</strong> Admin looks at the screenshot. On accept, the benefit goes to the customers (oldest unpaid sales first), split by your category into immediate wallet credit and installments. The same payment is cleared from your unpaid pool. It is not cut from your Solqam Card balance — you already sent it from JazzCash or EasyPaisa.</li>
                            <li><strong>Your reward.</strong> Your reward is 10% of the <em>benefit pool only</em>, not 10% of the bill. Example: Rs. 10,000 bill at 5% → customer benefit Rs. 500 → your reward base Rs. 50. That Rs. 50 is split by category into Solqam Card balance (MBF) and marketing credits for your shop.</li>
                            <li><strong>Category change.</strong> To move from Silver Solqam Merchant to Gold Solqam Merchant, Platinum Solqam Merchant, or any higher category, or to change 5% to 2%, 3%, or 4%, tell Admin on WhatsApp or send an upgrade request in Merchant Hub. Admin sets the category and percent. New sales then follow that setting.</li>
                        </ul>
                        <p class="text-secondary mb-2">Category split of the <em>customer</em> benefit (what the customer receives after Admin accepts):</p>
                        <ul class="text-secondary">
                            <li>Solqam Merchant — 0% now, 100% installments. Merchant reward is all Solqam Card balance.</li>
                            <li>Silver Solqam Merchant — 25% now, 75% installments. Reward 75% card / 25% marketing.</li>
                            <li>Gold Solqam Merchant — 50% now, 50% installments. Reward 50% / 50%.</li>
                            <li>Diamond Solqam Merchant — 75% now, 25% installments. Reward 25% card / 75% marketing.</li>
                            <li>Platinum Solqam Merchant — 100% now, 0% installments. Reward is all marketing credits.</li>
                        </ul>

                        <h5 class="fw-bold">7. Accounts and fair use</h5>
                        <ul class="text-secondary">
                            <li>Give accurate details. Customers also provide gender, father or husband name, and date of birth at registration.</li>
                            <li>Do not scan your own card at your own shop. Do not upload a fake payment screenshot.</li>
                            <li>Solqam may suspend an account that breaks these terms, lists prohibited goods, or abuses payments.</li>
                        </ul>

                        <h5 class="fw-bold">8. Liability and changes</h5>
                        <p class="text-secondary">We work to keep the site available and secure. We are not liable for a seller’s stock error, a courier delay outside our control, or a loss beyond the order or benefit amount we processed. Pakistani law applies.</p>
                        <p class="text-secondary mb-0">We may update these terms. Continued use after a change means you accept the new version. Questions: <a href="<?= site_url('help') ?>">Help Center</a> or <a href="mailto:info@solqam.com">info@solqam.com</a>.</p>
                    </div>

                    <div class="tab-pane fade" id="terms-ur" role="tabpanel" lang="ur" dir="rtl">
                        <h1 class="h3 fw-bold mb-2">شرائط و ضوابط</h1>
                        <p class="text-muted">سولقام کسٹمر، سیلر اور مرچنٹ کے لیے کیسے چلتا ہے۔ آخری اپ ڈیٹ ۱۰ دسمبر ۲۰۲۶۔</p>

                        <h5 class="fw-bold">۱۔ سولقام کیا ہے</h5>
                        <p class="text-secondary">سولقام مارکیٹ پلیس پاکستان کا پلیٹ فارم ہے جس کے دو حصے ہیں۔ آن لائن شاپ پر سیلرز کی مصنوعات ہوتی ہیں۔ سولقام کارڈ نیٹ ورک پر کسٹمر پارٹنر دکان سے خرید کر بینیفٹ لیتا ہے۔ ایڈمن نظام چلاتا ہے: منظوری، ادائیگی کی جانچ، اور ریکارڈ۔ اکاؤنٹ بنانے یا آرڈر دینے سے آپ ان شرائط سے اتفاق کرتے ہیں۔</p>
                        <p class="text-secondary"><strong>ایڈمن کسٹمر کا بینیفٹ اپنا منافع نہیں رکھتا۔</strong> جب مرچنٹ بینیفٹ پول ادا کرتا ہے تو وہ رقم کسٹمر کے لیے ہے (والیٹ میں ابھی، یا قسطوں میں)۔ مرچنٹ کا اپنا انعام اسی پول کا حصہ ہے اور مرچنٹ کو واپس جاتا ہے (سولقام کارڈ بیلنس اور مارکیٹنگ کریڈٹ)۔ ایڈمن صرف اسکرین شاٹ دیکھ کر کیٹیگری کے حساب سے رقم جاری کرتا ہے۔</p>

                        <h5 class="fw-bold">۲۔ سولقام پر کون کون ہے</h5>
                        <ul class="text-secondary">
                            <li><strong>کسٹمر</strong> — آن لائن خریدتا ہے، والیٹ استعمال کرتا ہے، اور دکان پر بینیفٹ کے لیے سولقام کارڈ رکھ سکتا ہے۔</li>
                            <li><strong>سیلر</strong> — مارکیٹ پلیس پر مصنوعات لگاتا ہے، آرڈر پیک کرتا ہے، اور ڈیلیوری کے بعد ادائیگی لیتا ہے۔</li>
                            <li><strong>مرچنٹ</strong> — جسمانی دکان جو سولقام کارڈ اسکین کرتی ہے اور ۲ سے ۵ فیصد کسٹمر بینیفٹ دیتی ہے۔</li>
                            <li><strong>ایڈمن</strong> — دکان اور سیلر منظور کرتا ہے، اسکرین شاٹ چیک کرتا ہے، اور درخواست پر مرچنٹ کی کیٹیگری یا بینیفٹ فیصد سیٹ کرتا ہے۔ ایڈمن آپریٹر ہے، کسٹمر کے بینیفٹ کا مالک نہیں۔</li>
                        </ul>

                        <h5 class="fw-bold">۳۔ کسٹمر — آن لائن شاپ</h5>
                        <ul class="text-secondary">
                            <li>درست نام، فون اور ای میل سے اکاؤنٹ بنائیں۔ پاس ورڈ اور او ٹی پی خفیہ رکھیں۔</li>
                            <li>شاپ دیکھیں، کارٹ میں ڈالیں، اور کیش آن ڈیلیوری یا دکھائے گئے آن لائن طریقے سے چیک آؤٹ کریں (جہاں دکھے، جاز کیش اور ایزی پیسہ سمیت)۔</li>
                            <li>ہر آئٹم کا معاہدہ آپ اور اس سیلر کے درمیان ہے۔ سولقام چیک آؤٹ، ٹریکنگ اور سپورٹ دیتا ہے۔</li>
                            <li>پروڈکٹ پر جو کیش بیک لکھا ہو وہ آرڈر ڈیلیور ہونے کے بعد سولقام والیٹ میں آتا ہے۔ مہمان کو کیش بیک نہیں ملتا۔</li>
                            <li>واپسی <a href="<?= site_url('returns-policy') ?>">ریٹرنز اینڈ ریفنڈز</a> کے مطابق ہے۔ منظور شدہ رقم سولقام والیٹ میں جاتی ہے، جب تک ہم کچھ اور نہ کہیں۔</li>
                        </ul>

                        <h5 class="fw-bold">۴۔ کسٹمر — دکان پر سولقام کارڈ</h5>
                        <ul class="text-secondary">
                            <li>سولقام کارڈ اس نیٹ ورک کی شناخت اور بینیفٹ کارڈ ہے۔ یہ بینک کا ویزا یا ماسٹر کارڈ نہیں۔</li>
                            <li>منظور شدہ مرچنٹ کارڈ اسکین کر کے بل لکھتا ہے۔ آپ کو ٹک نظر آتا ہے۔ بینیفٹ <strong>پینڈنگ</strong> رہتا ہے — ابھی خرچ نہیں ہو سکتا۔</li>
                            <li>بینیفٹ وہ فیصد ہے جو دکان نے چنا (بل کا ۲، ۳، ۴ یا ۵ فیصد)۔ مثال: ۱۰٬۰۰۰ روپے بل پر ۵ فیصد کا مطلب کسٹمر بینیفٹ ۵۰۰ روپے۔</li>
                            <li>رقم تب تک پینڈنگ رہتی ہے جب تک مرچنٹ یہ بینیفٹ سولقام کو ادا نہ کرے اور ایڈمن اسکرین شاٹ منظور نہ کرے۔</li>
                            <li>منظوری کے بعد بینیفٹ دکان کی کیٹیگری کے مطابق جاری ہوتا ہے: کچھ والیٹ میں فوراً، باقی ہفتہ وار قسطوں میں۔ جو والیٹ میں آئے وہ خرچ ہو سکتا ہے۔</li>
                        </ul>

                        <h5 class="fw-bold">۵۔ سیلر — فروخت کیسے ہوتی ہے</h5>
                        <ul class="text-secondary">
                            <li>اسٹور رجسٹر کریں، ایڈمن کی منظوری کا انتظار کریں، پھر اصلی سامان، درست سٹاک اور PKR قیمت لگائیں۔</li>
                            <li>آرڈر آنے پر وقت پر پیک کریں۔ آرڈر اپ ڈیٹ کریں: کنفرم، شپڈ (کورئیر اور ٹریکنگ)، پھر ڈیلیورڈ۔</li>
                            <li>خود بھیج سکتے ہیں، یا جہاں اختیار ہو سامان سولقام کو دے کر سولقام سے شپ کروا سکتے ہیں۔</li>
                            <li>مارکیٹ پلیس کی شائع شدہ سروس فیس <a href="<?= site_url('commission') ?>">کمیشن سٹرکچر</a> اور سیلر سٹیٹمنٹ کے مطابق ہو سکتی ہے۔ یہ فیس مارکیٹ پلیس کے ٹولز کے لیے ہے۔ یہ سولقام کارڈ بینیفٹ سے الگ ہے، اور وہ بینیفٹ ایڈمن کا منافع نہیں۔</li>
                            <li>ادائیگیاں، سی او ڈی، اور طرز عمل <a href="<?= site_url('seller-policies') ?>">سیلر پالیسیز</a> کے مطابق ہیں۔</li>
                        </ul>

                        <h5 class="fw-bold">۶۔ مرچنٹ — دکان کا پروگرام</h5>
                        <p class="text-secondary">مرچنٹ جسمانی دکان ہے (کریانہ، فارمیسی، اور درج دیگر اقسام)۔ مفت ٹرائل نہیں۔</p>
                        <ul class="text-secondary">
                            <li><strong>شمولیت۔</strong> سائن اِن کر کے مرچنٹ جوائن کھولیں۔ پروگرام کیٹیگری چنیں (سمپل، سلور، گولڈ، ڈائمنڈ یا پلاٹینم) اور کسٹمر بینیفٹ (۲، ۳، ۴ یا ۵ فیصد)۔ پھر دکان کی تفصیل دیں۔ کارڈ اسکین سے پہلے ایڈمن دکان منظور کرتا ہے۔</li>
                            <li><strong>اسکین۔</strong> کسٹمر کا سولقام کارڈ اسکین کریں اور بل لکھیں۔ کسٹمر کو ٹک دکھتا ہے۔ بینیفٹ پینڈنگ رہتا ہے۔ ہر سیل پر فوراً ادا نہیں کرتے۔</li>
                            <li><strong>جب چاہیں ادا کریں۔</strong> بغیر ادا بینیفٹ جمع ہوتا ہے۔ ہفتے میں ایک بار، مہینے میں ایک بار، یا مہینے میں کئی بار، پورا یا ٹکڑوں میں بھیج سکتے ہیں۔ جاز کیش یا ایزی پیسہ پر سولقام کو بھیجیں، اسکرین شاٹ لگائیں، اور وہی رقم لکھیں جو اسکرین شاٹ پر ہو۔</li>
                            <li><strong>انتظار۔</strong> جمع کرانے کے بعد ادائیگی ایڈمن کے انتظار میں دکھتی ہے۔ جب تک ایڈمن اسکرین شاٹ قبول نہ کرے کسٹمر کا والیٹ نہیں بدلتا۔</li>
                            <li><strong>ایڈمن قبول کرے۔</strong> ایڈمن اسکرین شاٹ دیکھتا ہے۔ قبول ہونے پر بینیفٹ کسٹمرز کو جاتا ہے (پہلے پرانی غیر ادا سیل)، آپ کی کیٹیگری کے مطابق فوری والیٹ اور قسطوں میں۔ وہی ادائیگی آپ کے غیر ادا پول سے ختم ہو جاتی ہے۔ یہ آپ کے سولقام کارڈ بیلنس سے نہیں کٹتی — آپ نے جاز کیش یا ایزی پیسہ سے پہلے ہی بھیج دی ہوتی ہے۔</li>
                            <li><strong>آپ کا انعام۔</strong> انعام صرف <em>بینیفٹ پول کا ۱۰ فیصد</em> ہے، بل کا ۱۰ فیصد نہیں۔ مثال: ۱۰٬۰۰۰ بل پر ۵ فیصد → کسٹمر بینیفٹ ۵۰۰ → آپ کا انعام ۵۰۔ وہ ۵۰ کیٹیگری کے مطابق سولقام کارڈ (MBF) اور دکان کے مارکیٹنگ کریڈٹ میں بٹتا ہے۔</li>
                            <li><strong>کیٹیگری بدلنا۔</strong> سلور سے گولڈ، پلاٹینم، یا اوپر کی کیٹیگری، یا ۵ فیصد کو ۲، ۳ یا ۴ کرنا ہو تو ایڈمن کو واٹس ایپ پر بتائیں یا مرچنٹ ہب سے اپ گریڈ درخواست بھیجیں۔ ایڈمن کیٹیگری اور فیصد سیٹ کرتا ہے۔ نئی سیلز اسی سیٹنگ پر چلتی ہیں۔</li>
                        </ul>
                        <p class="text-secondary mb-2">کیٹیگری کے مطابق <em>کسٹمر</em> بینیفٹ (ایڈمن کے قبول کرنے کے بعد):</p>
                        <ul class="text-secondary">
                            <li>سمپل — ۰٪ ابھی، ۱۰۰٪ قسطیں۔ مرچنٹ انعام سارا کارڈ بیلنس۔</li>
                            <li>سلور — ۲۵٪ ابھی، ۷۵٪ قسطیں۔ انعام ۷۵٪ کارڈ / ۲۵٪ مارکیٹنگ۔</li>
                            <li>گولڈ — ۵۰٪ ابھی، ۵۰٪ قسطیں۔ انعام ۵۰ / ۵۰۔</li>
                            <li>ڈائمنڈ — ۷۵٪ ابھی، ۲۵٪ قسطیں۔ انعام ۲۵٪ کارڈ / ۷۵٪ مارکیٹنگ۔</li>
                            <li>پلاٹینم — ۱۰۰٪ ابھی، ۰٪ قسطیں۔ انعام سارے مارکیٹنگ کریڈٹ۔</li>
                        </ul>

                        <h5 class="fw-bold">۷۔ اکاؤنٹ اور دیانت</h5>
                        <ul class="text-secondary">
                            <li>درست تفصیل دیں۔ کسٹمر رجسٹریشن پر جنس، والد یا شوہر کا نام، اور تاریخ پیدائش بھی دیتا ہے۔</li>
                            <li>اپنی دکان پر اپنا کارڈ اسکین نہ کریں۔ جعلی ادائیگی کا اسکرین شاٹ نہ لگائیں۔</li>
                            <li>سولقام وہ اکاؤنٹ معطل کر سکتا ہے جو یہ شرائط توڑے، ممنوعہ سامان لگائے، یا ادائیگی کا غلط استعمال کرے۔</li>
                        </ul>

                        <h5 class="fw-bold">۸۔ ذمہ داری اور تبدیلی</h5>
                        <p class="text-secondary">ہم سائٹ کو دستیاب اور محفوظ رکھنے کی کوشش کرتے ہیں۔ سیلر کے سٹاک کی غلطی، ہمارے قابو سے باہر کورئیر تاخیر، یا پروسیس شدہ آرڈر یا بینیفٹ سے زیادہ نقصان کی ذمہ داری ہم پر نہیں۔ پاکستانی قانون لاگو ہے۔</p>
                        <p class="text-secondary mb-0">ہم یہ شرائط اپ ڈیٹ کر سکتے ہیں۔ تبدیلی کے بعد استعمال نئے ورژن کی قبولیت ہے۔ سوالات: <a href="<?= site_url('help') ?>">ہیلپ سینٹر</a> یا <a href="mailto:info@solqam.com">info@solqam.com</a>۔</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4"><?= $this->include('customer/pages/_nav') ?></div>
    </div>
</div>
<?= $this->endSection() ?>
