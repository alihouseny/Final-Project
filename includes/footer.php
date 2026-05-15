</main>

<!-- Newsletter -->
<section class="newsletter">
  <div class="container">
    <div class="section-tag">Stay Updated</div>
    <h2>Get Exclusive Deals</h2>
    <p>Subscribe to get special offers, free giveaways, and new arrivals first.</p>
    <form class="newsletter-form" id="newsletterForm">
      <input type="email" placeholder="Your email address" required>
      <button type="submit" class="btn btn-primary">Subscribe</button>
    </form>
  </div>
</section>

<!-- Footer -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="<?= SITE_URL ?>" class="logo">Shop<span>Nest</span></a>
        <p>Your one-stop destination for quality products at the best prices. Shop with confidence.</p>
        <div class="social-links">
          <a href="https://www.facebook.com/AlIeLhaDadpa" class="social-link"><i class="fab fa-facebook-f"></i></a>
          <a href="https://www.instagram.com/ali_.houssiny/" class="social-link"><i class="fab fa-instagram"></i></a>
          <a href="https://x.com/aliielhadad" class="social-link"><i class="fab fa-twitter"></i></a>
          <a href="https://www.linkedin.com/in/alihousseny1" class="social-link"><i class="fab fa-linkedin"></i></a>
        </div>
      </div>

      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul class="footer-links">
          <li><a href="<?= SITE_URL ?>">Home</a></li>
          <li><a href="<?= SITE_URL ?>/shop.php">Shop</a></li>
          <li><a href="<?= SITE_URL ?>/shop.php?featured=1">Featured</a></li>
          <li><a href="<?= SITE_URL ?>/shop.php?sale=1">Sale</a></li>
          <li><a href="<?= SITE_URL ?>/contact.php">Contact</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>My Account</h4>
        <ul class="footer-links">
          <li><a href="<?= SITE_URL ?>/account.php">Profile</a></li>
          <li><a href="<?= SITE_URL ?>/orders.php">My Orders</a></li>
          <li><a href="<?= SITE_URL ?>/wishlist.php">Wishlist</a></li>
          <li><a href="<?= SITE_URL ?>/cart.php">Cart</a></li>
          <li><a href="<?= SITE_URL ?>/<?= isLoggedIn() ? 'logout.php' : 'login.php' ?>"><?= isLoggedIn() ? 'Logout' : 'Login' ?></a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Help</h4>
        <ul class="footer-links">
          <li><a href="#">FAQ</a></li>
          <li><a href="#">Shipping Policy</a></li>
          <li><a href="#">Returns</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Service</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <p>© <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
      <div class="payment-icons">
        <span class="payment-icon">VISA</span>
        <span class="payment-icon">MC</span>
        <span class="payment-icon">PayPal</span>
        <span class="payment-icon">Cash</span>
      </div>
    </div>
  </div>
</footer>
  







<script src="<?= SITE_URL ?>/js/main.js"></script>
<script src="<?= SITE_URL ?>/js/features.js"></script>
<a href="https://wa.me/201229662819" class="whatsapp-float" title="Chat on WhatsApp">
  💬
</a>

<script>
const SEARCH_BASE = '/htdocs1/New folder/ecommerce3';
let searchTimer = null;

async function liveSearch(q) {
  const dropdown = document.getElementById('searchDropdown');
  if (!q || q.length < 2) { dropdown.style.display = 'none'; return; }

  clearTimeout(searchTimer);
  searchTimer = setTimeout(async () => {
    try {
      const res  = await fetch(`${SEARCH_BASE}/api/search.php?q=${encodeURIComponent(q)}`);
      const data = await res.json();

      if (!data.products || data.products.length === 0) {
        dropdown.innerHTML = '<div style="padding:20px;text-align:center;color:#9ca3af;">No results for "' + q + '"</div>';
      } else {
        dropdown.innerHTML = data.products.map(p => `
          <a href="${SEARCH_BASE}/product.php?slug=${p.slug}"
             style="display:flex;align-items:center;gap:12px;padding:12px 16px;
                    text-decoration:none;color:#111;border-bottom:1px solid #f3f4f6;
                    transition:background .15s;"
             onmouseover="this.style.background='#f9fafb'"
             onmouseout="this.style.background=''">
            <div style="width:44px;height:44px;border-radius:8px;background:#f3f4f6;
                        overflow:hidden;flex-shrink:0;display:flex;align-items:center;
                        justify-content:center;font-size:1.2rem;">
              ${p.image
                ? `<img src="${SEARCH_BASE}/images/${p.image}"
                        style="width:100%;height:100%;object-fit:cover;">`
                : '🛍️'}
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-weight:600;font-size:.875rem;
                          white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                ${p.name}
              </div>
              <div style="font-size:.78rem;color:#9ca3af;">${p.category || ''}</div>
            </div>
            <div style="font-weight:700;color:#e63946;white-space:nowrap;">
              $${parseFloat(p.price).toFixed(2)}
            </div>
          </a>
        `).join('') +
        `<a href="${SEARCH_BASE}/shop.php?q=${encodeURIComponent(q)}"
            style="display:block;padding:12px 16px;text-align:center;
                   color:#e63946;font-weight:600;font-size:.875rem;
                   text-decoration:none;border-top:1px solid #f3f4f6;">
           View all results for "${q}" →
         </a>`;
      }
      dropdown.style.display = 'block';
    } catch(e) { dropdown.style.display = 'none'; }
  }, 300);
}

function goSearch() {
  const q = document.getElementById('liveSearchInput')?.value.trim();
  if (q) window.location.href = `${SEARCH_BASE}/shop.php?q=${encodeURIComponent(q)}`;
}

// Close on outside click
document.addEventListener('click', e => {
  if (!e.target.closest('.header-search') && !e.target.closest('#searchDropdown')) {
    document.getElementById('searchDropdown').style.display = 'none';
  }
});

// Enter key
document.getElementById('liveSearchInput')?.addEventListener('keydown', e => {
  if (e.key === 'Enter') goSearch();
});
</script>
</body>
</html>
