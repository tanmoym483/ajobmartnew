<?php

namespace App\Libraries\Couriers;

use App\Models\ShippingModel;
use Throwable;

class IndiaPostCourier implements CourierInterface
{
    private ShippingModel $shippingModel;

    public function __construct()
    {
        $this->shippingModel = new ShippingModel();
    }

    /**
     * Get an India Post quote using the existing rate model.
     *
     * Required:
     * origin_pincode, destination_pincode, weight_grams
     *
     * Optional:
     * shipping_allowance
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

        // Invalid input is an error, not confirmed unserviceability.
        if (
            !preg_match('/^[1-9][0-9]{5}$/', $originPin) ||
            !preg_match('/^[1-9][0-9]{5}$/', $destinationPin) ||
            $weightGrams <= 0
        ) {
            return [
                'success'      => false,
                'status'       => 'error',
                'serviceable'  => false,
                'courier'      => 'india_post',
                'message'      => 'Invalid PIN code or shipment weight.',
            ];
        }

        try {
            $zone = $this->shippingModel->resolveZone(
                $originPin,
                $destinationPin
            );

            // A missing zone means the local system could not determine
            // a valid rate zone. It does not prove India Post cannot deliver.
            if (!$zone) {
                return [
                    'success'     => false,
                    'status'      => 'error',
                    'serviceable' => false,
                    'courier'     => 'india_post',
                    'message'     => 'India Post shipping zone could not be determined. Please review the zone configuration.',
                ];
            }

            $rate = $this->shippingModel->calculateRate(
                $zone,
                $weightGrams
            );

            if (
                !is_array($rate) ||
                !isset($rate['shipping']) ||
                !is_numeric($rate['shipping'])
            ) {
                return [
                    'success'     => false,
                    'status'      => 'error',
                    'serviceable' => false,
                    'courier'     => 'india_post',
                    'message'     => 'No valid India Post rate is configured for this shipment.',
                ];
            }

            $shipping = (float) $rate['shipping'];

            if (!is_finite($shipping) || $shipping < 0) {
                return [
                    'success'     => false,
                    'status'      => 'error',
                    'serviceable' => false,
                    'courier'     => 'india_post',
                    'message'     => 'India Post returned an invalid shipping rate.',
                ];
            }

            $allowance = max(
                0,
                (float) ($shipment['shipping_allowance'] ?? 0)
            );

            return [
                'success'           => true,
                'status'            => 'serviceable',
                'serviceable'       => true,
                'courier'           => 'india_post',
                'courier_name'      => $rate['courier_name'] ?? 'India Post',
                'service_type'      => $rate['service_type'] ?? null,
                'zone_code'         => $rate['zone_code'] ?? null,
                'weight_grams'      => $weightGrams,
                'base_charge'       => $rate['base_charge'] ?? null,
                'gst_amount'        => $rate['gst_amount'] ?? null,
                'shipping'          => round($shipping, 2),
                'shipping_allowance'=> round($allowance, 2),
                'customer_cost'     => round(
                    max(0, $shipping - $allowance),
                    2
                ),
                'message'           => 'India Post estimate calculated.',
            ];

        } catch (Throwable $e) {
            log_message(
                'error',
                'India Post quote error: ' . $e->getMessage()
            );

            return [
                'success'     => false,
                'status'      => 'error',
                'serviceable' => false,
                'courier'     => 'india_post',
                'message'     => 'India Post quote could not be calculated due to a system error.',
            ];
        }
    }

    /**
     * India Post booking is not implemented yet.
     */
    public function createShipment(array $shipment): array
    {
        return [
            'success' => false,
            'message' => 'India Post shipment booking is not configured yet.',
        ];
    }

    public function cancelShipment(string $awb): array
    {
        return [
            'success' => false,
            'message' => 'India Post cancellation is not configured yet.',
        ];
    }

    public function track(string $awb): array
    {
        return [
            'success' => false,
            'message' => 'India Post tracking integration is not configured yet.',
        ];
    }
}
