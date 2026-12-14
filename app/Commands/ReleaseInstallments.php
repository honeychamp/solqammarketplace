<?php

namespace App\Commands;

use App\Services\Card\CardNetworkService;
use App\Services\Platform\SchemaHeal;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Release due customer installment rows to wallet.
 * Schedule daily: php spark merchant:release-installments
 */
class ReleaseInstallments extends BaseCommand
{
    protected $group       = 'Solqam';
    protected $name        = 'merchant:release-installments';
    protected $description = 'Release due Solqam Card customer installments to wallet.';
    protected $usage       = 'merchant:release-installments [YYYY-MM-DD]';

    public function run(array $params)
    {
        try {
            SchemaHeal::ensureCardNetwork();
        } catch (Throwable $e) {
            CLI::error('SchemaHeal: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        $asOf = isset($params[0]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $params[0])
            ? (string) $params[0]
            : date('Y-m-d');

        try {
            $n = (new CardNetworkService())->releaseDueInstallments($asOf, 0);
        } catch (Throwable $e) {
            CLI::error($e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Released ' . $n . ' installment row(s) as of ' . $asOf . '.', $n > 0 ? 'green' : 'yellow');

        return EXIT_SUCCESS;
    }
}
