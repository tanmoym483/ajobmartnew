<?php

namespace App\Libraries\Couriers;

class DtdcCourier implements CourierInterface
{
    private string $mode;
    private string $baseUrl;
    private string $cancelUrl;
    private string $apiKey;
    private string $customerCode;

    private string $trackingUrl;
    private string $trackingToken;

    private string $pincodeUrl;

    private string $labelCode;

    private string $rateUrl;

    private string $portalAccessToken;
    private string $portalCustomerUserId;
    private string $portalUserId;
    private string $portalOrganisationId;
    private string $portalApplicationType;
    private string $portalSubAccountId;

    public function __construct()
    {
        $this->mode = strtolower(
            trim((string) env('dtdc.mode', 'demo'))
        );

        if (!in_array($this->mode, ['demo', 'live'], true)) {
            throw new \RuntimeException(
                'Invalid DTDC mode. Use demo or live.'
            );
        }

        if ($this->mode === 'demo') {
            $this->baseUrl = rtrim(
                (string) env(
                    'dtdc.demo_base_url',
                    'https://alphademodashboardapi.shipsy.io'
                ),
                '/'
            );

            $this->cancelUrl = rtrim(
                (string) env(
                    'dtdc.demo_cancel_url',
                    'https://demodashboardapi.shipsy.in'
                ),
                '/'
            );

            $this->apiKey = trim(
                (string) env('dtdc.demo_api_key', '')
            );

            $this->customerCode = trim(
                (string) env('dtdc.demo_customer_code', '')
            );
        } else {
            $this->baseUrl = rtrim(
                (string) env(
                    'dtdc.live_base_url',
                    'https://pxapi.dtdc.in'
                ),
                '/'
            );

            $this->cancelUrl = $this->baseUrl;

            $this->apiKey = trim(
                (string) env('dtdc.live_api_key', '')
            );

            $this->customerCode = trim(
                (string) env('dtdc.live_customer_code', '')
            );
        }

        $this->trackingUrl = trim(
            (string) env(
                'dtdc.tracking_url',
                'https://blktracksvc.dtdc.com/dtdc-api/rest/JSONCnTrk/getTrackDetails'
            )
        );

        $this->trackingToken = trim(
            (string) env('dtdc.tracking_token', '')
        );

        $this->pincodeUrl = trim(
            (string) env(
                'dtdc.pincode_url',
                'https://smarttrack-ctbsplus.dtdc.com/ratecalapi/PincodeApiCall'
            )
        );

        $this->labelCode = trim(
            (string) env('dtdc.label_code', 'SHIP_LABEL_4X6')
        );

        $this->rateUrl = trim(
            (string) env(
                'dtdc.rate_url',
                'https://obbv2prod.dtdc.in/tat/getBusinessTAT'
            )
        );

        $this->portalAccessToken = trim(
            (string) env('dtdc.portal_access_token', '')
        );

        $this->portalCustomerUserId = trim(
            (string) env('dtdc.portal_customer_user_id', '')
        );

        $this->portalUserId = trim(
            (string) env('dtdc.portal_user_id', '')
        );

        $this->portalOrganisationId = trim(
            (string) env('dtdc.portal_organisation_id', '1')
        );

        $this->portalApplicationType = trim(
            (string) env('dtdc.portal_application_type', 'customer-portal')
        );

        $this->portalSubAccountId = trim(
            (string) env('dtdc.portal_sub_account_id', 'null')
        );
    }

    /**
     * Check DTDC PIN-code serviceability.
     *
     * NOTE:
     * DTDC's supplied PIN API does not provide a rate endpoint.
     * This method does not calculate a shipping charge.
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
            'status' => 'error',
            'message' => 'Invalid DTDC shipment information.',
        ];
    }

    if (
        $this->rateUrl === '' ||
        $this->portalAccessToken === '' ||
        $this->portalCustomerUserId === '' ||
        $this->portalUserId === '' ||
        $this->customerCode === ''
    ) {
        return [
            'success' => false,
            'status' => 'not_enabled',
            'message' => 'DTDC rate API configuration is incomplete.',
        ];
    }

    // Convert grams to kilograms.
    $weightKg = $weightGrams / 1000;

    $weight = number_format($weightKg, 5, '.', '');

    // Dimensions are optional until package dimensions
    // are available from Ajobmart's shipment calculation.
    $length = isset($shipment['length'])
        ? (float) $shipment['length']
        : null;

    $width = isset($shipment['width'])
        ? (float) $shipment['width']
        : null;

    $height = isset($shipment['height'])
        ? (float) $shipment['height']
        : null;

    $piece = [
        'weight' => $weight,
        'height' => $height,
        'width' => $width,
        'length' => $length,
    ];

    $payload = [
        'weight' => $weight,
        'height' => $height,
        'width' => $width,
        'length' => $length,

        'srcPincode' => $originPin,
        'dstPincode' => $destinationPin,

        'calculateRate' => true,
        'clientCode' => $this->customerCode,

        'countryName' => 'INDIA',
        'courierType' => 'NON-DOCUMENT',

        'dstCity' => strtoupper(
            trim((string) ($shipment['destination_city'] ?? ''))
        ),

        'dstCountry' => 'INDIA',

        'dstStateName' => strtoupper(
            trim((string) ($shipment['destination_state'] ?? ''))
        ),

        'is_international' => false,

        'pieceDetails' => [$piece],

        'source' => 'CUSTOMER_PORTAL_SINGLE_V2',

        'srcCity' => strtoupper(
            trim((string) ($shipment['origin_city'] ?? ''))
        ),

        'srcStateName' => strtoupper(
            trim((string) ($shipment['origin_state'] ?? ''))
        ),
    ];

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'access-token: ' . $this->portalAccessToken,
        'application-type: ' . $this->portalApplicationType,
        'customer-user-id: ' . $this->portalCustomerUserId,
        'organisation-id: ' . $this->portalOrganisationId,
        'user-id: ' . $this->portalUserId,
        'sub-account-id: ' . $this->portalSubAccountId,
    ];

    $response = $this->sendRequest(
        'POST',
        $this->rateUrl,
        $payload,
        $headers,
        true
    );

    if (
        !$response['success'] ||
        !is_array($response['data'])
    ) {
        return [
            'success' => false,
            'status' => 'error',
            'message' => $response['message'] ?? 'DTDC rate calculation failed.',
            'http_code' => $response['http_code'] ?? null,
        ];
    }

    $data = $response['data'];

    if (
        strtoupper((string) ($data['status'] ?? '')) !== 'OK' ||
        !isset($data['data']) ||
        !is_array($data['data'])
    ) {
        return [
            'success' => false,
            'status' => 'error',
            'message' => 'DTDC returned an invalid rate response.',
        ];
    }

    $availableServices = [];

    foreach ($data['data'] as $item) {
        $rate = $item['rate'] ?? [];

        $components = $rate['domesticRateComponents'] ?? [];

        $rateStatus = strtolower(
            trim((string) ($components['status'] ?? ''))
        );

        $amount = $rate['amount'] ?? $components['amount'] ?? null;

        if (
            $rateStatus !== 'success' ||
            !is_numeric($amount) ||
            !is_finite((float) $amount) ||
            (float) $amount <= 0
        ) {
            continue;
        }

        $serviceType = trim(
            (string) ($item['serviceTypeId'] ?? $item['serviceType'] ?? '')
        );

        if ($serviceType === '') {
            continue;
        }

        $availableServices[] = [
            'courier' => 'dtdc',
            'service_name' => $item['serviceType'] ?? $serviceType,
            'service_type_id' => $serviceType,
            'service_code' => $item['serviceCode'] ?? null,

            'shipping' => round((float) $amount, 2),

            'tat' => $item['TAT'] ?? null,
            'edd' => $item['edd'] ?? null,

            'cod_serviceable' => (bool) (
                $item['isCodServiceable'] ?? false
            ),

            'rate_id' => $components['stdRateId'] ?? null,
        ];
    }

    if (empty($availableServices)) {
        return [
            'success' => false,
            'status' => 'error',
            'serviceable' => true,
            'message' => 'DTDC route is available, but no valid positive shipping rate was returned.',
            'available_services' => [],
        ];
    }

    // Cheapest valid DTDC service first.
    usort(
        $availableServices,
        static fn(array $a, array $b): int =>
            $a['shipping'] <=> $b['shipping']
    );

    $selected = $availableServices[0];

    $allowance = max(
        0,
        (float) ($shipment['shipping_allowance'] ?? 0)
    );

    $customerCost = max(
        0,
        round($selected['shipping'] - $allowance, 2)
    );

    return [
        'success' => true,
        'status' => 'serviceable',
        'serviceable' => true,

        'courier' => 'dtdc',

        // Selected cheapest service.
        'shipping' => $selected['shipping'],
        'customer_cost' => $customerCost,

        'service_name' => $selected['service_name'],
        'service_type_id' => $selected['service_type_id'],
        'service_code' => $selected['service_code'],

        'tat' => $selected['tat'],
        'edd' => $selected['edd'],
        'cod_serviceable' => $selected['cod_serviceable'],

        // Keep all valid services for later customer selection.
        'available_services' => $availableServices,

        'origin_pincode' => $originPin,
        'destination_pincode' => $destinationPin,

        'message' => 'DTDC shipping rates calculated successfully.',
    ];
}


    /**
     * Create DTDC shipment using Softdata Upload API.
     *
     * Expected input:
     * $shipment['consignments'] = [
     *     [ ... DTDC documented consignment fields ... ]
     * ];
     */
    public function createShipment(array $shipment): array
    {
        if (!$this->checkLiveSafety()) {
            return [
                'success' => false,
                'message' => 'DTDC live booking is disabled in this environment.',
            ];
        }

        if (!$this->checkBookingCredentials()) {
            return [
                'success' => false,
                'message' => 'DTDC API key or customer code is not configured.',
            ];
        }

        $consignments = $shipment['consignments'] ?? null;

        if (
            !is_array($consignments) ||
            empty($consignments)
        ) {
            return [
                'success' => false,
                'message' => 'DTDC consignments payload is missing.',
            ];
        }

        foreach ($consignments as $consignment) {
            if (
                !is_array($consignment) ||
                empty($consignment['origin_details']) ||
                empty($consignment['destination_details'])
            ) {
                return [
                    'success' => false,
                    'message' => 'Invalid DTDC consignment details.',
                ];
            }
        }

        $url = $this->baseUrl .
            '/api/customer/integration/consignment/softdata';

        $response = $this->sendRequest(
            'POST',
            $url,
            [
                'consignments' => $consignments,
            ],
            $this->apiHeaders(),
            true
        );

        return [
            'success' => $response['success'],
            'message' => $response['message'],
            'mode' => $this->mode,
            'response' => $response['data'],
        ];
    }

    /**
     * Cancel DTDC shipment.
     */
    public function cancelShipment(string $awb): array
    {
        if (!$this->checkLiveSafety()) {
            return [
                'success' => false,
                'message' => 'DTDC live cancellation is disabled in this environment.',
            ];
        }

        if (!$this->checkBookingCredentials()) {
            return [
                'success' => false,
                'message' => 'DTDC API key or customer code is not configured.',
            ];
        }

        $awb = trim($awb);

        if ($awb === '') {
            return [
                'success' => false,
                'message' => 'AWB number is required.',
            ];
        }

        $url = $this->cancelUrl .
            '/api/customer/integration/consignment/cancel';

        $response = $this->sendRequest(
            'POST',
            $url,
            [
                'AWBNo' => [$awb],
                'customerCode' => $this->customerCode,
            ],
            $this->apiHeaders(),
            true
        );

        return [
            'success' => $response['success'],
            'message' => $response['message'],
            'awb' => $awb,
            'response' => $response['data'],
        ];
    }

    /**
     * Track DTDC AWB.
     *
     * The supplied tracking endpoint is LIVE only.
     */
    public function track(string $awb): array
    {
        $awb = trim($awb);

        if ($awb === '') {
            return [
                'success' => false,
                'message' => 'AWB number is required.',
            ];
        }

        if ($this->trackingUrl === '' || $this->trackingToken === '') {
            return [
                'success' => false,
                'message' => 'DTDC tracking credentials are not configured.',
            ];
        }

        $response = $this->sendRequest(
            'POST',
            $this->trackingUrl,
            [
                'TrkType' => 'cnno',
                'strcnno' => $awb,
                'addtnlDtl' => 'Y',
            ],
            [
                'Content-Type: application/json',
                'Accept: application/json',
                'x-access-token: ' . $this->trackingToken,
            ],
            true
        );

        return [
            'success' => $response['success'],
            'message' => $response['message'],
            'awb' => $awb,
            'response' => $response['data'],
        ];
    }

    /**
     * Download DTDC shipping label.
     *
     * Returns the original response body.
     * Confirm whether your live account expects pdf or base64.
     */
    public function downloadLabel(
        string $referenceNumber,
        string $format = 'pdf'
    ): array {
        if (!$this->checkBookingCredentials()) {
            return [
                'success' => false,
                'message' => 'DTDC API key is not configured.',
            ];
        }

        $referenceNumber = trim($referenceNumber);

        if ($referenceNumber === '') {
            return [
                'success' => false,
                'message' => 'Shipment reference number is required.',
            ];
        }

        if (!in_array($format, ['pdf', 'base64'], true)) {
            return [
                'success' => false,
                'message' => 'Invalid label format.',
            ];
        }

        $query = http_build_query([
            'reference_number' => $referenceNumber,
            'label_code' => $this->labelCode,
            'label_format' => $format,
        ]);

        $url = $this->baseUrl .
            '/api/customer/integration/consignment/shippinglabel/stream?' .
            $query;

        $response = $this->sendRequest(
            'GET',
            $url,
            null,
            $this->apiHeaders(),
            false
        );

        return [
            'success' => $response['success'],
            'message' => $response['message'],
            'reference_number' => $referenceNumber,
            'format' => $format,
            'data' => $response['raw'],
            'content_type' => $response['content_type'] ?? null,
        ];
    }

    /**
     * Common DTDC API headers.
     */
    private function apiHeaders(): array
    {
        return [
            'Content-Type: application/json',
            'Accept: application/json',
            'api-key: ' . $this->apiKey,
        ];
    }

    /**
     * Check API credentials.
     */
    private function checkBookingCredentials(): bool
    {
        return (
            $this->baseUrl !== '' &&
            $this->apiKey !== '' &&
            $this->customerCode !== ''
        );
    }

    /**
     * Prevent accidental live booking from local/staging.
     */
    private function checkLiveSafety(): bool
    {
        if ($this->mode === 'demo') {
            return true;
        }

        return ENVIRONMENT === 'production';
    }

    /**
     * Common HTTP request handler.
     */
    private function sendRequest(
        string $method,
        string $url,
        ?array $payload = null,
        array $headers = [],
        bool $jsonResponse = true
    ): array {
        if (!function_exists('curl_init')) {
            return [
                'success' => false,
                'message' => 'PHP cURL extension is not enabled.',
                'data' => null,
                'raw' => null,
            ];
        }

        $curl = curl_init();

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
        ];

        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode(
                $payload,
                JSON_UNESCAPED_SLASHES
            );
        }

        curl_setopt_array($curl, $options);

        $raw = curl_exec($curl);

        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        $contentType = curl_getinfo(
            $curl,
            CURLINFO_CONTENT_TYPE
        );

        curl_close($curl);

        if ($raw === false) {
            return [
                'success' => false,
                'message' => 'DTDC connection failed: ' . $curlError,
                'data' => null,
                'raw' => null,
            ];
        }

        $decoded = json_decode($raw, true);

        $data = json_last_error() === JSON_ERROR_NONE
            ? $decoded
            : $raw;

        if ($httpCode < 200 || $httpCode >= 300) {
            return [
                'success' => false,
                'message' => 'DTDC API returned HTTP ' . $httpCode,
                'data' => $data,
                'raw' => $raw,
                'content_type' => $contentType,
                'http_code' => $httpCode,
            ];
        }

        return [
            'success' => true,
            'message' => 'DTDC API request completed.',
            'data' => $data,
            'raw' => $raw,
            'content_type' => $contentType,
            'http_code' => $httpCode,
        ];
    }
}
