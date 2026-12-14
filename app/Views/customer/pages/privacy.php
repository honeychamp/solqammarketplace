<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <?= view('customer/pages/_lang_tabs', ['tabPrefix' => 'privacy']) ?>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="privacy-en" role="tabpanel" lang="en">
                        <h1 class="h3 fw-bold mb-2">Privacy Policy</h1>
                        <p class="text-muted">What Solqam collects, why, and how the network uses it for customers, sellers, and merchants. Last updated 10 December 2026.</p>

                        <h5 class="fw-bold">Who we are</h5>
                        <p class="text-secondary">Solqam Marketplace (solqam.com) is an online marketplace and Solqam Card network in Pakistan. This policy covers customers, sellers, merchants, and visitors, including sign-in with Google or Facebook.</p>
                        <p class="text-secondary">Solqam Admin operates the platform. <strong>The customer benefit a merchant pays is not Admin profit.</strong> Records exist so that benefit can be shown as pending, checked against a payment screenshot, and released to the customer, with the merchant’s reward returned to the shop.</p>

                        <h5 class="fw-bold">How the network uses data — in plain words</h5>
                        <ul class="text-secondary">
                            <li><strong>Customer online.</strong> Your account, cart, address, and payment status are used to place and deliver the order and, after delivery, to credit any product cashback to your wallet.</li>
                            <li><strong>Customer card.</strong> Your card number, shop PIN, and bill are used so a merchant can record a sale. The benefit stays pending on your account until the merchant’s payment is approved. Then it is written to your wallet or installment schedule.</li>
                            <li><strong>Seller.</strong> Store name, products, stock, and shipment updates are used so customers can buy and you can be paid after delivery.</li>
                            <li><strong>Merchant.</strong> Shop name, city, photos, category, and the benefit percent you chose are shown in your hub and used to calculate each scan. Payment screenshots are kept so Admin can match the amount you sent and release it to customers — not to keep it as Admin income.</li>
                            <li><strong>Admin.</strong> Staff see the records needed to approve a shop, read a screenshot, and set a category or benefit percent you requested. They do not use the benefit pool as personal profit.</li>
                        </ul>

                        <h5 class="fw-bold">Information we collect</h5>
                        <ul class="text-secondary">
                            <li>Account: name, email, phone, password hash, and delivery addresses.</li>
                            <li>Customer profile: gender, father or husband name, and date of birth when you register as a customer.</li>
                            <li>Google or Facebook sign-in: the public name, email, and profile photo you approve, plus that provider’s user id.</li>
                            <li>Orders, payment status, wallet entries, and help messages.</li>
                            <li>Solqam Card: card number, PIN status, scans, bill amount, pending benefit, and installment dates.</li>
                            <li>Merchant shop: owner and shop name, phone, WhatsApp, address, city, business type, photos, program category, benefit percent, unpaid pool, and payment screenshots.</li>
                            <li>Seller store: store name, products, stock, orders, and payout records.</li>
                            <li>Device and log data such as IP address and pages viewed, used to keep the site secure.</li>
                        </ul>

                        <h5 class="fw-bold">How we use information</h5>
                        <ul class="text-secondary">
                            <li>To create accounts, run orders, scan cards, and release benefits to customers.</li>
                            <li>To show a merchant their unpaid pool and a seller their orders.</li>
                            <li>To prevent fraud (for example a merchant scanning their own card, or a screenshot that does not match the amount).</li>
                            <li>To contact you about an order, an OTP, or a released benefit.</li>
                            <li>We do not sell your personal information.</li>
                        </ul>

                        <h5 class="fw-bold">Sharing</h5>
                        <p class="text-secondary">A seller sees the shipping details needed to fulfill your order. A merchant sees the card and bill needed to record your shop visit, not your full private profile. Payment partners receive only what they need to process a payment. We may share data if Pakistani law requires it.</p>

                        <h5 class="fw-bold">Facebook and Google login</h5>
                        <p class="text-secondary">When you use Continue with Facebook or Google, those companies share the profile fields you approve. You can use email sign-in instead and ask us to unlink the social id.</p>

                        <h5 class="fw-bold">Retention and security</h5>
                        <p class="text-secondary">We keep account, order, scan, and payment-screenshot records while the account is active and as long as accounting needs them, so a pending benefit can still be matched and released. Access is limited to people who operate Solqam.</p>

                        <h5 class="fw-bold">Your choices</h5>
                        <p class="text-secondary mb-0">You may request a copy or deletion of your account data, except records we must keep for an open order, an unpaid benefit, or the law. See <a href="<?= site_url('data-deletion') ?>">User data deletion</a>, or contact us from the <a href="<?= site_url('help') ?>">Help Center</a>. The full program rules are in <a href="<?= site_url('terms') ?>">Terms &amp; Conditions</a>.</p>
                    </div>

                    <div class="tab-pane fade" id="privacy-ur" role="tabpanel" lang="ur" dir="rtl">
                        <h1 class="h3 fw-bold mb-2">رازداری کی پالیسی</h1>
                        <p class="text-muted">سولقام کیا جمع کرتا ہے، کیوں، اور کسٹمر، سیلر اور مرچنٹ کے لیے کیسے استعمال ہوتا ہے۔ آخری اپ ڈیٹ ۱۰ دسمبر ۲۰۲۶۔</p>

                        <h5 class="fw-bold">ہم کون ہیں</h5>
                        <p class="text-secondary">سولقام مارکیٹ پلیس (solqam.com) پاکستان میں آن لائن مارکیٹ پلیس اور سولقام کارڈ نیٹ ورک ہے۔ یہ پالیسی کسٹمر، سیلر، مرچنٹ اور وزٹر پر لاگو ہے، بشمول گوگل یا فیس بک سائن اِن۔</p>
                        <p class="text-secondary">سولقام ایڈمن پلیٹ فارم چلاتا ہے۔ <strong>جو بینیفٹ مرچنٹ ادا کرتا ہے وہ ایڈمن کا منافع نہیں۔</strong> ریکارڈ اس لیے ہیں کہ بینیفٹ پینڈنگ دکھے، اسکرین شاٹ سے ملے، اور کسٹمر کو جاری ہو، اور مرچنٹ کا انعام دکان کو واپس جائے۔</p>

                        <h5 class="fw-bold">نیٹ ورک ڈیٹا کیسے استعمال کرتا ہے</h5>
                        <ul class="text-secondary">
                            <li><strong>کسٹمر آن لائن۔</strong> اکاؤنٹ، کارٹ، پتہ اور ادائیگی کی حیثیت آرڈر ڈیلیور کرنے کے لیے، اور ڈیلیوری کے بعد پروڈکٹ کیش بیک والیٹ میں ڈالنے کے لیے۔</li>
                            <li><strong>کسٹمر کارڈ۔</strong> کارڈ نمبر، شاپ پن اور بل اس لیے کہ مرچنٹ سیل درج کر سکے۔ بینیفٹ اکاؤنٹ پر پینڈنگ رہتا ہے جب تک مرچنٹ کی ادائیگی منظور نہ ہو۔ پھر والیٹ یا قسطوں میں لکھا جاتا ہے۔</li>
                            <li><strong>سیلر۔</strong> اسٹور کا نام، مصنوعات، سٹاک اور شپمنٹ اس لیے کہ کسٹمر خرید سکے اور ڈیلیوری کے بعد آپ کو ادائیگی ہو۔</li>
                            <li><strong>مرچنٹ۔</strong> دکان کا نام، شہر، تصاویر، کیٹیگری اور چنا ہوا بینیفٹ فیصد ہب میں دکھتا ہے اور ہر اسکین کا حساب بناتا ہے۔ ادائیگی کے اسکرین شاٹ اس لیے رکھے جاتے ہیں کہ ایڈمن بھیجی گئی رقم ملا کر کسٹمرز کو جاری کرے — اپنا منافع رکھنے کے لیے نہیں۔</li>
                            <li><strong>ایڈمن۔</strong> عملہ وہ ریکارڈ دیکھتا ہے جو دکان منظور کرنے، اسکرین شاٹ پڑھنے، اور آپ کی مانگی کیٹیگری یا فیصد سیٹ کرنے کے لیے چاہیے۔ وہ بینیفٹ پول ذاتی منافع نہیں بناتے۔</li>
                        </ul>

                        <h5 class="fw-bold">ہم کون سی معلومات لیتے ہیں</h5>
                        <ul class="text-secondary">
                            <li>اکاؤنٹ: نام، ای میل، فون، پاس ورڈ ہیش، اور ڈیلیوری ایڈریس۔</li>
                            <li>کسٹمر پروفائل: جنس، والد یا شوہر کا نام، اور تاریخ پیدائش جب کسٹمر رجسٹر ہو۔</li>
                            <li>گوگل یا فیس بک: وہ پبلک نام، ای میل اور فوٹو جن کی آپ اجازت دیں، اور فراہم کنندہ کی یوزر آئی ڈی۔</li>
                            <li>آرڈرز، ادائیگی کی حیثیت، والیٹ اندراج، اور ہیلپ پیغامات۔</li>
                            <li>سولقام کارڈ: کارڈ نمبر، پن کی حیثیت، بڑے بل پر سی وی وی، اسکین، بل، پینڈنگ بینیفٹ، اور قسط کی تاریخیں۔</li>
                            <li>مرچنٹ دکان: مالک اور دکان کا نام، فون، واٹس ایپ، پتہ، شہر، کاروبار کی قسم، تصاویر، پروگرام کیٹیگری، بینیفٹ فیصد، غیر ادا پول، اور ادائیگی کے اسکرین شاٹ۔</li>
                            <li>سیلر اسٹور: نام، مصنوعات، سٹاک، آرڈرز، اور ادائیگی کے ریکارڈ۔</li>
                            <li>ڈیوائس اور لاگ، جیسے آئی پی اور دیکھے گئے صفحات، سائٹ کی حفاظت کے لیے۔</li>
                        </ul>

                        <h5 class="fw-bold">استعمال کیسے کرتے ہیں</h5>
                        <ul class="text-secondary">
                            <li>اکاؤنٹ، آرڈر، کارڈ اسکین، اور کسٹمر کو بینیفٹ جاری کرنے کے لیے۔</li>
                            <li>مرچنٹ کو غیر ادا پول اور سیلر کو آرڈر دکھانے کے لیے۔</li>
                            <li>دھوکہ روکنے کے لیے (مثلاً مرچنٹ اپنا کارڈ اسکین کرے، یا اسکرین شاٹ رقم سے نہ ملے)۔</li>
                            <li>آرڈر، او ٹی پی، یا جاری بینیفٹ کے بارے میں رابطے کے لیے۔</li>
                            <li>ہم آپ کی ذاتی معلومات فروخت نہیں کرتے۔</li>
                        </ul>

                        <h5 class="fw-bold">شیئرنگ</h5>
                        <p class="text-secondary">سیلر کو شپنگ کی وہ تفصیل دکھتی ہے جو آرڈر پورا کرنے کے لیے چاہیے۔ مرچنٹ کو کارڈ اور بل دکھتا ہے جو دکان کی خرید درج کرنے کے لیے چاہیے، آپ کی پوری نجی پروفائل نہیں۔ ادائیگی کے پارٹنرز کو صرف ادائیگی کے لیے درکار ڈیٹا ملتا ہے۔ پاکستانی قانون کے تحت ڈیٹا شیئر ہو سکتا ہے۔</p>

                        <h5 class="fw-bold">فیس بک اور گوگل لاگ اِن</h5>
                        <p class="text-secondary">جب آپ فیس بک یا گوگل سے جاری رکھتے ہیں تو وہ کمپنیاں وہ فیلڈز بھیجتی ہیں جن کی آپ اجازت دیں۔ ای میل سے سائن اِن کر کے سوشل آئی ڈی ان لنک کروائی جا سکتی ہے۔</p>

                        <h5 class="fw-bold">رکھنے کی مدت اور سیکیورٹی</h5>
                        <p class="text-secondary">اکاؤنٹ، آرڈر، اسکین اور ادائیگی کے اسکرین شاٹ تب تک رکھتے ہیں جب اکاؤنٹ فعال ہو اور اکاؤنٹنگ کے لیے لازم ہو، تاکہ پینڈنگ بینیفٹ اب بھی مل کر جاری ہو سکے۔ رسائی صرف سولقام چلانے والے لوگوں تک محدود ہے۔</p>

                        <h5 class="fw-bold">آپ کے اختیارات</h5>
                        <p class="text-secondary mb-0">آپ ڈیٹا کی کاپی یا ڈیلیٹ مانگ سکتے ہیں، سوائے اس ریکارڈ کے جو کھلا آرڈر، غیر ادا بینیفٹ، یا قانون کے لیے رکھنا پڑے۔ <a href="<?= site_url('data-deletion') ?>">یوزر ڈیٹا ڈیلیشن</a> دیکھیں، یا <a href="<?= site_url('help') ?>">ہیلپ سینٹر</a> سے رابطہ کریں۔ پروگرام کے مکمل قواعد <a href="<?= site_url('terms') ?>">شرائط و ضوابط</a> میں ہیں۔</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4"><?= $this->include('customer/pages/_nav') ?></div>
    </div>
</div>
<?= $this->endSection() ?>
