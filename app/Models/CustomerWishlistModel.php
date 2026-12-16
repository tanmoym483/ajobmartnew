<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerWishlistModel extends Model
{
    protected $table            = 'ajobmart_customer_wishlist';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'customer_id',
        'product_id',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * Get customer wishlist with product information.
     */
    
    
public function getCustomerWishlist(int $customerId): array
{
    $products = $this->db->table('ajobmart_customer_wishlist w')
        ->select("
            w.id AS wishlist_id,
            w.product_id,
            w.created_at,
            p.product_name,
            p.listing_price,
            p.selling_price,
            p.mrp,
            p.stock_quantity,
            (
                SELECT pi.image_path
                FROM ajobmart_product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                LIMIT 1
            ) AS image_path
        ", false)
        ->join(
            'ajobmart_products p',
            'p.id = w.product_id',
            'inner'
        )
        ->where('w.customer_id', $customerId)
        ->where('p.status', 'active')
        ->where('p.approval_status', 'approved')
        ->orderBy('w.created_at', 'DESC')
        ->get()
        ->getResultArray();

    foreach ($products as &$product) {
        $imagePath = trim((string) ($product['image_path'] ?? ''));

        $product['image_url'] = $imagePath !== ''
            ? site_url('shared-images/' . ltrim($imagePath, '/'))
            : base_url('assets/images/default-product.png');
    }

    unset($product);

    return $products;
}



    /**
     * Get saved product IDs.
     */
    public function getWishlistProductIds(int $customerId): array
    {
        $rows = $this->db->table($this->table)
            ->select('product_id')
            ->where('customer_id', $customerId)
            ->get()
            ->getResultArray();

        return array_map(
            'intval',
            array_column($rows, 'product_id')
        );
    }

    /**
     * Check whether product is wishlisted.
     */
    public function isWishlisted(
        int $customerId,
        int $productId
    ): bool {
        return $this->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->countAllResults() > 0;
    }

    /**
     * Add product without creating duplicates.
     */
    public function addProduct(
        int $customerId,
        int $productId
    ): bool {
        if ($this->isWishlisted($customerId, $productId)) {
            return true;
        }

        return (bool) $this->insert([
            'customer_id' => $customerId,
            'product_id'  => $productId,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Remove product.
     */
    public function removeProduct(
        int $customerId,
        int $productId
    ): bool {
        return $this->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->delete();
    }

    /**
     * Get wishlist count.
     */
    public function getWishlistCount(int $customerId): int
    {
        return $this->where('customer_id', $customerId)
            ->countAllResults();
    }
}
