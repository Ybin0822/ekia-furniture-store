<?php
require_once 'includes/auth.php';
$_title = 'EKIA Online Furniture Store';
include 'includes/header.php';
?>

<main class="site-main">

    <!-- Hero Section -->
    <section class="hero">
        <video class="hero-video" autoplay muted loop playsinline>
            <source src="videos/hero.mp4" type="video/mp4">
        </video>

        <div class="hero-content">
            <h1>Affordable Furniture for Every Home</h1>
            <p>Discover modern, stylish, and comfortable furniture at EKIA.</p>
            <a href="product.php" class="btn-primary">Shop Now</a>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories">
        <h2>Shop by Category</h2>
        <div class="category-grid">
            <a href="product.php?sort=none&category%5B%5D=Sofa" class="category-card">Sofa</a>
            <a href="product.php?sort=none&category%5B%5D=Bed" class="category-card">Bed</a>
            <a href="product.php?sort=none&category%5B%5D=Light" class="category-card">Lighting</a>
        </div>
    </section>

    <!-- PROMO -->
    <section class="promo">
        <h2>Design Your Dream Home</h2>
        <p>Limited time offers on selected collections.</p>
        <a href="product.php" class="btn-outline">Explore Collection</a>
    </section>


    <!-- Trust Badges -->
    <section class="benefits">
        <div class="benefit">
            <strong>Fast Delivery</strong>
            <span>Across Malaysia</span>
            <div class="icon">★★★★★</div>
        </div>
        <div class="benefit">
            <strong>Warranty</strong>
            <span>2 Years Protection</span>
            <div class="icon">★★★★★</div>
        </div>
        <div class="benefit">
            <strong>Secure Payment</strong>
            <span>100% Protected</span>
            <div class="icon">★★★★★</div>
        </div>
        <div class="benefit">
            <strong>500,000+ Reviews</strong>
            <span>Rated Excellent</span>
            <div class="icon">★★★★★</div>
        </div>
    </section>
</main>


<?php
include 'includes/footer.php';
