/* ShopNest features.js — Dark Mode + Cart Drawer + Gallery */
const SITE_BASE = '/htdocs1/New folder/ecommerce3';

/* ── DARK MODE ─────────────────────────────────── */
const DarkMode = {
  init() {
    const saved = localStorage.getItem('shopnest_theme') || 'light';
    this.apply(saved);
    document.querySelectorAll('.dark-toggle').forEach(btn => {
      btn.addEventListener('click', () => {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        this.apply(next);
        localStorage.setItem('shopnest_theme', next);
      });
    });
  },
  apply(theme) {
    document.documentElement.dataset.theme = theme;
    document.querySelectorAll('.dark-toggle').forEach(btn => {
      btn.innerHTML = theme === 'dark' ? '☀️' : '🌙';
      btn.title = theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
    });
  }
};
DarkMode.init();

/* ── MINI CART DRAWER ───────────────────────────── */
const CartDrawer = {
  init() {
    if (!document.getElementById('cartDrawer')) this.createDrawer();
    document.querySelectorAll('[data-open-cart]').forEach(btn =>
      btn.addEventListener('click', e => { e.preventDefault(); this.open(); })
    );
    document.getElementById('cartClose')?.addEventListener('click', () => this.close());
    document.getElementById('cartOverlay')?.addEventListener('click', () => this.close());
    document.addEventListener('keydown', e => { if (e.key === 'Escape') this.close(); });
  },

  createDrawer() {
    const overlay = document.createElement('div');
    overlay.id = 'cartOverlay';
    overlay.className = 'cart-overlay';

    const drawer = document.createElement('div');
    drawer.id = 'cartDrawer';
    drawer.className = 'cart-drawer';
    drawer.innerHTML = `
      <div class="cart-drawer-header">
        <h3>🛒 Your Cart</h3>
        <button class="cart-close" id="cartClose">×</button>
      </div>
      <div class="cart-drawer-body" id="cartDrawerBody">
        <div class="cart-empty">
          <div class="cart-empty-icon">🛒</div>
          <p>Your cart is empty</p>
          <a href="${SITE_BASE}/shop.php" style="color:#e63946;font-weight:600;text-decoration:none;">Start Shopping →</a>
        </div>
      </div>
      <div class="cart-drawer-footer" id="cartDrawerFooter" style="display:none;">
        <div class="cart-total-row">
          <span>Subtotal</span>
          <strong id="drawerTotal">$0.00</strong>
        </div>
        <a href="${SITE_BASE}/cart.php" class="cart-checkout-btn">View Cart & Checkout →</a>
      </div>`;

    document.body.appendChild(overlay);
    document.body.appendChild(drawer);

    overlay.addEventListener('click', () => this.close());
    document.getElementById('cartClose').addEventListener('click', () => this.close());
  },

  async open() {
    await this.refresh();
    document.getElementById('cartOverlay')?.classList.add('open');
    document.getElementById('cartDrawer')?.classList.add('open');
    document.body.style.overflow = 'hidden';
  },

  close() {
    document.getElementById('cartOverlay')?.classList.remove('open');
    document.getElementById('cartDrawer')?.classList.remove('open');
    document.body.style.overflow = '';
  },

  async refresh() {
    const body   = document.getElementById('cartDrawerBody');
    const footer = document.getElementById('cartDrawerFooter');
    if (!body) return;

    body.innerHTML = '<div style="padding:40px;text-align:center;color:#9ca3af;">Loading…</div>';

    try {
      const res  = await fetch(`${SITE_BASE}/api/cart.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'get' })
      });
      const data = await res.json();

      if (!data.success || !data.items || data.items.length === 0) {
        body.innerHTML = `<div class="cart-empty"><div class="cart-empty-icon">🛒</div><p>Your cart is empty</p><a href="${SITE_BASE}/shop.php" style="color:#e63946;font-weight:600;text-decoration:none;">Start Shopping →</a></div>`;
        if (footer) footer.style.display = 'none';
        return;
      }

      body.innerHTML = data.items.map(item => `
        <div class="cart-drawer-item">
          <div class="cart-item-img">
            ${item.image
              ? `<img src="${SITE_BASE}/uploads/products/${item.image}" style="width:100%;height:100%;object-fit:cover;border-radius:6px;" loading="lazy">`
              : '🛍️'}
          </div>
          <div class="cart-item-info">
            <div class="cart-item-name">${item.name}</div>
            <div class="cart-item-price">$${parseFloat(item.price).toFixed(2)}</div>
            <div class="cart-item-qty">
              <button class="qty-btn" onclick="CartDrawer.updateQty(${item.id}, ${item.qty - 1})">−</button>
              <span class="qty-val">${item.qty}</span>
              <button class="qty-btn" onclick="CartDrawer.updateQty(${item.id}, ${item.qty + 1})">+</button>
              <button class="cart-item-remove" onclick="CartDrawer.removeItem(${item.id})" title="Remove">🗑</button>
            </div>
          </div>
          <div style="font-weight:700;font-size:.875rem;color:#e63946;white-space:nowrap;">
            $${(item.price * item.qty).toFixed(2)}
          </div>
        </div>`).join('');

      if (footer) {
        footer.style.display = 'block';
        document.getElementById('drawerTotal').textContent = '$' + parseFloat(data.total || 0).toFixed(2);
      }

      const count = data.items.reduce((s, i) => s + i.qty, 0);
      document.querySelectorAll('.cart-count-badge,[data-cart-count]').forEach(el => {
        el.textContent = count;
        el.style.display = count > 0 ? 'flex' : 'none';
      });

    } catch (err) {
      console.error('Cart drawer error:', err);
      body.innerHTML = '<div class="cart-empty"><p style="color:#e63946;">Error loading cart. Please try again.</p></div>';
    }
  },

  async updateQty(id, qty) {
    if (qty < 1) { this.removeItem(id); return; }
    await fetch(`${SITE_BASE}/api/cart.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ action: 'update', product_id: id, qty })
    });
    await this.refresh();
  },

  async removeItem(id) {
    await fetch(`${SITE_BASE}/api/cart.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ action: 'remove', product_id: id })
    });
    await this.refresh();
  }
};
CartDrawer.init();

/* ── GALLERY + LIGHTBOX ─────────────────────────── */
const Gallery = {
  init() {
    const thumbs = document.querySelectorAll('.gallery-thumb');
    const main   = document.getElementById('galleryMain');
    if (!thumbs.length || !main) return;

    thumbs.forEach(t => {
      t.addEventListener('click', () => {
        thumbs.forEach(x => x.classList.remove('active'));
        t.classList.add('active');
        main.style.opacity = '0';
        setTimeout(() => { main.src = t.dataset.full || t.src; main.style.opacity = '1'; }, 150);
      });
    });

    main.style.cursor = 'zoom-in';
    main.addEventListener('click', () => this.openLightbox(main.src));
  },

  openLightbox(src) {
    let lb = document.getElementById('shopLightbox');
    if (!lb) {
      lb = document.createElement('div');
      lb.className = 'lightbox'; lb.id = 'shopLightbox';
      lb.innerHTML = `<img id="lbImg" src=""><button class="lightbox-close">×</button>`;
      document.body.appendChild(lb);
      lb.addEventListener('click', e => { if (e.target === lb || e.target.classList.contains('lightbox-close')) lb.classList.remove('open'); });
      document.addEventListener('keydown', e => { if (e.key === 'Escape') lb.classList.remove('open'); });
    }
    document.getElementById('lbImg').src = src;
    requestAnimationFrame(() => lb.classList.add('open'));
  }
};
Gallery.init();

/* ── WHATSAPP FLOAT ─────────────────────────────── */
const WA_NUMBER = '201559779789'; 
const waBtn = document.querySelector('.whatsapp-float');
if (waBtn) {
  waBtn.href = `https://wa.me/${WA_NUMBER}?text=${encodeURIComponent('Hello! I need help with my order on ShopNest.')}`;
  waBtn.target = '_blank';
  waBtn.rel = 'noopener';
}

