<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table            = 'ajobmart_products';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'seller_id',
        'category',
        'product_name',
        'brand',
        'sku',
        'description',
        'product_condition',
        'category_attributes',
        'package_length',
        'package_width',
        'package_height',
        'mrp',
        'selling_price',
        'listing_price',
        'shipping_allowance',
        'stock_quantity',
        'low_stock',
        'shipping_weight',
        'shipping_days',
        'shipping_type',
        'status',
    ];


    /**
     * Homepage product limits.
     * Change each value independently whenever required.
     */
    private array $homeProductLimits = [
        'popular'    => 6,
        'new'        => 6,
        'deals'      => 12,
        'trending'   => 6,
        'topOffer'   => 6,

        'under99'    => 6,
        'under199'   => 6,

        'discount30' => 6,
        'discount50' => 6,
    ];

    /**
     * Get configured homepage product limit.
     */
    private function getHomeProductLimit(string $section): int
    {
        return max(1, (int) ($this->homeProductLimits[$section] ?? 12));
    }


    private function getHomeProducts()
    {
        return $this->db->table('ajobmart_products p')
            ->select('p.*')
            ->select("
                (SELECT pi.image_path
                FROM ajobmart_product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                LIMIT 1) AS image_path
            ", false)
            ->where('status', 'active')
            ->where('approval_status', 'approved');

    }

    public function getSellerInventory(): array
    {
        return $this->db->table('ajobmart_products p')
            ->select('
                p.*
            ')
            ->select(
                '(SELECT pi.image_path
                  FROM ajobmart_product_images pi
                  WHERE pi.product_id = p.id
                  ORDER BY pi.is_primary DESC,
                           pi.sort_order ASC,
                           pi.id ASC
                  LIMIT 1) AS image_path',
                false
            )
            ->where('status', 'active')
            ->where('approval_status', 'approved')
            ->orderBy('p.id', 'DESC')
            ->limit($this->getHomeProductLimit('popular'))
            ->get()
            ->getResultArray();
    }

    /**
     * Calculate inventory totals for one seller.
     */
    public function getInventoryStats(int $sellerId): array
    {
        $result = $this->db->table('ajobmart_products p')
            ->select('COUNT(*) AS total_products', false)
            ->select(
                'COALESCE(SUM(GREATEST(p.stock_quantity, 0)), 0) AS total_stock',
                false
            )
            ->select(
                'COALESCE(SUM(
                    CASE
                        WHEN p.stock_quantity > 0
                         AND p.stock_quantity <= GREATEST(p.low_stock, 0)
                        THEN 1 ELSE 0
                    END
                ), 0) AS low_stock_products',
                false
            )
            ->select(
                'COALESCE(SUM(
                    CASE
                        WHEN p.stock_quantity <= 0
                        THEN 1 ELSE 0
                    END
                ), 0) AS out_of_stock_products',
                false
            )
            ->where('p.seller_id', $sellerId)
            ->get()
            ->getRowArray();

        return $result ?? [
            'total_products'       => 0,
            'total_stock'          => 0,
            'low_stock_products'   => 0,
            'out_of_stock_products'=> 0,
        ];
    }


    public function getPopularProducts(): array
    {
        return $this->db->table('ajobmart_products p')
            ->select('p.*')
            ->select("
                COALESCE(ps.view_count, 0) AS view_count,
                COALESCE(ps.cart_add_count, 0) AS cart_add_count,
                COALESCE(ps.wishlist_count, 0) AS wishlist_count,
                COALESCE(ps.sold_quantity, 0) AS sold_quantity
            ", false)
            ->select("
                (COALESCE(ps.sold_quantity, 0) * 10
                + COALESCE(ps.cart_add_count, 0) * 3
                + COALESCE(ps.wishlist_count, 0) * 2
                + COALESCE(ps.view_count, 0)) AS popularity_score
            ", false)
            ->select("
                (SELECT pi.image_path
                FROM ajobmart_product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                LIMIT 1) AS image_path
            ", false)
            ->join(
                'ajobmart_product_stats ps',
                'ps.product_id = p.id',
                'left'
            )
            ->where('p.status', 'active')
            ->where('p.approval_status', 'approved')
            ->orderBy('popularity_score', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit($this->getHomeProductLimit('trending'))
            ->get()
            ->getResultArray();
    }

    public function getNewArrivals(): array
    {
        return $this->getHomeProducts()
            ->orderBy('p.created_at', 'DESC')
            ->limit($this->getHomeProductLimit('new'))
            ->get()
            ->getResultArray();
    }

    public function getBestDeals(): array
    {
        return $this->getHomeProducts()
            ->where('p.mrp > p.listing_price', null, false)
            ->orderBy(
                '((p.mrp - p.listing_price) / p.mrp)',
                'DESC',
                false
            )
            ->limit($this->getHomeProductLimit('deals'))
            ->get()
            ->getResultArray();
    }

    public function getTrendingProducts(): array
    {
        return $this->getPopularProducts();
    }

    /**
     * Get category products with pagination.
     */

    /**
 * Get categories for the customer category listing page.
 */
    public function getCustomerCategories(): array
    {
        return $this->db->table('ajobmart_categories')
            ->select('id, name, slug')
            ->where('status', 'active')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();
    }


    public function getProductsByCategory(
        int $categoryId,
        int $limit = 12,
        int $offset = 0
    ): array {
        return $this->getHomeProducts()
            ->where('p.category_id', $categoryId)
            ->orderBy('p.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }


    /**
     * Products priced at ₹99 or below.
     */
    public function getProductsUnder99(): array
    {
        return $this->getHomeProducts()
            ->where('p.listing_price <=', 99)
            ->where('p.stock_quantity >', 0)
            ->orderBy('p.listing_price', 'ASC')
            ->orderBy('p.id', 'DESC')
            ->limit($this->getHomeProductLimit('under99'))
            ->get()
            ->getResultArray();
    }

    /**
     * Products priced at ₹199 or below.
     */
    public function getProductsUnder199(): array
    {
        return $this->getHomeProducts()
            ->where('p.listing_price <=', 199)
            ->where('p.stock_quantity >', 0)
            ->orderBy('p.listing_price', 'ASC')
            ->orderBy('p.id', 'DESC')
            ->limit($this->getHomeProductLimit('under199'))
            ->get()
            ->getResultArray();
    }

    /**
     * Products with 30% or more discount.
     */
    public function getProductsDiscount30(): array
    {
        return $this->getHomeProducts()
            ->where('p.mrp >', 0)
            ->where('p.mrp > p.listing_price', null, false)
            ->where(
                '((p.mrp - p.listing_price) / p.mrp) * 100 >= 30',
                null,
                false
            )
            ->where('p.stock_quantity >', 0)
            ->orderBy(
                '((p.mrp - p.listing_price) / p.mrp)',
                'DESC',
                false
            )
            ->orderBy('p.id', 'DESC')
            ->limit($this->getHomeProductLimit('discount30'))
            ->get()
            ->getResultArray();
    }

    /**
     * Products with 50% or more discount.
     */
    public function getProductsDiscount50(): array
    {
        return $this->getHomeProducts()
            ->where('p.mrp >', 0)
            ->where('p.mrp > p.listing_price', null, false)
            ->where(
                '((p.mrp - p.listing_price) / p.mrp) * 100 >= 50',
                null,
                false
            )
            ->where('p.stock_quantity >', 0)
            ->orderBy(
                '((p.mrp - p.listing_price) / p.mrp)',
                'DESC',
                false
            )
            ->orderBy('p.id', 'DESC')
            ->limit($this->getHomeProductLimit('discount50'))
            ->get()
            ->getResultArray();
    }


    /**
     * Get products for homepage infinite scrolling.
     */
    public function getMoreProducts(int $limit = 12, int $offset = 0): array
    {
        return $this->getHomeProducts()
            ->orderBy('p.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }


/**
 * Search approved customer-visible products.
 *
 * Every search word must match at least one searchable field.
 * Words can match different fields of the same product.
 */
public function searchCustomerProducts(
    string $search,
    int $limit = 12,
    int $offset = 0
): array {
    $terms = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

    $terms = array_values(array_unique(array_filter(
        $terms,
        static fn($term) => mb_strlen($term) >= 1
    )));

    if (empty($terms)) {
        return [
            'products' => [],
            'total'    => 0,
        ];
    }

    // Prevent excessively long search requests.
    $terms = array_slice($terms, 0, 8);

    $from = "
        FROM ajobmart_products p
        LEFT JOIN ajobmart_categories c
            ON c.id = p.category_id
        LEFT JOIN ajobmart_subcategories sc
            ON sc.id = p.subcategory_id
        LEFT JOIN ajobmart_product_types pt
            ON pt.id = p.product_type_id
        WHERE p.status = 'active'
          AND p.approval_status = 'approved'
    ";

    $searchableFields = [
        'p.product_name',
        'p.brand',
        'p.sub_brand',
        'p.category',
        'p.sku',
        'p.description',
        'p.key_features',
        'p.category_attributes',
        'p.hsn_code',
        'p.manufacturer_name',
        'p.packer_name',
        'p.model_number_general',
        'c.name',
        'c.slug',
        'sc.name',
        'sc.slug',
        'sc.description',
        'pt.name',
        'pt.slug',
        'pt.description',
    ];

    $conditions = [];
    $bindings   = [];

    foreach ($terms as $term) {
        $like = '%' . $term . '%';

        $orConditions = [];

        foreach ($searchableFields as $field) {
            $orConditions[] = "$field LIKE ?";
            $bindings[] = $like;
        }

        // Search saved product attribute values and their labels.
        $orConditions[] = "
            EXISTS (
                SELECT 1
                FROM ajobmart_product_attribute_values pav
                INNER JOIN ajobmart_category_attributes ca
                    ON ca.id = pav.attribute_id
                WHERE pav.product_id = p.id
                  AND (
                      pav.attribute_value LIKE ?
                      OR ca.attribute_name LIKE ?
                      OR ca.label LIKE ?
                  )
            )
        ";

        $bindings[] = $like;
        $bindings[] = $like;
        $bindings[] = $like;

        $conditions[] = '(' . implode(' OR ', $orConditions) . ')';
    }

    $from .= ' AND ' . implode(' AND ', $conditions);

    // Count matching products.
    $countRow = $this->db->query(
        "SELECT COUNT(DISTINCT p.id) AS total " . $from,
        $bindings
    )->getRowArray();

    $total = (int) ($countRow['total'] ?? 0);

    if ($total === 0) {
        return [
            'products' => [],
            'total'    => 0,
        ];
    }

    $limit  = max(1, min(48, $limit));
    $offset = max(0, $offset);

    $sql = "
        SELECT
            p.*,
            (
                SELECT pi.image_path
                FROM ajobmart_product_images pi
                WHERE pi.product_id = p.id
                ORDER BY
                    pi.is_primary DESC,
                    pi.sort_order ASC,
                    pi.id ASC
                LIMIT 1
            ) AS image_path
        " . $from . "
        GROUP BY p.id
        ORDER BY
            CASE
                WHEN p.product_name = ? THEN 0
                WHEN p.product_name LIKE ? THEN 1
                WHEN p.brand LIKE ? THEN 2
                ELSE 3
            END ASC,
            p.id DESC
        LIMIT ? OFFSET ?
    ";

    $queryBindings = array_merge(
        $bindings,
        [
            trim($search),
            '%' . trim($search) . '%',
            '%' . trim($search) . '%',
            $limit,
            $offset,
        ]
    );

    $products = $this->db->query(
        $sql,
        $queryBindings
    )->getResultArray();

    return [
        'products' => $products,
        'total'    => $total,
    ];
}


/**
 * Get Top Offer products.
 *
 * Optional category filtering.
 * Only active, approved and in-stock products
 * with a genuine discount are displayed.
 */
public function getTopOffers(?int $categoryId = null): array
{
    $builder = $this->getHomeProducts()
        ->where('p.mrp >', 0)
        ->where('p.mrp > p.listing_price', null, false)
        ->where('p.stock_quantity >', 0);

    // Apply category filter when a category is selected.
    if ($categoryId !== null && $categoryId > 0) {
        $builder->where('p.category_id', $categoryId);
    }

    return $builder
        ->orderBy(
            '((p.mrp - p.listing_price) / p.mrp)',
            'DESC',
            false
        )
        ->orderBy('p.id', 'DESC')
        ->limit($this->getHomeProductLimit('topOffer'))
        ->get()
        ->getResultArray();
}


/**
 * Get products for a homepage section with pagination and sorting.
 */
public function getProductsForSection(
    string $section,
    int $limit = 13,
    int $offset = 0,
    string $sort = 'default'
): array {

    $builder = $this->getHomeProducts();

    // Section-specific product conditions.
    switch ($section) {

        case 'mega-deals':
            $builder
                ->where('p.mrp > p.listing_price', null, false)
                ->where('p.stock_quantity >', 0);
            break;
        
        case 'wow-deals':
            $builder
                ->where('p.mrp >', 0)
                ->where('p.mrp > p.listing_price', null, false)
                ->where('p.stock_quantity >', 0);
            break;

        case 'top-offers':
            $builder
                ->where('p.mrp >', 0)
                ->where('p.mrp > p.listing_price', null, false)
                ->where('p.stock_quantity >', 0);
            break;

        case 'trending':
        case 'popular':
            $builder->join(
                'ajobmart_product_stats ps',
                'ps.product_id = p.id',
                'left'
            );

            $builder->select("
                COALESCE(ps.view_count, 0) AS view_count,
                COALESCE(ps.cart_add_count, 0) AS cart_add_count,
                COALESCE(ps.wishlist_count, 0) AS wishlist_count,
                COALESCE(ps.sold_quantity, 0) AS sold_quantity
            ", false);

            $builder->orderBy(
                '(COALESCE(ps.sold_quantity, 0) * 10
                + COALESCE(ps.cart_add_count, 0) * 3
                + COALESCE(ps.wishlist_count, 0) * 2
                + COALESCE(ps.view_count, 0))',
                'DESC',
                false
            );
            break;

        case 'under-99':
            $builder
                ->where('p.listing_price <=', 99)
                ->where('p.stock_quantity >', 0);
            break;

        case 'under-199':
            $builder
                ->where('p.listing_price <=', 199)
                ->where('p.stock_quantity >', 0);
            break;

        case 'discount-30':
            $builder
                ->where('p.mrp >', 0)
                ->where('p.mrp > p.listing_price', null, false)
                ->where(
                    '((p.mrp - p.listing_price) / p.mrp) * 100 >= 30',
                    null,
                    false
                )
                ->where('p.stock_quantity >', 0);
            break;

        case 'discount-50':
            $builder
                ->where('p.mrp >', 0)
                ->where('p.mrp > p.listing_price', null, false)
                ->where(
                    '((p.mrp - p.listing_price) / p.mrp) * 100 >= 50',
                    null,
                    false
                )
                ->where('p.stock_quantity >', 0);
            break;

        case 'new-arrivals':
            // Newest products are shown by default.
            break;

        default:
            return [];
    }

    // Customer-selected sorting.
    switch ($sort) {

        case 'price-low':
            $builder->orderBy('p.listing_price', 'ASC');
            break;

        case 'price-high':
            $builder->orderBy('p.listing_price', 'DESC');
            break;

        case 'newest':
            $builder->orderBy('p.created_at', 'DESC');
            break;

        case 'discount':
            $builder->orderBy(
                '((p.mrp - p.listing_price) / p.mrp)',
                'DESC',
                false
            );
            break;

        default:

            if ($section === 'under-99' || $section === 'under-199') {
                $builder->orderBy('p.listing_price', 'ASC');
            } elseif (
                $section === 'mega-deals' ||
                $section === 'wow-deals' ||
                $section === 'top-offers' ||
                $section === 'discount-30' ||
                $section === 'discount-50'
            ) {
                $builder->orderBy(
                    '((p.mrp - p.listing_price) / p.mrp)',
                    'DESC',
                    false
                );
            } elseif ($section === 'new-arrivals') {
                $builder->orderBy('p.created_at', 'DESC');
            } elseif ($section !== 'trending' && $section !== 'popular') {
                $builder->orderBy('p.id', 'DESC');
            }

            break;
    }

    return $builder
        ->orderBy('p.id', 'DESC')
        ->limit($limit, $offset)
        ->get()
        ->getResultArray();
}


/**
 * Get related products from the same category.
 * Only active, approved and in-stock products are displayed.
 */
public function getRelatedProducts(
    int $productId,
    int $categoryId,
    int $limit = 8
): array {
    if ($productId <= 0 || $categoryId <= 0) {
        return [];
    }

    return $this->db->table('ajobmart_products p')
        ->select('p.*')
        ->select("
            (
                SELECT pi.image_path
                FROM ajobmart_product_images pi
                WHERE pi.product_id = p.id
                ORDER BY
                    pi.is_primary DESC,
                    pi.sort_order ASC,
                    pi.id ASC
                LIMIT 1
            ) AS image_path
        ", false)
        ->where('p.category_id', $categoryId)
        ->where('p.id !=', $productId)
        ->where('p.status', 'active')
        ->where('p.approval_status', 'approved')
        ->where('p.stock_quantity >', 0)
        ->orderBy('p.id', 'DESC')
        ->limit(max(1, min(12, $limit)))
        ->get()
        ->getResultArray();
}


}
