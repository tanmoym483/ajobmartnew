<?php

namespace App\Models;

use CodeIgniter\Model;

class CartModel extends Model
{
    protected $table            = 'ajobmart_cart_items';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'customer_id',
        'product_id',
        'quantity',
        'wow_offer_applied',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get all cart items for a customer.
     */
    public function getCustomerCart(int $customerId): array
    {
        return $this->db->table('ajobmart_cart_items c')
            ->select([
                'c.id AS cart_item_id',
                'c.product_id',
                'c.quantity',
                'p.product_name',
                'p.listing_price',
                'p.mrp',
                'p.stock_quantity',
                'p.selling_price',
                'p.shipping_allowance',
                'p.min_order_quantity',
                'p.status',
                'p.approval_status',
                'c.wow_offer_applied',
                '(
                    SELECT pi.image_path
                    FROM ajobmart_product_images pi
                    WHERE pi.product_id = p.id
                    ORDER BY pi.is_primary DESC,
                            pi.sort_order ASC,
                            pi.id ASC
                    LIMIT 1
                ) AS image_path',
            ])
            ->join(
                'ajobmart_products p',
                'p.id = c.product_id'
            )
            ->where('c.customer_id', $customerId)
            ->orderBy('c.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Find a customer's cart item for a product.
     */
    public function findCustomerProduct(
        int $customerId,
        int $productId
    ): ?array {
        $item = $this->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->first();

        return $item ?: null;
    }

    /**
     * Calculate the total quantity of items in the cart.
     */
    public function getCustomerCartCount(int $customerId): int
    {
        $row = $this->selectSum('quantity', 'total_quantity')
            ->where('customer_id', $customerId)
            ->first();

        return (int) ($row['total_quantity'] ?? 0);
    }

    public function clearCustomerCart(int $customerId): bool
    {
         if ($customerId <= 0) {
                return false;
            }

            return $this->where('customer_id', $customerId)->delete();
    }

    
    public function syncGuestCart(int $customerId, array $guestItems): bool
    {
        $this->db->transStart();

        foreach ($guestItems as $item) {

            $productId = (int) (
                $item['product_id']
                ?? $item['productId']
                ?? $item['id']
                ?? 0
            );

            $quantity = max(
                1,
                (int) ($item['quantity'] ?? $item['qty'] ?? 1)
            );

            // Read guest WOW offer status.
            $wowOfferApplied = (
                (int) ($item['wow_offer_applied'] ?? 0) === 1
            ) ? 1 : 0;

            if ($productId <= 0) {
                continue;
            }

            // Check whether product already exists in customer cart.
            $existing = $this->db->table('ajobmart_cart_items')
                ->where('customer_id', $customerId)
                ->where('product_id', $productId)
                ->get()
                ->getRowArray();

            if ($existing) {

                // Merge quantity and update WOW offer status.
                $this->db->table('ajobmart_cart_items')
                    ->where('id', $existing['id'])
                    ->update([
                        'quantity'          => (int) $existing['quantity'] + $quantity,
                        'wow_offer_applied' => $wowOfferApplied,
                        'updated_at'        => date('Y-m-d H:i:s'),
                    ]);

            } else {

                // Insert guest cart product into customer cart.
                $this->db->table('ajobmart_cart_items')->insert([
                    'customer_id'       => $customerId,
                    'product_id'        => $productId,
                    'quantity'          => $quantity,
                    'wow_offer_applied' => $wowOfferApplied,
                    'created_at'        => date('Y-m-d H:i:s'),
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function removeCustomerProducts(int $customerId, array $productIds): bool
{
    $productIds = array_values(array_filter(array_map('intval', $productIds)));

    if ($customerId <= 0 || empty($productIds)) {
        return false;
    }

    return (bool) $this->where('customer_id', $customerId)
        ->whereIn('product_id', $productIds)
        ->delete();
}

}
