<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ProductModel;


class ProductDetails extends BaseController
{
    protected $layout = 'layouts/defaultcart';

    protected $productModel;

    public function __construct()
    {
        $this->productModel = new ProductModel();
    }
    
    public function index($id)
    {
        $id = (int) $id;

        // Fetch product details.
        $product = $this->db
            ->table('ajobmart_products')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if (!$product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Product not found.'
            );
        }

        // Fetch all product images.
        // Fetch product images with primary image first.
        $images = $this->db
            ->table('ajobmart_product_images')
            ->where('product_id', $id)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // Fetch product attribute values and their attribute labels.
        $attributes = $this->db
            ->table('ajobmart_product_attribute_values pav')
            ->select('pav.attribute_id, pav.attribute_value')
            ->select('a.attribute_name, a.label')
            ->join(
                'ajobmart_category_attributes a',
                'a.id = pav.attribute_id',
                'left'
            )
            ->where('pav.product_id', $id)
            ->get()
            ->getResultArray();

        // Fetch saved WOW offer status for logged-in customer.
        $wowOfferApplied = 0;

        if (session()->get('ajobmart_customer_logged_in')) {
            $customerId = (int) session()->get('ajobmart_customer_db_id');

            if ($customerId > 0) {
                $cartItem = $this->db
                    ->table('ajobmart_cart_items')
                    ->select('wow_offer_applied')
                    ->where('customer_id', $customerId)
                    ->where('product_id', $id)
                    ->get()
                    ->getRowArray();

                $wowOfferApplied = (int) ($cartItem['wow_offer_applied'] ?? 0);
            }
        }

        return $this->view('products/details', [
            'product'         => $product,
            'images'          => $images,
            'attributes'      => $attributes,
            'wowOfferApplied' => $wowOfferApplied,
        ]);
    }


     /**
 * Display the common product listing page.
 */
public function sectionListing(string $section)
{
    $sections = [
        'mega-deals'  => 'Mega Deals',
        'wow-deals'   => 'AJOBMART WOW Deals',
        'top-offers'  => 'Top Offers',
        'trending'    => 'Trending Products',
        'popular'     => 'Popular Products',
        'under-99'    => 'Everything Under ₹99',
        'under-199'   => 'Products Under ₹199',
        'discount-30' => '30% OFF & More',
        'discount-50' => '50% OFF & More',
        'new-arrivals'=> 'New Arrivals',
    ];

    if (!isset($sections[$section])) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    return $this->view('products/section_listing', [
        'title'   => $sections[$section],
        'section' => $section,
    ]);
}

    /**
 * Fetch paginated products for the selected homepage section.
 */
    public function sectionProducts(string $section)
    {
        $allowedSections = [
            'mega-deals',
            'wow-deals',
            'top-offers',
            'trending',
            'popular',
            'under-99',
            'under-199',
            'discount-30',
            'discount-50',
            'new-arrivals',
        ];

        if (!in_array($section, $allowedSections, true)) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status'  => false,
                    'message' => 'Invalid product section.',
                ]);
        }

        $page = max(1, (int) $this->request->getGet('page'));

        $sortOptions = [
            'default',
            'price-low',
            'price-high',
            'newest',
            'discount',
        ];

        $sort = (string) $this->request->getGet('sort');

        if (!in_array($sort, $sortOptions, true)) {
            $sort = 'default';
        }

        $limit = 12;
        $offset = ($page - 1) * $limit;

        // Fetch one extra product to determine whether another page exists.
        $products = $this->productModel->getProductsForSection(
            $section,
            $limit + 1,
            $offset,
            $sort
        );

        $hasMore = count($products) > $limit;

        $products = array_slice($products, 0, $limit);

        return $this->response
            ->setContentType('application/json')
            ->setJSON([
                'status'   => true,
                'section'  => $section,
                'products' => $products,
                'has_more' => $hasMore,
                'page'     => $page,
            ]);
    }

}