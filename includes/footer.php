<?php
// includes/footer.php
?>
<footer class="site-footer">
  <div class="footer-top">
    <div class="container">
      <div class="row g-4">

        <!-- Brand -->
        <div class="col-lg-4 col-md-6">
          <a href="<?= SITE_URL ?>/" class="footer-logo">
            <i class="fas fa-shopping-bag"></i> Shop<span>DZ</span>
          </a>
          <p class="footer-desc mt-3">
            Algeria's premier online shopping destination. Quality products delivered fast to all 58 wilayas.
          </p>
          <div class="social-links mt-3">
            <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
            <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
          </div>
        </div>

        <!-- Quick links -->
        <div class="col-lg-2 col-md-3 col-6">
          <h6 class="footer-heading">Shop</h6>
          <ul class="footer-links">
            <li><a href="<?= SITE_URL ?>/pages/shop.php">All Products</a></li>
            <li><a href="<?= SITE_URL ?>/pages/shop.php?featured=1">Featured</a></li>
            <li><a href="<?= SITE_URL ?>/pages/shop.php?sort=newest">New Arrivals</a></li>
            <li><a href="<?= SITE_URL ?>/pages/shop.php?sort=discount">On Sale</a></li>
          </ul>
        </div>

        <!-- Account -->
        <div class="col-lg-2 col-md-3 col-6">
          <h6 class="footer-heading">Account</h6>
          <ul class="footer-links">
            <li><a href="<?= SITE_URL ?>/pages/login.php">Login</a></li>
            <li><a href="<?= SITE_URL ?>/pages/register.php">Register</a></li>
            <li><a href="<?= SITE_URL ?>/pages/account.php">My Orders</a></li>
            <li><a href="<?= SITE_URL ?>/pages/wishlist.php">Wishlist</a></li>
          </ul>
        </div>

        <!-- Support -->
        <div class="col-lg-4 col-md-6">
          <h6 class="footer-heading">Support & Contact</h6>
          <ul class="footer-links">
            <li><a href="<?= SITE_URL ?>/pages/order_tracking.php"><i class="fas fa-box me-2"></i>Track Your Order</a></li>
            <li><a href="<?= SITE_URL ?>/pages/contact.php"><i class="fas fa-envelope me-2"></i>Contact Us</a></li>
            <li><a href="tel:+21300000000"><i class="fas fa-phone me-2"></i>+213 00 000 0000</a></li>
            <li><a href="mailto:support@shopdz.dz"><i class="fas fa-at me-2"></i>support@shopdz.dz</a></li>
          </ul>

          <!-- Trust badges -->
          <div class="trust-badges mt-3">
            <div class="trust-badge"><i class="fas fa-shield-alt"></i> Secure Payment</div>
            <div class="trust-badge"><i class="fas fa-undo"></i> Easy Returns</div>
            <div class="trust-badge"><i class="fas fa-truck"></i> Fast Delivery</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <div class="container">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <p class="mb-0">© <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
        <div class="payment-icons">
          <span><i class="fas fa-money-bill-wave"></i> Cash on Delivery</span>
        </div>
      </div>
    </div>
  </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>

<?php if (!empty($extraJs)): foreach ($extraJs as $js): ?>
<script src="<?= SITE_URL ?>/assets/js/<?= e($js) ?>"></script>
<?php endforeach; endif; ?>

</body>
</html>

<style>
/* footer styles embedded to avoid extra file */
.site-footer { background: #0F172A; color: rgba(255,255,255,.7); margin-top: 5rem; }
.footer-top  { padding: 4rem 0 2.5rem; }
.footer-logo {
  font-family: var(--font-heading);
  font-size: 1.6rem;
  font-weight: 800;
  color: #fff;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: .4rem;
}
.footer-logo span { color: var(--cta); }
.footer-desc      { font-size: 13.5px; line-height: 1.7; max-width: 320px; }
.footer-heading   { font-family: var(--font-heading); color: #fff; font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 1rem; }
.footer-links     { list-style: none; padding: 0; margin: 0; }
.footer-links li  { margin-bottom: .55rem; }
.footer-links a   { color: rgba(255,255,255,.6); font-size: 13.5px; text-decoration: none; transition: color var(--transition); }
.footer-links a:hover { color: #fff; }
.social-links { display: flex; gap: .6rem; }
.social-links a {
  width: 36px; height: 36px;
  border-radius: 50%;
  border: 1px solid rgba(255,255,255,.2);
  color: rgba(255,255,255,.7);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  transition: all var(--transition);
  text-decoration: none;
}
.social-links a:hover { background: var(--primary); border-color: var(--primary); color: #fff; }
.trust-badges { display: flex; flex-wrap: wrap; gap: .5rem; }
.trust-badge {
  font-size: 11px;
  font-weight: 600;
  color: rgba(255,255,255,.7);
  background: rgba(255,255,255,.06);
  border: 1px solid rgba(255,255,255,.1);
  border-radius: 99px;
  padding: .3rem .8rem;
  display: flex;
  align-items: center;
  gap: .35rem;
}
.footer-bottom {
  border-top: 1px solid rgba(255,255,255,.08);
  padding: 1.2rem 0;
  font-size: 12.5px;
}
.payment-icons {
  display: flex;
  align-items: center;
  gap: .75rem;
  font-size: 12px;
  color: rgba(255,255,255,.5);
}
</style>
