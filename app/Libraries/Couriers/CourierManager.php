<?php

namespace App\Libraries\Couriers;

class CourierManager
{
    private array $couriers = [];

    private array $quoteOutcomes = [];

    private array $quotes = [];

    private array $priority = [
        'dtdc',
        // 'shadowfax',
    ];

    public function register(
        string $name,
        CourierInterface $courier
    ): void {
        $this->couriers[strtolower(trim($name))] = $courier;
    }

    /**
     * Check DTDC and Shadowfax first.
     *
     * Rules:
     * 1. If one or both primary couriers return valid quotes,
     *    use the cheapest valid primary quote.
     * 2. If neither returns a valid quote for any reason,
     *    attempt India Post.
     * 3. If India Post also fails, return no quote.
     */
    

public function getQuotes(array $shipment): array
{
    $this->quotes = [];
    $this->quoteOutcomes = [];

    // Check enabled primary couriers.
    foreach ($this->priority as $name) {

        if (!isset($this->couriers[$name])) {
            $this->setOutcome(
                $name,
                'not_enabled',
                'Courier provider is not enabled for quoting.'
            );

            continue;
        }

        $this->checkCourier($name, $shipment);
    }

    // If a primary courier returned a valid price,
    // use its quotation(s).
    foreach ($this->quotes as $quote) {

        if (
            in_array(
                strtolower($quote['courier'] ?? ''),
                $this->priority,
                true
            )
        ) {
            return $this->quotes;
        }
    }

    // No valid primary quotation.
    // Try India Post even if DTDC returned a technical error,
    // serviceability-only response, or no quotation.
    if (!isset($this->couriers['india_post'])) {

        $this->setOutcome(
            'india_post',
            'not_enabled',
            'India Post quote provider is not enabled.'
        );

        return $this->quotes;
    }

    $this->checkCourier('india_post', $shipment);

    return $this->quotes;
}



    /**
     * Safely execute and validate a courier quote.
     */
    private function checkCourier(
        string $name,
        array $shipment
    ): void {

        try {

            $result = $this->couriers[$name]->quote($shipment);

            if (!is_array($result)) {

                $this->setOutcome(
                    $name,
                    'error',
                    'Courier returned an invalid response.'
                );

                return;
            }

            $status = strtolower(
                trim((string) ($result['status'] ?? 'error'))
            );

            // DTDC confirms serviceability but has no shipping rate.
            if (
                $status === 'error' &&
                !empty($result['serviceable'])
            ) {

                $this->setOutcome(
                    $name,
                    'serviceable_no_rate',
                    $result['message'] ??
                        'Courier is serviceable, but rate is unavailable.',
                    [
                        'origin_pincode' => $result['origin_pincode'] ?? null,
                        'destination_pincode' => $result['destination_pincode'] ?? null,
                        'cod_serviceable' => $result['cod_serviceable'] ?? false,
                        'available_services' => $result['available_services'] ?? [],
                    ]
                );

                return;
            }

            // Confirmed unserviceability.
            if ($status === 'unserviceable') {

                $this->setOutcome(
                    $name,
                    'unserviceable',
                    $result['message'] ?? 'Courier service is unavailable.'
                );

                return;
            }

            // API, configuration or technical error.
            if (
                $status === 'error' ||
                $status === 'not_enabled'
            ) {

                $this->setOutcome(
                    $name,
                    $status,
                    $result['message'] ?? 'Courier quote failed.'
                );

                return;
            }

            // A usable quote must have all required fields.
            if (
                $status !== 'serviceable' ||
                empty($result['success']) ||
                empty($result['serviceable']) ||
                !isset($result['shipping']) ||
                !is_numeric($result['shipping']) ||
                !isset($result['customer_cost']) ||
                !is_numeric($result['customer_cost'])
            ) {

                $this->setOutcome(
                    $name,
                    'error',
                    'Courier response failed validation.'
                );

                return;
            }

            $shipping = (float) $result['shipping'];

            $customerCost = (float) $result['customer_cost'];

            if (
                !is_finite($shipping) ||
                !is_finite($customerCost) ||
                $shipping < 0 ||
                $customerCost < 0 ||
                $customerCost > $shipping
            ) {

                $this->setOutcome(
                    $name,
                    'error',
                    'Courier returned invalid shipping amounts.'
                );

                return;
            }

            // Normalize the valid quote.
            $result['courier'] = $name;

            $result['shipping'] = round($shipping, 2);

            $result['customer_cost'] = round(
                $customerCost,
                2
            );

            $this->quotes[] = $result;

            $this->setOutcome(
                $name,
                'serviceable',
                'Courier returned a valid shipping quote.'
            );

        } catch (\Throwable $e) {

            $this->setOutcome(
                $name,
                'error',
                'Courier quote failed due to a system error.'
            );

            log_message(
                'error',
                "Courier quote failed [{$name}]: "
                . $e->getMessage()
            );
        }
    }

    /**
     * Save courier result for admin diagnostics.
     */
    private function setOutcome(
        string $name,
        string $status,
        string $message,
        array $details = []
    ): void {

        $this->quoteOutcomes[$name] = [
            'status' => $status,
            'message' => $message,
            'details' => $details,
        ];
    }

    /**
     * Select the cheapest valid primary quote.
     *
     * If no primary quote exists, select India Post
     * when its local rate calculation is successful.
     */
    public function selectAutomatic(array $quotes): ?array
    {
        $primaryQuotes = [];

        foreach ($quotes as $quote) {

            $courier = strtolower(
                trim((string) ($quote['courier'] ?? ''))
            );

            if (in_array($courier, $this->priority, true)) {
                $primaryQuotes[] = $quote;
            }
        }

        // Primary courier has at least one valid quotation.
        if (!empty($primaryQuotes)) {

            usort(
                $primaryQuotes,
                static fn($a, $b) =>
                    (float) $a['shipping'] <=> (float) $b['shipping']
            );

            $selected = $primaryQuotes[0];

            $selected['selection_reason'] =
                'Lowest actual shipping price among available DTDC and Shadowfax quotes.';

            return $selected;
        }

        // No usable primary quotation.
        // Select India Post if it returned a valid quote.
        foreach ($quotes as $quote) {

            if (
                strtolower(
                    trim((string) ($quote['courier'] ?? ''))
                ) === 'india_post'
            ) {

                $selected = $quote;

                $selected['selection_reason'] =
                    'DTDC and Shadowfax did not provide a usable quote. India Post fallback selected.';

                return $selected;
            }
        }

        // No valid courier quotation.
        return null;
    }

    public function getCourier(string $name): ?CourierInterface
    {
        return $this->couriers[strtolower(trim($name))] ?? null;
    }

    public function getQuoteOutcomes(): array
    {
        return $this->quoteOutcomes;
    }
}
