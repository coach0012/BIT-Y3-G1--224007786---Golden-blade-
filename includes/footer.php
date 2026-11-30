<?php
/**
 * includes/footer.php - shared layout (bottom). Expects: $base.
 * Save as: barber-shop-booking/includes/footer.php
 */
?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <p class="footer-brand"><span aria-hidden="true">✂</span> Golden <em>Blade</em></p>
      <p class="muted">Sharp cuts, honest prices, and a chair waiting for you.</p>
    </div>
    <div>
      <p class="footer-title">Opening hours</p>
      <p class="muted">Every day, <?= e(SHOP_OPEN) ?> to <?= e(SHOP_CLOSE) ?></p>
    </div>
    <div>
      <p class="footer-title">Quick links</p>
      <p><a href="<?= $base ?>pages/services.php">Services</a> &middot; <a href="<?= $base ?>pages/barbers.php">Barbers</a> &middot; <a href="<?= $base ?>book.php">Book now</a></p>
    </div>
  </div>
  <div class="container footer-bottom">
    <p class="muted">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Built by MUGISHA GAD (Reg No 224007786) as a web-database course project.</p>
  </div>
</footer>
<script src="<?= $base ?>js/modal.js"></script>
<script src="<?= $base ?>js/validation.js"></script>
<script src="<?= $base ?>js/app.js"></script>
</body>
</html>
