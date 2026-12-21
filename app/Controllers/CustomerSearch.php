<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ProductModel;

class CustomerSearch extends BaseController
{
    protected $layout = 'layouts/default_checkout';

    public function index()
    {
        $query = trim((string) $this->request->getGet('q'));

        $productModel = new ProductModel();

        return $this->view('customer/search', [

            'searchQuery' => $query,

            // Discovery sections shown when search is empty
            'trendingProducts' => $productModel->getTrendingProducts(),

            'bestDeals' => $productModel->getBestDeals(),

            'newArrivals' => $productModel->getNewArrivals(),

        ]);
    }
}
