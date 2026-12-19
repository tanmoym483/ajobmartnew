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
 * Live customer product search.
 * URL: home-products/search?q=face+wash
 */
public function search()
{
    $search = trim((string) $this->request->getGet('q'));

    // Limit input length to avoid unnecessarily large queries.
    $search = mb_substr($search, 0, 100);

    if (mb_strlen($search) < 2) {
        return $this->response
            ->setContentType('application/json')
            ->setJSON([
                'status'   => true,
                'products' => [],
                'total'    => 0,
                'has_more' => false,
                'message'  => 'Enter at least 2 characters.'
            ]);
    }

    // Pagination: the page sends ?page=2&limit=12
    $page   = max(1, (int) $this->request->getGet('page'));
    $limit  = (int) ($this->request->getGet('limit') ?: 12);
    $limit  = max(1, min(48, $limit));
    $offset = ($page - 1) * $limit;

    $result = $this->productModel->searchCustomerProducts(
        $search,
        $limit,
        $offset
    );

    $products = $result['products'] ?? [];
    $total    = (int) ($result['total'] ?? 0);

    return $this->response
        ->setContentType('application/json')
        ->setJSON([
            'status'   => true,
            'products' => $products,
            'total'    => $total,
            'page'     => $page,
            'has_more' => ($offset + count($products)) < $total,
        ]);
}

    
}