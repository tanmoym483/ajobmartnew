<?php

namespace App\Controllers;
use App\Controllers\BaseController;


use App\Models\ProductModel;

class HomeProducts extends BaseController
{
    protected $productModel;

    public function __construct()
    {
        $this->productModel = new ProductModel();
    }

    private function jsonProducts(array $products)
    {
        return $this->response
            ->setContentType('application/json')
            ->setJSON([
                'status'   => true,
                'products' => $products
            ]);
    }

    public function popular()
    {
        return $this->jsonProducts(
            $this->productModel->getPopularProducts()
        );
    }

    public function newArrivals()
    {
        return $this->jsonProducts(
            $this->productModel->getNewArrivals()
        );
    }

    public function topOffer()
    {
        $categoryId = max(
            0,
            (int) $this->request->getGet('category_id')
        );

        $products = $this->productModel->getTopOffers(
            $categoryId > 0 ? $categoryId : null
        );

        return $this->response
            ->setContentType('application/json')
            ->setJSON([
                'status'      => true,
                'products'    => $products,
                'category_id' => $categoryId
            ]);
    }

    public function bestDeals()
    {
        return $this->jsonProducts(
            $this->productModel->getBestDeals()
        );
    }

    public function trending()
    {
        return $this->jsonProducts(
            $this->productModel->getTrendingProducts()
        );
    }

    public function byCategory($categoryId)
    {
        $categoryId = (int) $categoryId;

        if ($categoryId <= 0) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'status'  => false,
                    'message' => 'Invalid category.'
                ]);
        }

        $page = max(1, (int) $this->request->getGet('page'));

        // First page: 12 products.
        // Next pages: 6 products.
        $limit = ($page === 1) ? 12 : 6;

        $offset = ($page === 1)
            ? 0
            : 12 + (($page - 2) * 6);

        // Fetch one extra product to detect more results.
        $products = $this->productModel->getProductsByCategory(
            $categoryId,
            $limit + 1,
            $offset
        );

        $hasMore = count($products) > $limit;

        $products = array_slice($products, 0, $limit);

        return $this->response
            ->setContentType('application/json')
            ->setJSON([
                'status'   => true,
                'products' => $products,
                'has_more' => $hasMore,
                'page'     => $page,
                'category_id' => $categoryId
            ]);
    }


    public function under99()
    {
        return $this->jsonProducts(
            $this->productModel->getProductsUnder99()
        );
    }

    public function under199()
    {
        return $this->jsonProducts(
            $this->productModel->getProductsUnder199()
        );
    }

    public function discount30()
    {
        return $this->jsonProducts(
            $this->productModel->getProductsDiscount30()
        );
    }

    public function discount50()
    {
        return $this->jsonProducts(
            $this->productModel->getProductsDiscount50()
        );
    }


    public function moreProducts()
    {
        $page = max(1, (int) $this->request->getGet('page'));

        // First request: 12 products.
        // Subsequent requests: 6 products each.
        $limit = ($page === 1) ? 12 : 6;

        // Calculate database offset.
        $offset = ($page === 1)
            ? 0
            : 12 + (($page - 2) * 6);

        // Fetch one extra product to check if more products exist.
        $products = $this->productModel->getMoreProducts(
            $limit + 1,
            $offset
        );

        $hasMore = count($products) > $limit;

        // Return only the requested number.
        $products = array_slice($products, 0, $limit);

        return $this->response
            ->setContentType('application/json')
            ->setJSON([
                'status'   => true,
                'products' => $products,
                'has_more' => $hasMore,
                'page'     => $page
            ]);
    }
    

    /**
 * Display the common product listing page.
 */
public function sectionListing(string $section)
{
    $sections = [
        'mega-deals' => 'Mega Deals',
        'top-offers' => 'Top Offers',
        'trending'   => 'Trending Products',
        'popular'    => 'Popular Products',
        'under-99'   => 'Everything Under ₹99',
        'under-199'  => 'Products Under ₹199',
        'discount-30'=> '30% OFF & More',
        'discount-50'=> '50% OFF & More',
        'new-arrivals' => 'New Arrivals',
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