<?php
$_title = "Contact Us";
require_once __DIR__ . '/includes/header.php';
?>

<main class="contact-page">
    <h1 class="page-title">Contact Us</h1>

    <div class="contact-container">

        <!-- Contact Info -->
        <div class="contact-left">
            <h2>Get in Touch</h2>

            <p>If you have any questions, feel free to reach out to us.</p>

            <div class="contact-info">
                <p><strong>Email:</strong> support@ekia.com</p>
                <p><strong>Phone:</strong> +60 3-1234 5678</p>
                <p><strong>Operating Hours:</strong><br>
                    Mon – Sun, 10:00 AM – 10:00 PM
                </p>
            </div>
        </div>

        <!-- Google Map -->
        <div class="contact-right">
            <h2>Find Our Stores</h2>
            <div id="map"></div>
        </div>

    </div>
</main>

<!-- CSS -->
<link rel="stylesheet" href="/css/contact_us.css">

<!-- Google Maps Logic -->
<script src="/js/contact_us.js"></script>

<!-- Google Maps API -->
<script async defer
    src="https://maps.googleapis.com/maps/api/js?key=AIzaSyAZzYGP5zSMmApt3HCJq8ZmwhGr0HpUUwA&callback=initMap">
</script>


<?php
require_once __DIR__ . '/includes/footer.php';
