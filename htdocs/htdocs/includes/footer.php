<?php /** Essence d'Or — Footer */ ?>


<footer role="contentinfo">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-logo">Essence <em>d&rsquo;Or</em></div>
        <p class="footer-desc">South Africa&rsquo;s luxe marketplace for authentic perfumes and fine jewellery. Connecting esteemed buyers and sellers since 2026.</p>
        <div class="footer-social">
          <a href="#" class="soc-btn" aria-label="Instagram">IG</a>
          <a href="#" class="soc-btn" aria-label="Twitter/X">X</a>
          <a href="#" class="soc-btn" aria-label="Facebook">FB</a>
        </div>
      </div>
      <div class="footer-col">
        <h4>Marketplace</h4>
        <ul>
          <li><a href="<?= SITE_URL ?>/pages/browse.php">Browse All</a></li>
          <li><a href="<?= SITE_URL ?>/pages/browse.php?cat=1">Perfumes</a></li>
          <li><a href="<?= SITE_URL ?>/pages/browse.php?cat=2">Jewellery</a></li>
          <li><a href="<?= SITE_URL ?>/pages/browse.php?cat=7">Vintage Fragrance</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Sellers</h4>
        <ul>
          <li><a href="<?= SITE_URL ?>/pages/sell.php">List a Piece</a></li>
          <li><a href="<?= SITE_URL ?>/pages/about.php#seller-guide">Seller Guide</a></li>
          <li><a href="<?= SITE_URL ?>/pages/about.php#fees">Fees &amp; Commission</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Support</h4>
        <ul>
          <li><a href="<?= SITE_URL ?>/pages/about.php">About</a></li>
          <li><a href="<?= SITE_URL ?>/pages/about.php#buyer-protection">Buyer Protection</a></li>
          <li><a href="<?= SITE_URL ?>/pages/about.php#escrow">Escrow Payments</a></li>
          <li><a href="<?= SITE_URL ?>/pages/about.php#contact">Contact</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span class="footer-copy">&copy; <?= date('Y') ?> Essence d&rsquo;Or. All rights reserved. Registered in South Africa.</span>
      <span class="footer-copy">Powered by PayFast Escrow &middot; Secured Transactions</span>
    </div>
  </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
