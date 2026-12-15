<?php

namespace App\Libraries\Couriers;

use CodeIgniter\HTTP\CURLRequest;

class ShadowfaxCourier implements CourierInterface
{
    private string $baseUrl;
    private string $apiToken;
    private string $accountType;

    private CURLRequest $client;

    public function __construct()
    {
        $environment = strtolower(
            (string) env('SHADOWFAX_ENV', 'staging')
        );

        $this->baseUrl = rtrim(
            (string) env(
                $environment === 'production'
                    ? 'SHADOWFAX_PRODUCTION_URL'
                    : 'SHADOWFAX_STAGING_URL',
                ''
            ),
            '/'
        );

        $this->apiToken = trim(
            (string) env('SHADOWFAX_API_TOKEN', '')
        );

        $this->accountType = strtolower(
            trim((string) env('SHADOWFAX_ACCOUNT_TYPE', 'regular'))
        );

        if (!in_array($this->accountType, ['regular', 'surface'], true)) {
            $this->accountType = 'regular';
        }

        $this->client = service('curlrequest', [
            'timeout' => 20,
            'connect_timeout' => 10,
        ]);
    }

    /**
     * Check one PIN for one Shadowfax shipment leg.
     */
    private function checkPincode(
        string $pincode,
        string $serviceType,
        string $expectedTier
    ): array {
        if (!$this->apiToken || !$this->baseUrl) {
            return [
                'success' => false,
                'serviceable' => false,
                'message' => 'Shadowfax credentials are not configured.',
            ];
        }

        try {
            $response = $this->client->get(
                $this->baseUrl . '/v1/clients/serviceability/',
                [
                    'headers' => [
                        'Authorization' => 'Token ' . $this->apiToken,
                        'Accept' => 'application/json',
                    ],
                    'query' => [
                        'service' => $serviceType,
                        'pincodes' => $pincode,
                    ],
                    'http_errors' => false,
                ]
            );

            $statusCode = $response->getStatusCode();
            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            if ($statusCode !== 200 || !is_array($data)) {
                log_message(
                    'error',
                    'Shadowfax serviceability API error. '
                    . 'Service: ' . $serviceType
                    . ', PIN: ' . $pincode
                    . ', HTTP: ' . $statusCode
                    . ', Span ID: ' . $response->getHeaderLine('x_span_id')
                    . ', Response: ' . $body
                );

                return [
                    'success' => false,
                    'serviceable' => false,
                    'service_type' => $serviceType,
                    'pincode' => $pincode,
                    'message' => 'Shadowfax serviceability request failed.',
                ];
            }

            $matched = false;
            $availableServices = [];

            foreach ($data as $item) {
                if (
                    isset($item['code']) &&
                    (string) $item['code'] === $pincode
                ) {
                    $availableServices = $item['services'] ?? [];

                    if (
                        is_array($availableServices) &&
                        in_array($expectedTier, $availableServices, true)
                    ) {
                        $matched = true;
                    }

                    break;
                }
            }

            return [
                'success' => true,
                'serviceable' => $matched,
                'http_status' => $statusCode,
                'service_type' => $serviceType,
                'pincode' => $pincode,
                'required_tier' => $expectedTier,
                'available_services' => $availableServices,
                'raw_response' => $data,
                'message' => $matched
                    ? 'PIN is serviceable.'
                    : 'Required Shadowfax service is unavailable for this PIN.',
            ];

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Shadowfax API exception: ' . $e->getMessage()
            );

            return [
                'success' => false,
                'serviceable' => false,
                'service_type' => $serviceType,
                'pincode' => $pincode,
                'message' => 'Unable to connect to Shadowfax.',
            ];
        }
    }

    /**
     * Check all three legs of a marketplace shipment.
     */
    public function checkServiceability(array $shipment): array
    {
        $origin = trim(
            (string) ($shipment['origin_pincode'] ?? '')
        );

        $destination = trim(
            (string) ($shipment['destination_pincode'] ?? '')
        );

        if (
            !preg_match('/^[1-9][0-9]{5}$/', $origin) ||
            !preg_match('/^[1-9][0-9]{5}$/', $destination)
        ) {
            return [
                'success' => false,
                'serviceable' => false,
                'message' => 'Invalid shipment PIN codes.',
            ];
        }

        /*
         * Shadowfax service tiers depend on account type.
         */
        if ($this->accountType === 'surface') {
            $pickupTier = 'Surface_Mkt';
            $sellerDeliveryTier = 'Surface_RTS';
            $customerDeliveryTier = 'Surface';
        } else {
            $pickupTier = 'Marketplace';
            $sellerDeliveryTier = 'RTS';
            $customerDeliveryTier = 'Regular';
        }

        /*
         * LEG 1: Seller pickup.
         */
        $pickup = $this->checkPincode(
            $origin,
            'seller_pickup',
            $pickupTier
        );

        /*
         * LEG 2: Seller return/delivery.
         * The seller PIN is used as the return destination.
         */
        $sellerDelivery = $this->checkPincode(
            $origin,
            'seller_delivery',
            $sellerDeliveryTier
        );

        /*
         * LEG 3: Customer delivery.
         */
        $customerDelivery = $this->checkPincode(
            $destination,
            'customer_delivery',
            $customerDeliveryTier
        );

        $allRequestsSuccessful =
            !empty($pickup['success']) &&
            !empty($sellerDelivery['success']) &&
            !empty($customerDelivery['success']);

        $allLegsServiceable =
            !empty($pickup['serviceable']) &&
            !empty($sellerDelivery['serviceable']) &&
            !empty($customerDelivery['serviceable']);

        return [
            'success' => $allRequestsSuccessful,
            'serviceable' => (
                $allRequestsSuccessful &&
                $allLegsServiceable
            ),

            'courier' => 'shadowfax',
            'account_type' => $this->accountType,

            'pickup_pincode' => $origin,
            'delivery_pincode' => $destination,

            'pickup' => $pickup,
            'seller_delivery' => $sellerDelivery,
            'customer_delivery' => $customerDelivery,

            'message' => !$allRequestsSuccessful
                ? 'One or more Shadowfax API requests failed.'
                : (
                    $allLegsServiceable
                        ? 'All three Shadowfax shipment legs are serviceable.'
                        : 'One or more Shadowfax shipment legs are not serviceable.'
                ),
        ];
    }

    /**
     * Pricing will be connected after receiving
     * the Shadowfax rate card or quotation API.
     */
    
public function quote(array $shipment): array
{
    $originPin = trim(
        (string) ($shipment['origin_pincode'] ?? '')
    );

    $destinationPin = trim(
        (string) ($shipment['destination_pincode'] ?? '')
    );

    $weightGrams = (int) ($shipment['weight_grams'] ?? 0);

    if (
        !preg_match('/^[1-9][0-9]{5}$/', $originPin) ||
        !preg_match('/^[1-9][0-9]{5}$/', $destinationPin) ||
        $weightGrams <= 0
    ) {
        return [
            'success' => false,
            'serviceable' => false,
            'courier' => 'shadowfax',
            'message' => 'Invalid Shadowfax shipment information.',
        ];
    }

    if (!$this->apiToken || !$this->baseUrl) {
        return [
            'success' => false,
            'serviceable' => false,
            'courier' => 'shadowfax',
            'message' => 'Shadowfax credentials are not configured.',
        ];
    }

    // Official rate calculator currently documents standard Regular service.
    if ($this->accountType !== 'regular') {
        return [
            'success' => false,
            'serviceable' => false,
            'courier' => 'shadowfax',
            'message' => 'Shadowfax rate calculator currently supports Regular accounts. Please confirm Surface pricing with Shadowfax.',
        ];
    }

    // Convert grams to kilograms.
    $weightKg = round($weightGrams / 1000, 3);

    $payload = [
        'origin_pincode' => (int) $originPin,
        'destination_pincode' => (int) $destinationPin,
        'weight' => $weightKg,
        'service' => 'forward',
    ];

    try {
        $response = $this->client->post(
            $this->baseUrl . '/v1/clients/rate_calculator/',
            [
                'headers' => [
                    'Authorization' => 'Token ' . $this->apiToken,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
                'http_errors' => false,
            ]
        );

        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();
        $data = json_decode($body, true);

        if ($statusCode !== 200 || !is_array($data)) {
            log_message(
                'error',
                'Shadowfax rate API failed. HTTP: '
                . $statusCode . ', Response: ' . $body
            );

            return [
                'success' => false,
                'serviceable' => false,
                'courier' => 'shadowfax',
                'http_status' => $statusCode,
                'message' => 'Unable to fetch Shadowfax shipping rate.',
            ];
        }

        // Shadowfax can return HTTP 200 even when no rate exists.
        if (
            strtolower(trim((string) ($data['message'] ?? '')))
            !== 'success' ||
            !is_numeric($data['shipping_rate'] ?? null) ||
            !is_numeric($data['gst'] ?? null)
        ) {
            return [
                'success' => true,
                'serviceable' => false,
                'courier' => 'shadowfax',
                'origin_pincode' => $originPin,
                'destination_pincode' => $destinationPin,
                'weight_kg' => $weightKg,
                'zone' => $data['zone'] ?? null,
                'shipping_rate' => null,
                'gst' => null,
                'total_amount' => null,
                'raw_response' => $data,
                'message' => $data['message']
                    ?? 'Shadowfax rate is not available for this PIN pair.',
            ];
        }

        $shippingRate = (float) $data['shipping_rate'];
        $gst = (float) $data['gst'];
        $totalAmount = round($shippingRate + $gst, 2);

        return [
            'success' => true,
            'serviceable' => true,
            'courier' => 'shadowfax',

            'origin_pincode' => $originPin,
            'destination_pincode' => $destinationPin,
            'weight_kg' => $weightKg,

            'zone' => $data['zone'] ?? null,

            // Rate before GST
            'shipping_rate' => $shippingRate,

            // GST returned by Shadowfax
            'gst' => $gst,

            // Total rate including GST
            'total_amount' => $totalAmount,

            'raw_response' => $data,
            'message' => 'Shadowfax shipping rate fetched successfully.',
        ];

    } catch (\Throwable $e) {
        log_message(
            'error',
            'Shadowfax rate API exception: ' . $e->getMessage()
        );

        return [
            'success' => false,
            'serviceable' => false,
            'courier' => 'shadowfax',
            'message' => 'Unable to connect to Shadowfax rate API.',
        ];
    }
}


    public function createShipment(array $shipment): array
    {
        return [
            'success' => false,
            'message' => 'Shadowfax shipment booking is not configured.',
        ];
    }

    public function cancelShipment(string $awb): array
    {
        return [
            'success' => false,
            'message' => 'Shadowfax cancellation is not configured.',
        ];
    }

    public function track(string $awb): array
    {
        return [
            'success' => false,
            'message' => 'Shadowfax tracking is not configured.',
        ];
    }
}
