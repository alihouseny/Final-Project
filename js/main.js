const BASE = '/htdocs1/New folder/ecommerce3';
// =========================
// TOAST NOTIFICATIONS
// =========================
function showToast(msg, type = "success", dur = 3500) {

  let c = document.getElementById("toastContainer");

  if (!c) {
    c = document.createElement("div");
    c.id = "toastContainer";

    c.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 99999;
      display: flex;
      flex-direction: column;
      gap: 10px;
    `;

    document.body.appendChild(c);
  }

  const cols = {
    success: "#16a34a",
    error: "#dc2626",
    default: "#2563eb",
    warning: "#d97706"
  };

  const icons = {
    success: "✅",
    error: "❌",
    default: "ℹ️",
    warning: "⚠️"
  };

  const d = document.createElement("div");

  d.style.cssText = `
    background: #fff;
    border-left: 5px solid ${cols[type] || "#2563eb"};
    border-radius: 12px;
    padding: 14px 18px;
    box-shadow: 0 10px 25px rgba(0,0,0,.15);
    font-size: .9rem;
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 280px;
    animation: slideIn .3s ease;
  `;

  d.innerHTML = `
    <span>${icons[type] || "ℹ️"}</span>

    <span style="flex:1;color:#111;">
      ${msg}
    </span>

    <button 
      onclick="this.parentElement.remove()"
      style="
        background:none;
        border:none;
        cursor:pointer;
        color:#9ca3af;
        font-size:1.1rem;
      "
    >
      ×
    </button>
  `;

  c.appendChild(d);

  setTimeout(() => {
    d.style.opacity = "0";
    d.style.transition = ".3s";

    setTimeout(() => {
      d.remove();
    }, 300);

  }, dur);
}

// =========================
// ANIMATION CSS
// =========================
if (!document.getElementById("snCSS")) {

  const s = document.createElement("style");

  s.id = "snCSS";

  s.textContent = `
    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateX(20px);
      }

      to {
        opacity: 1;
        transform: translateX(0);
      }
    }
  `;

  document.head.appendChild(s);
}

// =========================
// CART BADGE
// =========================
function updateCartBadge(count) {

  document
    .querySelectorAll(".cart-count-badge,[data-cart-count]")
    .forEach(el => {

      el.textContent = count;

      el.style.display = count > 0
        ? "flex"
        : "none";
    });
}

// =========================
// CART API
// =========================
async function cartAPI(payload) {

  const res = await fetch(BASE + "/api/cart.php", {

    method: "POST",

    headers: {
      "Content-Type": "application/json"
    },

    credentials: "same-origin",

    body: JSON.stringify(payload)
  });

  if (!res.ok) {
    throw new Error("HTTP " + res.status);
  }

  const text = await res.text();

  try {

    return JSON.parse(text);

  } catch (e) {

    console.error("Bad response:", text);

    throw new Error("Invalid JSON response");
  }
}

// =========================
// ADD TO CART
// =========================
document.addEventListener("click", async function (e) {

  const btn = e.target.closest("[data-action=add-cart]");

  if (!btn) return;

  const productId = btn.dataset.id;

  if (!productId) {

    showToast("Product ID missing", "error");

    return;
  }

  const qtyEl = document.getElementById("qtyInput");

  const qty = parseInt(qtyEl?.value || 1);

  const orig = btn.innerHTML;

  btn.disabled = true;

  btn.innerHTML = "⏳ Adding...";

  try {

    const data = await cartAPI({
      action: "add",
      product_id: productId,
      qty: qty
    });

    if (data.success) {

      showToast(
        data.message || "Added to cart 🛒",
        "success"
      );

      updateCartBadge(data.cart_count);

      btn.innerHTML = "✓ Added";

      btn.style.background = "#16a34a";

      setTimeout(() => {

        btn.innerHTML = orig;

        btn.style.background = "";

        btn.disabled = false;

      }, 2000);

    } else {

      showToast(
        data.message || "Could not add item",
        "error"
      );

      btn.innerHTML = orig;

      btn.disabled = false;
    }

  } catch (err) {

    console.error(err);

    showToast(
      "Connection error — try again",
      "error"
    );

    btn.innerHTML = orig;

    btn.disabled = false;
  }
});

// =========================
// REMOVE FROM CART
// =========================
document.addEventListener("click", async function (e) {

  const btn = e.target.closest("[data-action=remove-cart]");

  if (!btn) return;

  try {

    const data = await cartAPI({
      action: "remove",
      product_id: btn.dataset.id
    });

    if (data.success) {

      updateCartBadge(data.cart_count);

      location.reload();
    }

  } catch (e) {

    showToast(
      "Error removing item",
      "error"
    );
  }
});

// =========================
// UPDATE QUANTITY
// =========================
document.addEventListener("click", async function (e) {

  const btn = e.target.closest("[data-action=cart-qty]");

  if (!btn) return;

  const id = btn.dataset.id;

  const dir = btn.dataset.dir;

  const qtyEl = document.querySelector(
    '[data-qty-id="' + id + '"]'
  );

  if (!qtyEl) return;

  let qty = parseInt(
    qtyEl.textContent || qtyEl.value || 1
  );

  qty = dir === "up"
    ? qty + 1
    : Math.max(1, qty - 1);

  try {

    const data = await cartAPI({
      action: "update",
      product_id: id,
      qty: qty
    });

    if (data.success) {

      updateCartBadge(data.cart_count);

      location.reload();
    }

  } catch (e) {

    showToast(
      "Error updating cart",
      "error"
    );
  }
});

// =========================
// WISHLIST
// =========================
document.addEventListener("click", async function (e) {

  const btn = e.target.closest("[data-action=wishlist]");

  if (!btn) return;

  try {

    const res = await fetch(
      BASE + "/api/wishlist.php",
      {
        method: "POST",

        headers: {
          "Content-Type": "application/json"
        },

        credentials: "same-origin",

        body: JSON.stringify({
          product_id: btn.dataset.id
        })
      }
    );

    const data = await res.json();

    if (data.status === "login_required") {

      showToast(
        "Please login first",
        "warning"
      );

      setTimeout(() => {

        location.href = BASE + "/login.php";

      }, 1500);

      return;
    }

    if (data.status === "added") {

      btn.classList.add("wishlisted");

      showToast(
        "Added to wishlist ♥",
        "success"
      );

    } else {

      btn.classList.remove("wishlisted");

      showToast(
        "Removed from wishlist",
        "default"
      );

      const item = btn.closest(
        "[data-wishlist-item]"
      );

      if (item) item.remove();
    }

  } catch (e) {

    showToast("Wishlist error", "error");
  }
});

// =========================
// COUPON
// =========================
const couponForm = document.getElementById(
  "couponForm"
);

if (couponForm) {

  couponForm.addEventListener(
    "submit",
    async function (e) {

      e.preventDefault();

      const input =
        couponForm.querySelector("input");

      const code = input?.value.trim();

      if (!code) {

        showToast(
          "Enter a coupon code",
          "warning"
        );

        return;
      }

      const btn =
        couponForm.querySelector("button");

      if (btn) {

        btn.disabled = true;

        btn.textContent = "Applying...";
      }

      try {

        const data = await cartAPI({
          action: "coupon",
          code: code
        });

        showToast(
          data.message,
          data.success
            ? "success"
            : "error"
        );

        if (data.success) {

          setTimeout(() => {

            location.reload();

          }, 1200);
        }

      } catch (e) {

        showToast(
          "Error applying coupon",
          "error"
        );

      } finally {

        if (btn) {

          btn.disabled = false;

          btn.textContent = "Apply";
        }
      }
    }
  );
}

// =========================
// NEWSLETTER
// =========================
const nlForm = document.getElementById(
  "newsletterForm"
);

if (nlForm) {

  nlForm.addEventListener(
    "submit",
    async function (e) {

      e.preventDefault();

      const input =
        nlForm.querySelector("input");

      const email = input?.value.trim();

      if (!email) return;

      const btn =
        nlForm.querySelector("button");

      if (btn) btn.disabled = true;

      try {

        const res = await fetch(
          BASE + "/api/newsletter.php",
          {
            method: "POST",

            headers: {
              "Content-Type": "application/json"
            },

            credentials: "same-origin",

            body: JSON.stringify({
              email: email
            })
          }
        );

        const data = await res.json();

        showToast(
          data.message,
          data.success
            ? "success"
            : "error"
        );

        if (data.success && input) {
          input.value = "";
        }

      } catch (e) {

        showToast(
          "Newsletter error",
          "error"
        );

      } finally {

        if (btn) btn.disabled = false;
      }
    }
  );
}

// =========================
// CHANGE QTY
// =========================
window.changeQty = function (delta) {

  const input =
    document.getElementById("qtyInput");

  if (!input) return;

  input.value = Math.max(
    parseInt(input.min) || 1,

    Math.min(
      parseInt(input.max) || 999,

      parseInt(input.value || 1) + delta
    )
  );
};

// =========================
// HEADER SCROLL EFFECT
// =========================
const hdr =
  document.getElementById("mainHeader");

if (hdr) {

  window.addEventListener(
    "scroll",
    function () {

      hdr.classList.toggle(
        "scrolled",
        window.scrollY > 30
      );
    },

    { passive: true }
  );
}

// =========================
// CATEGORY CARDS
// =========================
document
  .querySelectorAll(".cat-card[data-cat]")
  .forEach(c => {

    c.style.cursor = "pointer";

    c.addEventListener("click", function () {

      window.location.href =
        BASE +
        "/shop.php" +
        (
          c.dataset.cat
            ? "?category=" +
              encodeURIComponent(c.dataset.cat)
            : ""
        );
    });
  });

// =========================
// PRODUCT GALLERY
// =========================
document
  .querySelectorAll(".gallery-thumb")
  .forEach(t => {

    t.addEventListener("click", function () {

      document
        .querySelectorAll(".gallery-thumb")
        .forEach(x => {
          x.classList.remove("active");
        });

      t.classList.add("active");

      const main =
        document.getElementById("galleryMain");

      if (main) {

        main.style.opacity = "0";

        setTimeout(() => {

          main.src =
            t.dataset.full || t.src;

          main.style.opacity = "1";

        }, 150);
      }
    });
  });

// =========================
// TABS
// =========================
document.addEventListener(
  "click",
  function (e) {

    const btn =
      e.target.closest(".tab-btn");

    if (!btn) return;

    const group =
      btn.closest("[data-tabs]") ||
      document.body;

    group
      .querySelectorAll(".tab-btn")
      .forEach(b => {
        b.classList.remove("active");
      });

    group
      .querySelectorAll(".tab-panel")
      .forEach(p => {
        p.classList.remove("active");
      });

    btn.classList.add("active");

    const panel =
      document.getElementById(btn.dataset.tab);

    if (panel) {
      panel.classList.add("active");
    }
  }
);

// =========================
// INITIAL CART COUNT
// =========================
(async function () {

  try {

    const d = await cartAPI({
      action: "count"
    });

    if (d.success) {
      updateCartBadge(d.count);
    }

  } catch (e) {
    console.log("Cart count error");
  }
})();