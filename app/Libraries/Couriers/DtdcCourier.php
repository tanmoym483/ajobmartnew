<?php

namespace App\Libraries\Couriers;

class DtdcCourier implements CourierInterface
{
    private string $baseUrl;
    private string $username;
    private string $password;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            (string) env('dtdc.base_url', ''),
            '/'
        );

        $this->username = (string) env('dtdc.username', '');

        $this->password = (string) env('dtdc.password', '');
    }

    public function quote(array $shipment): array
    {
        $originPin = trim(
            (string) ($shipment['origin_pincode'] ?? '')
        );

        $destinationPin = trim(
            (string) ($shipment['destination_pincode'] ?? '')
        );

        $weightGrams = (int) (
            $shipment['weight_grams'] ?? 0
        );

        if (
            !preg_match('/^[1-9][0-9]{5}$/', $originPin) ||
            !preg_match('/^[1-9][0-9]{5}$/', $destinationPin) ||
            $weightGrams <= 0
        ) {
            return [
                'success' => false,
                'status' => 'error',
                'serviceable' => false,
                'message' => 'Invalid DTDC shipment information.',
            ];
        }

        if (
            $this->baseUrl === '' ||
            $this->username === '' ||
            $this->password === ''
        ) {
            return [
                'success' => false,
                'status' => 'error',
                'serviceable' => false,
                'message' => 'DTDC API credentials are not configured.',
            ];
        }

        /*
         * DTDC API integration goes here.
         *
         * 1. Authenticate.
         * 2. Check pickup PIN serviceability.
         * 3. Check delivery PIN serviceability.
         * 4. Obtain rate using actual chargeable weight.
         * 5. Map the documented API response.
         *
         * Do not invent endpoint URLs or request fields.
         */

        return [
            'success' => false,
            'status' => 'error',
            'serviceable' => false,
            'message' => 'DTDC API request is not implemented yet.',
        ];
    }

    public function createShipment(array $shipment): array
    {
        return [
            'success' => false,
            'message' => 'DTDC booking API is not implemented.',
        ];
    }

    public function cancelShipment(string $awb): array
    {
        return [
            'success' => false,
            'message' => 'DTDC cancellation API is not implemented.',
        ];
    }

    public function track(string $awb): array
    {
        return [
            'success' => false,
            'message' => 'DTDC tracking API is not implemented.',
        ];
    }
}
