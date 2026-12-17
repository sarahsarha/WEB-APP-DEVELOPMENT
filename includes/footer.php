<?php
// The footer is shared by all pages.
// $base must match the one used in header .php
$base = $base ?? '';
?>

<footer class="site-footer">
    <div class="container footer-inner">
        <span>&copy; <?php echo date('Y'); ?> LEAFORA &middot; Sip into Calmness</span>
        <span>The Summer Shopping Mall, Kota Samarahan, Sarawak</span>
    </div>
</footer> 

<!-- anime.js (animation library) loaded from CDN -->
 <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.1/anime.min.js"></script>
 <script src="<?php echo $base; ?>assets/js/main.js"></script>

</body>
</html>
