<?php

namespace App\Commands;

use App\Services\House\HousePush;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Pushes the store books to the inventory house. Schedule this on the solqam.com server.
 * The inventory server does not call solqam.com to collect records.
 */
class HousePushCommand extends BaseCommand
{
    protected $group       = 'Solqam';
    protected $name        = 'house:push';
    protected $description = 'Send products, customers, sellers, dukandars and orders to the inventory house.';

    public function run(array $params)
    {
        $counts = HousePush::all();
        CLI::write(sprintf(
            'Sent %d products, %d customers, %d sellers, %d dukandars, %d orders.',
            $counts['products'],
            $counts['users'],
            $counts['sellers'],
            $counts['dukandars'],
            $counts['orders']
        ), 'green');
    }
}
