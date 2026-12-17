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
        $this->captureProductReferral();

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
        
        
        // Fetch related products from the same category.
        $relatedProducts = $this->productModel->getRelatedProducts(
            $id,
            (int) ($product['category_id'] ?? 0),
            8
        );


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


        // Generate a referral link only for an approved customer.
        $referralShareUrl = site_url('product-details/' . $id);

        if (session()->get('ajobmart_customer_logged_in')) {
            $shareCustomerId = (int) session()->get('ajobmart_customer_db_id');

            if ($shareCustomerId > 0) {
                $shareCustomer = $this->db
                    ->table('ajobmart_users')
                    ->select('user_id')
                    ->where('id', $shareCustomerId)
                    ->where('status', 'active')
                    ->where('reference_status', 'approved')
                    ->get()
                    ->getRowArray();

                if ($shareCustomer) {
                    $referralShareUrl .= '?ref=' . rawurlencode(
                        $shareCustomer['user_id']
                    );
                }
            }
        }

        // ==========================================
        // PRODUCT SOCIAL SHARING / OPEN GRAPH DATA
        // ==========================================

        $ogTitle = ($product['product_name'] ?? 'Product') . ' | Ajobmart';

        $ogDescription = !empty($product['description'])
            ? mb_substr(
                trim(preg_replace('/\s+/', ' ', strip_tags($product['description']))),
                0,
                200
            )
            : 'Discover great products and exclusive deals at Ajobmart.';

        $ogImage = '';

        foreach ($images as $image) {

            $imagePath = trim(str_replace(
                '\\',
                '/',
                (string) ($image['image_path'] ?? '')
            ));

            if ($imagePath === '') {
                continue;
            }

            // Original product image path
            $originalPath = ltrim($imagePath, '/');

            // Corresponding JPEG path for social sharing
            $jpgPath = preg_replace('/\.webp$/i', '.jpg', $originalPath);

            // Use JPEG only if the corresponding file exists.
            $sharedUploadPath = rtrim(
                env('AJOBMART_SHARED_UPLOAD_PATH'),
                '/\\'
            );

            $jpgFullPath = $sharedUploadPath . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $jpgPath);

            if (
                preg_match('/\.webp$/i', $originalPath) &&
                is_file($jpgFullPath)
            ) {
                $ogImage = base_url(
                    'shared-images/' . $jpgPath
                );
            } else {
                // Otherwise use the original image.
                $ogImage = base_url(
                    'shared-images/' . $originalPath
                );
            }

            break;
        }

        // Fallback to Ajobmart logo only when no product image exists.
        if ($ogImage === '') {
            $ogImage = base_url(
                'public/assets/favicon/android-chrome-512x512.png'
            );
        }

        $ogUrl = site_url('product-details/' . $id);

        return $this->view('products/details', [
            'product'           => $product,
            'images'            => $images,
            'attributes'        => $attributes,
            'wowOfferApplied'   => $wowOfferApplied,
            'referralShareUrl'  => $referralShareUrl,
            'relatedProducts' => $relatedProducts,

            // Social sharing metadata
            'og_title'          => $ogTitle,
            'og_description'    => $ogDescription,
            'og_image'          => $ogImage,
            'og_url'            => $ogUrl,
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



/**
 * Capture the first valid referral link opened by a guest.
 * An existing referral is never overwritten.
 */
private function captureProductReferral(): void
{
    // Logged-in customers keep their existing permanent attribution.
    if (session()->get('ajobmart_customer_logged_in')) {
        return;
    }

    // First valid referral wins for this registration session.
    if ((int) session()->get('ajobmart_pending_referrer_id') > 0) {
        return;
    }

    $referralUserId = trim(
        (string) $this->request->getGet('ref')
    );

    if ($referralUserId === '') {
        return;
    }

    // Find an active, approved customer using their unique user_id.
    $referrer = $this->db
        ->table('ajobmart_users')
        ->select('id, user_id')
        ->where('user_id', $referralUserId)
        ->where('status', 'active')
        ->where('reference_status', 'approved')
        ->get()
        ->getRowArray();

    if (!$referrer) {
        return;
    }

    session()->set([
        'ajobmart_pending_referrer_id' => (int) $referrer['id'],
        'ajobmart_pending_referrer_user_id' => $referrer['user_id'],
    ]);
}


public function categoryListing()
{
    $categories = $this->productModel->getCustomerCategories();

    return $this->view('products/category-listing', [
        'categories' => $categories,
    ]);
}


}