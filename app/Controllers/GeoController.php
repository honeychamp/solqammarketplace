<?php

namespace App\Controllers;

use App\Services\Card\SolqamGeoCatalog;
use App\Services\Platform\SchemaHeal;

class GeoController extends BaseController
{
    public function cities(string $divisionCode)
    {
        SchemaHeal::ensureCardNetwork();

        return $this->response->setJSON(SolqamGeoCatalog::citiesForDivision($divisionCode));
    }

    public function pin()
    {
        $address = trim((string) $this->request->getGet('address'));
        $found   = merchant_geocode_address(
            $address,
            (string) $this->request->getGet('area'),
            (string) $this->request->getGet('city'),
            ''
        );

        return $this->response->setJSON($found);
    }
}
