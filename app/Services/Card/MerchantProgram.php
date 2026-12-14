<?php

namespace App\Services\Card;

/**
 * SOLQAM Merchant Program (no free trial).
 *
 * 1) Benefit pool = bill × merchant benefit % (2–5) — customer pending on scan.
 * 2) Merchant pays the FULL benefit pool once at day end, every day.
 *    A busy day can be paid the next day, or together with the next day.
 *    Benefit still unpaid after a full week suspends the merchant app until it is paid.
 * 3) Admin divides pool to customers by category (immediate wallet + installments, FIFO).
 * 4) Net turnover = bill − benefit accumulates as a sales ledger (e.g. 95,000 + 95,000).
 * 5) Merchant reward base = 10% of the BENEFIT POOL only (NOT 10% of bill / net).
 *    Example: 5% of 1,00,000 = 5,000 → reward base = 500.
 * 6) That reward base splits by category into MBF (Solqam Card) vs digital marketing.
 *    Merchant never self-deducts.
 */
class MerchantProgram
{
    public const BENEFIT_OPTIONS = [2, 3, 4, 5];

    /** Merchant reward base = this % of the customer benefit pool (not of total sales). */
    public const MERCHANT_REWARD_OF_BENEFIT = 10.0;

    /**
     * Digital marketing packages merchants buy with marketing credits.
     *
     * @var array<string, array{label:string,credits:float,days:int,blurb:string}>
     */
    public const MARKETING_PACKAGES = [
        'boost_nearby' => [
            'label'   => 'Nearby Boost',
            'credits' => 100.0,
            'days'    => 7,
            'blurb'   => '7 days higher on the nearby and city shop list, ahead of shops that did not buy Boost.',
        ],
        'spotlight' => [
            'label'   => 'Shop Spotlight',
            'credits' => 250.0,
            'days'    => 14,
            'blurb'   => '14 days featured card at the top of the partner merchant directory.',
        ],
        'campaign_sms' => [
            'label'   => 'SMS Campaign Pack',
            'credits' => 500.0,
            'days'    => 30,
            'blurb'   => 'One promo SMS to customers who already scanned at your shop (up to 200).',
        ],
    ];

    /**
     * @var array<string, array{
     *   label:string,short:string,immediate:float,installment:float,
     *   mbf_share:float,marketing_share:float,tone:string,mbf_timing:string
     * }>
     */
    public const TIERS = [
        'solqam' => [
            'label'           => 'Solqam Merchant',
            'short'           => 'Solqam',
            'immediate'       => 0.0,
            'installment'     => 100.0,
            'mbf_share'       => 100.0,
            'marketing_share' => 0.0,
            'tone'            => 'navy',
            'mbf_timing'      => 'installment',
        ],
        'silver' => [
            'label'           => 'Silver Solqam Merchant',
            'short'           => 'Silver Solqam',
            'immediate'       => 25.0,
            'installment'     => 75.0,
            'mbf_share'       => 75.0,
            'marketing_share' => 25.0,
            'tone'            => 'silver',
            'mbf_timing'      => 'on_approve',
        ],
        'gold' => [
            'label'           => 'Gold Solqam Merchant',
            'short'           => 'Gold Solqam',
            'immediate'       => 50.0,
            'installment'     => 50.0,
            'mbf_share'       => 50.0,
            'marketing_share' => 50.0,
            'tone'            => 'gold',
            'mbf_timing'      => 'on_approve',
        ],
        'diamond' => [
            'label'           => 'Diamond Solqam Merchant',
            'short'           => 'Diamond Solqam',
            'immediate'       => 75.0,
            'installment'     => 25.0,
            'mbf_share'       => 25.0,
            'marketing_share' => 75.0,
            'tone'            => 'diamond',
            'mbf_timing'      => 'on_approve',
        ],
        'platinum' => [
            'label'           => 'Platinum Solqam Merchant',
            'short'           => 'Platinum Solqam',
            'immediate'       => 100.0,
            'installment'     => 0.0,
            'mbf_share'       => 0.0,
            'marketing_share' => 100.0,
            'tone'            => 'platinum',
            'mbf_timing'      => 'marketing_only',
        ],
    ];

    public static function normalizeTier(?string $tier): string
    {
        $t = strtolower(trim((string) $tier));
        $aliases = [
            'simple'            => 'solqam',
            'simple merchant'   => 'solqam',
            'solqam merchant'   => 'solqam',
            'solqam_merchant'   => 'solqam',
            'silver merchant'              => 'silver',
            'silver solqam'                => 'silver',
            'silver solqam merchant'       => 'silver',
            'gold merchant'                => 'gold',
            'gold solqam'                  => 'gold',
            'gold solqam merchant'         => 'gold',
            'golden'                       => 'gold',
            'diamond merchant'             => 'diamond',
            'diamond solqam'               => 'diamond',
            'diamond solqam merchant'      => 'diamond',
            'platinum merchant'            => 'platinum',
            'platinum solqam'              => 'platinum',
            'platinum solqam merchant'     => 'platinum',
        ];
        $t = $aliases[$t] ?? $t;
        if (! isset(self::TIERS[$t])) {
            return 'solqam';
        }

        return $t;
    }

    /** Higher number is the category Admin should consider first in an area. */
    public static function tierRank(?string $tier): int
    {
        return [
            'solqam'   => 1,
            'silver'   => 2,
            'gold'     => 3,
            'diamond'  => 4,
            'platinum' => 5,
        ][self::normalizeTier($tier)] ?? 1;
    }

    public static function tierMeta(?string $tier): array
    {
        $code = self::normalizeTier($tier);

        return array_merge(['code' => $code], self::TIERS[$code]);
    }

    public static function normalizeBenefitPercent($value): int
    {
        $n = (int) $value;
        if (! in_array($n, self::BENEFIT_OPTIONS, true)) {
            return 5;
        }

        return $n;
    }

    /**
     * @return array{
     *   benefit_percent:int,benefit_amount:float,net_turnover:float,reward_base:float,
     *   mbf_amount:float,marketing_credits:float,
     *   immediate_amount:float,installment_amount:float,
     *   mbf_timing:string,mbf_share:float,marketing_share:float
     * }
     */
    public static function splitSale(float $billAmount, int $benefitPercent, ?string $programTier = 'solqam'): array
    {
        $pct  = self::normalizeBenefitPercent($benefitPercent);
        $tier = self::tierMeta($programTier);
        $bill = max(0.0, $billAmount);

        $benefit = round($bill * ($pct / 100), 2);
        // Ledger only: bill − benefit (e.g. 95,000). NOT used for merchant reward %.
        $net = round(max(0.0, $bill - $benefit), 2);
        // Reward base = 10% of benefit pool ONLY (e.g. 10% of 5,000 = 500). Never 10% of bill/net.
        $rewardBase = round($benefit * (self::MERCHANT_REWARD_OF_BENEFIT / 100), 2);
        $mbfShare   = (float) $tier['mbf_share'];
        $mktShare   = (float) $tier['marketing_share'];
        $mbf        = round($rewardBase * ($mbfShare / 100), 2);
        $marketing  = round(max(0.0, $rewardBase - $mbf), 2);

        $immediate = round($benefit * ((float) $tier['immediate'] / 100), 2);
        $install   = round(max(0.0, $benefit - $immediate), 2);

        return [
            'benefit_percent'    => $pct,
            'benefit_amount'     => $benefit,
            'net_turnover'       => $net,
            'reward_base'        => $rewardBase,
            'mbf_amount'         => $mbf,
            'marketing_credits'  => $marketing,
            'immediate_amount'   => $immediate,
            'installment_amount' => $install,
            'mbf_timing'         => (string) $tier['mbf_timing'],
            'mbf_share'          => $mbfShare,
            'marketing_share'    => $mktShare,
        ];
    }

    /** @return list<array{code:string,label:string,short:string,tone:string}> */
    public static function tierOptions(): array
    {
        $out = [];
        foreach (self::TIERS as $code => $row) {
            $out[] = [
                'code'  => $code,
                'label' => $row['label'],
                'short' => $row['short'],
                'tone'  => $row['tone'],
            ];
        }

        return $out;
    }

    /**
     * How this category may spend the 10% reward.
     * Shopping (Solqam Card) can move into digital marketing. Marketing cannot move back.
     *
     * @return array{shopping_cap:float,marketing_min:float,can_move_to_marketing:bool,summary:string}
     */
    public static function rewardUseRule(?string $tier): array
    {
        $meta = self::tierMeta($tier);
        $shop = (float) $meta['mbf_share'];
        $dig  = (float) $meta['marketing_share'];
        if ($shop <= 0) {
            $summary = 'This category puts the whole reward into digital marketing. There is no shopping balance, and marketing cannot be moved onto the card.';
        } elseif ($dig <= 0) {
            $summary = 'The reward starts on your Solqam Card for solqam.com shopping. You may move any of it into digital marketing. Marketing cannot move back to the card.';
        } else {
            $summary = 'Shopping can use up to ' . (int) $shop . '% of the reward. You may move that shopping part into digital marketing, so marketing can become the full reward. Marketing cannot move back to shopping.';
        }

        return [
            'shopping_cap'            => $shop,
            'marketing_min'           => $dig,
            'can_move_to_marketing'   => $shop > 0,
            'summary'                 => $summary,
        ];
    }
}
