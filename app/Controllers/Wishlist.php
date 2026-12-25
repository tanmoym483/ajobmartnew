<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\CustomerWishlistModel;

class Wishlist extends BaseController
{
    protected CustomerWishlistModel $wishlistModel;
    protected $layout = 'layouts/defaultcart';


    public function __construct()
    {
        $this->wishlistModel = new CustomerWishlistModel();
    }

    private function customerId(): int
    {
        if (!session()->get('ajobmart_customer_logged_in')) {
            return 0;
        }

        return (int) session()->get('ajobmart_customer_db_id');
    }

    private function jsonResponse(
        bool $success,
        string $message,
        array $extra = [],
        int $status = 200
    ) {
        return $this->response
            ->setStatusCode($status)
            ->setJSON(array_merge([
                'success'  => $success,
                'message'  => $message,
                'csrfHash' => csrf_hash(),
            ], $extra));
    }

    private function validProduct(int $productId): bool
    {
        return $this->db->table('ajobmart_products')
            ->where('id', $productId)
            ->where('status', 'active')
            ->where('approval_status', 'approved')
            ->countAllResults() > 0;
    }

    /**
     * Wishlist page
     */
    public function index()
    {
        return $this->view('customer/wishlist', [
            'pageTitle' => 'My Wishlist',
        ]);
    }

    /**
     * Fetch wishlist products.
     */
    public function fetch()
    {
        $customerId = $this->customerId();

        if (!$customerId) {
            return $this->jsonResponse(
                true,
                'Guest wishlist',
                [
                    'loggedIn' => false,
                    'products' => [],
                    'count'    => 0,
                ]
            );
        }

        $products = $this->wishlistModel
            ->getCustomerWishlist($customerId);

        return $this->jsonResponse(
            true,
            'Wishlist loaded successfully.',
            [
                'loggedIn'   => true,
                'products'   => $products,
                'product_ids' => $this->wishlistModel
                    ->getWishlistProductIds($customerId),
                'count'      => count($products),
            ]
        );
    }

    /**
     * Add or remove a product.
     */
    public function toggle()
    {
        $productId = (int) $this->request->getPost('product_id');

        if (!$productId || !$this->validProduct($productId)) {
            return $this->jsonResponse(
                false,
                'This product is unavailable.',
                [],
                404
            );
        }

        $customerId = $this->customerId();

        // Guest users manage wishlist in browser localStorage.
        if (!$customerId) {
            return $this->jsonResponse(
                true,
                'Guest wishlist can be updated.',
                [
                    'loggedIn' => false,
                ]
            );
        }

        if ($this->wishlistModel->isWishlisted($customerId, $productId)) {
            $this->wishlistModel->removeProduct($customerId, $productId);
            $added = false;
            $message = 'Removed from wishlist.';
        } else {
            $this->wishlistModel->addProduct($customerId, $productId);
            $added = true;
            $message = 'Added to wishlist.';
        }

        return $this->jsonResponse(
            true,
            $message,
            [
                'added' => $added,
                'count' => $this->wishlistModel->getWishlistCount($customerId),
            ]
        );
    }

    /**
     * Merge guest wishlist into customer wishlist after login.
     */
    public function syncGuestWishlist()
    {
        $customerId = $this->customerId();

        if (!$customerId) {
            return $this->jsonResponse(
                false,
                'Please log in first.',
                [],
                401
            );
        }

        $json = $this->request->getJSON(true) ?? [];
        $productIds = $json['product_ids'] ?? [];

        if (is_string($productIds)) {
            $productIds = json_decode($productIds, true) ?? [];
        }

        if (!is_array($productIds)) {
            return $this->jsonResponse(
                false,
                'Invalid wishlist data.',
                [],
                400
            );
        }

        $productIds = array_unique(array_filter(
            array_map('intval', $productIds),
            static fn($id) => $id > 0
        ));

        $this->db->transStart();

        foreach ($productIds as $productId) {
            if (!$this->validProduct($productId)) {
                continue;
            }

            $this->wishlistModel->addProduct($customerId, $productId);
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return $this->jsonResponse(
                false,
                'Could not synchronize wishlist.',
                [],
                500
            );
        }

        return $this->jsonResponse(
            true,
            'Wishlist synchronized successfully.',
            [
                'count' => $this->wishlistModel->getWishlistCount($customerId),
            ]
        );
    }

    /**
     * Remove product from wishlist.
     */
    public function remove()
    {
        $customerId = $this->customerId();
        $productId  = (int) $this->request->getPost('product_id');

        if (!$customerId) {
            return $this->jsonResponse(
                false,
                'Please log in first.',
                [],
                401
            );
        }

        if (!$productId) {
            return $this->jsonResponse(
                false,
                'Invalid product.',
                [],
                400
            );
        }

        $this->wishlistModel->removeProduct($customerId, $productId);

        return $this->jsonResponse(
            true,
            'Product removed from wishlist.',
            [
                'count' => $this->wishlistModel->getWishlistCount($customerId),
            ]
        );
    }

    
/**
 * Fetch guest wishlist products.
 */
public function guestProducts()
{
    // Read form-urlencoded POST data from aj-wishlist.js
    $productIds = $this->request->getPost('product_ids');

    if (is_string($productIds)) {
        $productIds = json_decode($productIds, true);
    }

    if (!is_array($productIds)) {
        return $this->jsonResponse(
            false,
            'Invalid product data.',
            [],
            400
        );
    }

    $productIds = array_values(array_unique(array_filter(
        array_map('intval', $productIds),
        static fn($id) => $id > 0
    )));

    if (empty($productIds)) {
        return $this->jsonResponse(
            true,
            'No products found.',
            [
                'products' => [],
                'count' => 0
            ]
        );
    }

    // try {?
    $builder = $this->db->table('ajobmart_products p');

    $builder->select("
        p.id AS product_id,
        p.product_name,
        p.listing_price,
        p.selling_price,
        p.mrp,
        p.shipping_allowance,
        p.stock_quantity,
        p.min_order_quantity,
        (
            SELECT pi.image_path
            FROM ajobmart_product_images pi
            WHERE pi.product_id = p.id
            ORDER BY pi.is_primary DESC,
                    pi.sort_order ASC,
                    pi.id ASC
            LIMIT 1
        ) AS image_path
    ", false);

    $builder->whereIn('p.id', $productIds);
    $builder->where('p.status', 'active');
    $builder->where('p.approval_status', 'approved');

    $products = $builder->get()->getResultArray();

// } catch (\Throwable $e) {

//     log_message(
//         'error',
//         'Guest Wishlist Error: ' . $e->getMessage()
//     );

//     log_message(
//         'error',
//         'Guest Wishlist File: ' . $e->getFile()
//         . ' Line: ' . $e->getLine()
//     );

//     return $this->jsonResponse(
//         false,
//         'Unable to load wishlist products.',
//         [],
//         500
//     );
// }

    foreach ($products as &$product) {

        $imagePath = trim(
            (string) ($product['image_path'] ?? '')
        );

        $product['image_url'] = $imagePath !== ''
            ? site_url(
                'shared-images/' . ltrim($imagePath, '/')
            )
            : base_url('assets/images/default-product.png');
    }

    unset($product);

    // Preserve guest wishlist ordering.
    $order = array_flip($productIds);

    usort($products, static function ($a, $b) use ($order) {
        return ($order[(int) $a['product_id']] ?? PHP_INT_MAX)
            <=>
            ($order[(int) $b['product_id']] ?? PHP_INT_MAX);
    });

    return $this->jsonResponse(
        true,
        'Guest wishlist loaded.',
        [
            'products' => $products,
            'count' => count($products)
        ]
    );
}

}
