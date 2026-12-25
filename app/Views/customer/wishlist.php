
<?php
$baseUrl = site_url();
?>

<div class="aj-wishlist-page">

    <div class="aj-wishlist-header">
        <div>
            <h2>My Wishlist</h2>
            <p>Products you have saved for later.</p>
        </div>

        <a href="<?= site_url('/') ?>" class="aj-wishlist-continue">
            <i class="bi bi-arrow-left"></i>
            Continue Shopping
        </a>
    </div>

    <div class="aj-wishlist-summary">
        <span>
            <i class="bi bi-heart-fill"></i>
            My Saved Products
        </span>

        <span id="ajWishlistPageCount">0 Items</span>
    </div>

    <div id="ajWishlistProducts" class="aj-wishlist-grid">
        <div class="aj-wishlist-loading">
            <div class="spinner-border text-primary" role="status"></div>
            <p>Loading your wishlist...</p>
        </div>
    </div>

</div>

<style>
.aj-wishlist-page {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 15px 50px;
}

.aj-wishlist-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 25px;
}

.aj-wishlist-header h2 {
    margin: 0 0 6px;
    font-size: 27px;
    font-weight: 700;
    color: #222;
}

.aj-wishlist-header p {
    margin: 0;
    color: #777;
    font-size: 14px;
}

.aj-wishlist-continue {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #333;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
}

.aj-wishlist-continue:hover {
    color: #e53955;
}

.aj-wishlist-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 15px 18px;
    margin-bottom: 20px;
    background: #fff;
    border: 1px solid #eee;
    border-radius: 10px;
    font-weight: 600;
}

.aj-wishlist-summary i {
    color: #e53955;
    margin-right: 7px;
}

#ajWishlistPageCount {
    color: #777;
    font-size: 13px;
}

.aj-wishlist-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.aj-wishlist-card {
    display: flex;
    align-items: center;
    gap: 17px;
    padding: 16px;
    background: #fff;
    border: 1px solid #eee;
    border-radius: 12px;
    min-width: 0;
    transition: box-shadow .2s ease;
}

.aj-wishlist-card:hover {
    box-shadow: 0 5px 18px rgba(0,0,0,.06);
}

.aj-wishlist-product-image {
    width: 115px;
    height: 115px;
    flex: 0 0 115px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f8f8;
    border-radius: 9px;
    overflow: hidden;
}

.aj-wishlist-product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.aj-wishlist-product-info {
    flex: 1;
    min-width: 0;
}

.aj-wishlist-product-name {
    display: block;
    color: #222;
    text-decoration: none;
    font-size: 15px;
    font-weight: 600;
    line-height: 1.45;
    margin-bottom: 9px;
}

.aj-wishlist-product-name:hover {
    color: #e53955;
}

.aj-wishlist-price {
    font-size: 18px;
    font-weight: 700;
    color: #222;
    margin-bottom: 14px;
}

.aj-wishlist-actions {
    display: flex;
    align-items: center;
    gap: 9px;
}

.aj-wishlist-move-cart {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 9px 13px;
    background: #e53955;
    color: #fff;
    border: 0;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.aj-wishlist-move-cart:hover {
    background: #c92743;
}

.aj-wishlist-remove {
    width: 36px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #fff;
    color: #e53955;
    border: 1px solid #f2d8dd;
    border-radius: 7px;
    cursor: pointer;
}

.aj-wishlist-remove:hover {
    background: #fff0f2;
}

.aj-wishlist-empty,
.aj-wishlist-loading {
    grid-column: 1 / -1;
    text-align: center;
    padding: 65px 20px;
    background: #fff;
    border: 1px solid #eee;
    border-radius: 12px;
}

.aj-wishlist-empty > i {
    font-size: 55px;
    color: #e53955;
}

.aj-wishlist-empty h4 {
    margin: 16px 0 8px;
    font-weight: 700;
}

.aj-wishlist-empty p,
.aj-wishlist-loading p {
    color: #777;
    margin: 8px 0 18px;
}

.aj-wishlist-empty .btn {
    background: #e53955;
    border-color: #e53955;
}

.aj-wishlist-card button:disabled {
    opacity: .6;
    cursor: wait;
}

@media (max-width: 767px) {
    .aj-wishlist-page {
        margin-top: 20px;
    }

    .aj-wishlist-header {
        align-items: flex-start;
    }

    .aj-wishlist-header h2 {
        font-size: 22px;
    }

    .aj-wishlist-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .aj-wishlist-card {
        padding: 12px;
        gap: 12px;
    }

    .aj-wishlist-product-image {
        width: 90px;
        height: 100px;
        flex-basis: 90px;
    }

    .aj-wishlist-product-name {
        font-size: 13px;
    }

    .aj-wishlist-price {
        font-size: 16px;
        margin-bottom: 10px;
    }

    .aj-wishlist-move-cart {
        padding: 8px 10px;
        font-size: 11px;
    }

    .aj-wishlist-continue {
        font-size: 12px;
    }
}

@media (max-width: 380px) {
    .aj-wishlist-header {
        flex-direction: column;
    }

    .aj-wishlist-product-image {
        width: 75px;
        flex-basis: 75px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const countElement = document.getElementById('ajWishlistPageCount');

    function updateWishlistPageCount() {
        const count = window.ajWishlistGetIds
            ? window.ajWishlistGetIds().length
            : 0;

        if (countElement) {
            countElement.textContent = count + (count === 1 ? ' Item' : ' Items');
        }
    }

    updateWishlistPageCount();

    // if (window.ajWishlistRefresh) {
    //     window.ajWishlistRefresh().then(updateWishlistPageCount);
    // }

    document.addEventListener('click', function (event) {
        if (
            event.target.closest('.aj-wishlist-remove') ||
            event.target.closest('.aj-wishlist-move-cart')
        ) {
            setTimeout(updateWishlistPageCount, 300);
        }
    });
});
</script>
