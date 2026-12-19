<?php

namespace App\Controllers;
use App\Controllers\BaseController;

class CustomerSearch extends BaseController
{
    protected $layout = 'layouts/default_checkout';

    public function index()
    {
        $query = trim((string) $this->request->getGet('q'));

        return $this->view('customer/search', [
            'searchQuery' => $query
        ]);
    }
}