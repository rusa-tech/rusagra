<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Only clients (role = 'client') access this page.
// Owners and employees get sent to their staff dashboard.
$session_role = $_SESSION['role'] ?? '';
if ($session_role !== 'client') {
    header("Location: ubutumwa.php");
    exit;
}

$user_name = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard — RUSAGRAPHY ROOM LIMITED</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@300;400;500;600;700&family=Source+Sans+3:ital,wght@0,300;0,400;0,600;1,300;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="templatemo-parallax-starter.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* ── Base ───────────────────────────────────── */
        body {
            background: #0e0e0e;
            min-height: 100vh;
            font-family: 'Source Sans 3', sans-serif;
        }

        /* ── Top nav ────────────────────────────────── */
        .client-nav {
            position: fixed;
            top: 0; left: 0;
            width: 100%;
            z-index: 1000;
            background: rgba(0,0,0,0.90);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }
        .nav-inner {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 68px;
        }
        .nav-logo {
            font-family: 'Oswald', sans-serif;
            font-size: 17px;
            letter-spacing: 4px;
            color: #fff;
            text-decoration: none;
        }
        .nav-right { display: flex; align-items: center; gap: 18px; }
        .nav-user {
            font-size: 13px;
            color: rgba(255,255,255,0.38);
        }
        .nav-user strong { color: rgba(255,255,255,0.85); font-weight: 600; }
        .nav-badge {
            display: inline-block;
            font-family: 'Oswald', sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
            padding: 3px 9px;
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.4);
            text-transform: uppercase;
            margin-left: 4px;
        }
        .cart-btn {
            position: relative;
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.75);
            border: 1px solid rgba(255,255,255,0.22);
            padding: 8px 20px;
            background: transparent;
            cursor: pointer;
            transition: all 0.25s;
            text-transform: uppercase;
        }
        .cart-btn:hover { background: #fff; color: #111; border-color: #fff; }
        .cart-count {
            position: absolute;
            top: -6px; right: -6px;
            background: #fff;
            color: #111;
            font-size: 9px;
            font-family: 'Oswald', sans-serif;
            font-weight: 600;
            width: 18px; height: 18px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            letter-spacing: 0;
            display: none;
        }
        .btn-logout {
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.4);
            border: 1px solid rgba(255,255,255,0.12);
            padding: 8px 20px;
            background: transparent;
            cursor: pointer;
            transition: all 0.25s;
            text-transform: uppercase;
            text-decoration: none;
        }
        .btn-logout:hover { background: #fff; color: #111; border-color: #fff; }

        /* ── Page wrapper ───────────────────────────── */
        .client-wrap {
            max-width: 1140px;
            margin: 0 auto;
            padding: 108px 30px 80px;
        }

        /* ── Page heading ───────────────────────────── */
        .page-heading {
            font-family: 'Oswald', sans-serif;
            font-weight: 300;
            font-size: clamp(34px, 5.5vw, 54px);
            letter-spacing: 9px;
            color: #fff;
            text-transform: uppercase;
            margin-bottom: 4px;
            line-height: 1.1;
        }
        .page-sub {
            font-size: 12px;
            letter-spacing: 4px;
            color: rgba(255,255,255,0.28);
            text-transform: uppercase;
            margin-bottom: 40px;
        }

        /* ── Tab bar ────────────────────────────────── */
        .tab-bar {
            display: flex;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 44px;
        }
        .tab-btn {
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.3);
            background: transparent;
            border: none;
            border-bottom: 2px solid transparent;
            padding: 14px 28px 12px;
            cursor: pointer;
            text-transform: uppercase;
            transition: all 0.25s;
            margin-bottom: -1px;
        }
        .tab-btn:hover { color: rgba(255,255,255,0.7); }
        .tab-btn.active { color: #fff; border-bottom-color: #fff; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* ── Section label ──────────────────────────── */
        .section-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 0 18px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            font-family: 'Oswald', sans-serif;
            font-size: 11px;
            letter-spacing: 3.5px;
            color: rgba(255,255,255,0.35);
            text-transform: uppercase;
            margin-bottom: 30px;
        }

        /* ── Products / Services Grid ───────────────── */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 50px;
        }

        .product-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            padding: 0;
            transition: border-color 0.3s, transform 0.3s;
            overflow: hidden;
        }
        .product-card:hover {
            border-color: rgba(255,255,255,0.22);
            transform: translateY(-2px);
        }

        .product-img {
            width: 100%;
            aspect-ratio: 4/3;
            background: rgba(255,255,255,0.05);
            overflow: hidden;
            position: relative;
        }
        .product-img img {
            width: 100%; height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.5s ease;
        }
        .product-card:hover .product-img img { transform: scale(1.04); }

        .product-img-placeholder {
            width: 100%; height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.04);
        }
        .product-img-placeholder svg { opacity: 0.18; }

        .product-body {
            padding: 22px 22px 20px;
        }

        .product-category {
            font-family: 'Oswald', sans-serif;
            font-size: 9px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.28);
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .product-name {
            font-family: 'Oswald', sans-serif;
            font-size: 18px;
            font-weight: 400;
            letter-spacing: 2px;
            color: #fff;
            margin-bottom: 10px;
            line-height: 1.3;
        }
        .product-desc {
            font-size: 13px;
            color: rgba(255,255,255,0.5);
            line-height: 1.75;
            margin-bottom: 18px;
        }

        .product-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .product-price {
            font-family: 'Oswald', sans-serif;
            font-size: 22px;
            font-weight: 300;
            color: #fff;
            letter-spacing: 1px;
        }
        .product-price span {
            font-size: 12px;
            color: rgba(255,255,255,0.35);
            letter-spacing: 2px;
            font-weight: 400;
        }

        .btn-add-cart {
            font-family: 'Oswald', sans-serif;
            font-size: 10px;
            letter-spacing: 2.5px;
            color: rgba(255,255,255,0.75);
            border: 1px solid rgba(255,255,255,0.22);
            background: transparent;
            padding: 9px 18px;
            cursor: pointer;
            text-transform: uppercase;
            transition: all 0.25s;
            white-space: nowrap;
        }
        .btn-add-cart:hover { background: #fff; color: #111; border-color: #fff; }
        .btn-add-cart.in-cart { background: rgba(255,255,255,0.08); color: #fff; border-color: rgba(255,255,255,0.4); }

        /* ── Cart Sidebar ────────────────────────────  */
        .cart-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1900;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
        }
        .cart-overlay.open { display: block; }

        .cart-sidebar {
            position: fixed;
            top: 0; right: -480px;
            width: 440px;
            max-width: 95vw;
            height: 100vh;
            background: #111;
            border-left: 1px solid rgba(255,255,255,0.1);
            z-index: 2000;
            display: flex;
            flex-direction: column;
            transition: right 0.4s cubic-bezier(0.22,1,0.36,1);
        }
        .cart-sidebar.open { right: 0; }

        .cart-header {
            padding: 28px 28px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .cart-title {
            font-family: 'Oswald', sans-serif;
            font-size: 18px;
            font-weight: 300;
            letter-spacing: 5px;
            color: #fff;
            text-transform: uppercase;
        }
        .cart-close-btn {
            background: none; border: none;
            font-size: 22px;
            color: rgba(255,255,255,0.4);
            cursor: pointer;
            line-height: 1;
            transition: color 0.2s;
        }
        .cart-close-btn:hover { color: #fff; }

        .cart-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px 28px;
        }
        .cart-empty {
            text-align: center;
            padding: 60px 20px;
            color: rgba(255,255,255,0.2);
            font-size: 13px;
            letter-spacing: 2px;
        }
        .cart-empty-icon { font-size: 36px; opacity: 0.2; margin-bottom: 14px; }

        .cart-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .cart-item:last-child { border-bottom: none; }
        .cart-item-icon {
            width: 48px; height: 48px;
            background: rgba(255,255,255,0.06);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .cart-item-info { flex: 1; }
        .cart-item-name {
            font-family: 'Oswald', sans-serif;
            font-size: 14px;
            letter-spacing: 2px;
            color: #fff;
            margin-bottom: 4px;
        }
        .cart-item-cat {
            font-size: 10px;
            letter-spacing: 2px;
            color: rgba(255,255,255,0.3);
            text-transform: uppercase;
        }
        .cart-item-price {
            font-family: 'Oswald', sans-serif;
            font-size: 16px;
            font-weight: 300;
            color: #fff;
            white-space: nowrap;
        }
        .cart-item-remove {
            background: none; border: none;
            color: rgba(255,255,255,0.18);
            cursor: pointer;
            font-size: 16px;
            line-height: 1;
            transition: color 0.2s;
            padding: 4px;
        }
        .cart-item-remove:hover { color: rgba(255,100,100,0.8); }

        .cart-footer {
            padding: 20px 28px 28px;
            border-top: 1px solid rgba(255,255,255,0.07);
        }
        .cart-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .cart-total-label {
            font-family: 'Oswald', sans-serif;
            font-size: 12px;
            letter-spacing: 4px;
            color: rgba(255,255,255,0.4);
            text-transform: uppercase;
        }
        .cart-total-amount {
            font-family: 'Oswald', sans-serif;
            font-size: 28px;
            font-weight: 300;
            color: #fff;
        }
        .btn-checkout {
            width: 100%;
            font-family: 'Oswald', sans-serif;
            font-size: 13px;
            letter-spacing: 4px;
            color: #111;
            background: #fff;
            border: 1px solid #fff;
            padding: 17px;
            cursor: pointer;
            text-transform: uppercase;
            transition: all 0.3s;
        }
        .btn-checkout:hover { background: transparent; color: #fff; }
        .btn-clear-cart {
            width: 100%;
            font-family: 'Oswald', sans-serif;
            font-size: 10px;
            letter-spacing: 3px;
            color: rgba(255,255,255,0.25);
            background: transparent;
            border: 1px solid rgba(255,255,255,0.1);
            padding: 12px;
            cursor: pointer;
            text-transform: uppercase;
            margin-top: 10px;
            transition: all 0.25s;
        }
        .btn-clear-cart:hover { color: rgba(255,100,100,0.7); border-color: rgba(255,100,100,0.3); }

        /* ── Services tab ────────────────────────────  */
        .services-list { display: flex; flex-direction: column; gap: 0; }
        .service-row {
            display: flex;
            align-items: center;
            gap: 28px;
            padding: 28px 0;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .service-row:last-child { border-bottom: none; }
        .service-icon-wrap {
            width: 56px; height: 56px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .service-info { flex: 1; }
        .service-name {
            font-family: 'Oswald', sans-serif;
            font-size: 17px;
            letter-spacing: 3px;
            color: #fff;
            margin-bottom: 6px;
        }
        .service-detail {
            font-size: 13px;
            color: rgba(255,255,255,0.45);
            line-height: 1.7;
        }
        .service-price-col {
            text-align: right;
        }
        .service-price {
            font-family: 'Oswald', sans-serif;
            font-size: 24px;
            font-weight: 300;
            color: #fff;
            letter-spacing: 1px;
            white-space: nowrap;
        }
        .service-unit {
            font-size: 11px;
            color: rgba(255,255,255,0.3);
            letter-spacing: 2px;
            margin-top: 2px;
        }

        /* ── Footer ─────────────────────────────────── */
        .client-footer {
            text-align: center;
            padding: 24px 20px;
            font-size: 12px;
            color: rgba(255,255,255,0.15);
            letter-spacing: 1px;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        /* ── Responsive ─────────────────────────────── */
        @media (max-width: 900px) {
            .products-grid { grid-template-columns: repeat(2,1fr); }
        }
        @media (max-width: 600px) {
            .products-grid { grid-template-columns: 1fr; }
            .nav-user, .nav-badge { display: none; }
            .client-wrap { padding: 88px 16px 40px; }
            .service-row { flex-direction: column; align-items: flex-start; gap: 14px; }
            .service-price-col { text-align: left; }
        }
    </style>
</head>
<body>

<!-- ── Navigation ───────────────────────────────── -->
<nav class="client-nav">
    <div class="nav-inner">
        <a href="index.php" class="nav-logo">RUSAGRAPHY ROOM LIMITED</a>
        <div class="nav-right">
            <span class="nav-user">
                Welcome, <strong><?= htmlspecialchars($user_name) ?></strong>
                <span class="nav-badge">Client</span>
            </span>
            <button class="cart-btn" id="openCart">
                🛒 Cart
                <span class="cart-count" id="cartCount">0</span>
            </button>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<!-- ── Main Dashboard ───────────────────────────── -->
<div class="client-wrap">

    <h1 class="page-heading">My Dashboard</h1>
    <p class="page-sub">Browse our photography services &amp; packages</p>

    <!-- Tab bar -->
    <div class="tab-bar">
        <button class="tab-btn active" data-tab="products">Photo Packages</button>
        <button class="tab-btn" data-tab="services">Services &amp; Pricing</button>
    </div>

    <!-- ══════════════════════════════════════════════
         TAB 1 — PHOTO PACKAGES / PRODUCTS
    ═══════════════════════════════════════════════ -->
    <div class="tab-panel active" id="tab-products">

        <div class="section-label">
            <span>Available Packages</span>
            <span style="font-size:11px;letter-spacing:2px;color:rgba(255,255,255,0.22);">ADD TO CART TO BOOK</span>
        </div>

        <div class="products-grid" id="productsGrid">

            <!-- Product 1 -->
            <div class="product-card">
                <div class="product-img">
                    <div class="product-img-placeholder">
                        <svg width="48" height="48" viewBox="0 0 40 40" fill="none">
                            <rect x="6" y="12" width="28" height="18" rx="3" stroke="white" stroke-width="1.5"/>
                            <circle cx="20" cy="21" r="5" stroke="white" stroke-width="1.5"/>
                            <circle cx="20" cy="21" r="2" fill="white"/>
                        </svg>
                    </div>
                </div>
                <div class="product-body">
                    <div class="product-category">Portrait</div>
                    <div class="product-name">BASIC PORTRAIT SESSION</div>
                    <div class="product-desc">1-hour studio session, 10 edited digital photos delivered within 3 days.</div>
                    <div class="product-footer">
                        <div class="product-price">50,000 <span>RWF</span></div>
                        <button class="btn-add-cart" data-id="1" data-name="Basic Portrait Session" data-price="50000" data-cat="Portrait">Add to Cart</button>
                    </div>
                </div>
            </div>

            <!-- Product 2 -->
            <div class="product-card">
                <div class="product-img">
                    <div class="product-img-placeholder">
                        <svg width="48" height="48" viewBox="0 0 40 40" fill="none">
                            <rect x="6" y="12" width="28" height="18" rx="3" stroke="white" stroke-width="1.5"/>
                            <circle cx="20" cy="21" r="5" stroke="white" stroke-width="1.5"/>
                            <circle cx="20" cy="21" r="2" fill="white"/>
                            <circle cx="10" cy="16" r="1" fill="white"/>
                        </svg>
                    </div>
                </div>
                <div class="product-body">
                    <div class="product-category">Portrait</div>
                    <div class="product-name">PREMIUM PORTRAIT SESSION</div>
                    <div class="product-desc">3-hour studio session, 30 edited digital photos + 1 printed album, within 5 days.</div>
                    <div class="product-footer">
                        <div class="product-price">120,000 <span>RWF</span></div>
                        <button class="btn-add-cart" data-id="2" data-name="Premium Portrait Session" data-price="120000" data-cat="Portrait">Add to Cart</button>
                    </div>
                </div>
            </div>

            <!-- Product 3 -->
            <div class="product-card">
                <div class="product-img">
                    <div class="product-img-placeholder">
                        <svg width="48" height="48" viewBox="0 0 40 40" fill="none">
                            <circle cx="20" cy="20" r="14" stroke="white" stroke-width="1.5"/>
                            <path d="M14 20c0-3.3 2.7-6 6-6" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>
                <div class="product-body">
                    <div class="product-category">Event</div>
                    <div class="product-name">EVENT HALF-DAY COVERAGE</div>
                    <div class="product-desc">4 hours of event photography, 50+ edited photos, online gallery delivery.</div>
                    <div class="product-footer">
                        <div class="product-price">200,000 <span>RWF</span></div>
                        <button class="btn-add-cart" data-id="3" data-name="Event Half-Day Coverage" data-price="200000" data-cat="Event">Add to Cart</button>
                    </div>
                </div>
            </div>

            <!-- Product 4 -->
            <div class="product-card">
                <div class="product-img">
                    <div class="product-img-placeholder">
                        <svg width="48" height="48" viewBox="0 0 40 40" fill="none">
                            <rect x="8" y="8" width="10" height="10" stroke="white" stroke-width="1.5"/>
                            <rect x="22" y="8" width="10" height="10" stroke="white" stroke-width="1.5"/>
                            <rect x="8" y="22" width="10" height="10" stroke="white" stroke-width="1.5"/>
                            <rect x="22" y="22" width="10" height="10" stroke="white" stroke-width="1.5"/>
                        </svg>
                    </div>
                </div>
                <div class="product-body">
                    <div class="product-category">Event</div>
                    <div class="product-name">EVENT FULL-DAY COVERAGE</div>
                    <div class="product-desc">8 hours of full event coverage, 150+ edited photos, USB delivery + online gallery.</div>
                    <div class="product-footer">
                        <div class="product-price">380,000 <span>RWF</span></div>
                        <button class="btn-add-cart" data-id="4" data-name="Event Full-Day Coverage" data-price="380000" data-cat="Event">Add to Cart</button>
                    </div>
                </div>
            </div>

            <!-- Product 5 -->
            <div class="product-card">
                <div class="product-img">
                    <div class="product-img-placeholder">
                        <svg width="48" height="48" viewBox="0 0 40 40" fill="none">
                            <path d="M10 28L12 34L18 32L30 20L24 14L10 28Z" stroke="white" stroke-width="1.5" fill="none"/>
                            <path d="M24 14L28 10L32 14L28 18L24 14Z" stroke="white" stroke-width="1.5" fill="none"/>
                        </svg>
                    </div>
                </div>
                <div class="product-body">
                    <div class="product-category">Editing</div>
                    <div class="product-name">PHOTO EDITING — 10 PHOTOS</div>
                    <div class="product-desc">Professional retouching and colour grading for 10 of your own photos.</div>
                    <div class="product-footer">
                        <div class="product-price">30,000 <span>RWF</span></div>
                        <button class="btn-add-cart" data-id="5" data-name="Photo Editing — 10 Photos" data-price="30000" data-cat="Editing">Add to Cart</button>
                    </div>
                </div>
            </div>

            <!-- Product 6 -->
            <div class="product-card">
                <div class="product-img">
                    <div class="product-img-placeholder">
                        <svg width="48" height="48" viewBox="0 0 40 40" fill="none">
                            <rect x="8" y="10" width="24" height="20" rx="2" stroke="white" stroke-width="1.5"/>
                            <line x1="8" y1="16" x2="32" y2="16" stroke="white" stroke-width="1.2" opacity="0.4"/>
                            <line x1="14" y1="10" x2="14" y2="30" stroke="white" stroke-width="1.2" opacity="0.3"/>
                        </svg>
                    </div>
                </div>
                <div class="product-body">
                    <div class="product-category">Album</div>
                    <div class="product-name">PREMIUM PRINTED ALBUM</div>
                    <div class="product-desc">20-page premium lay-flat photo album, custom design, A4 landscape format.</div>
                    <div class="product-footer">
                        <div class="product-price">85,000 <span>RWF</span></div>
                        <button class="btn-add-cart" data-id="6" data-name="Premium Printed Album" data-price="85000" data-cat="Album">Add to Cart</button>
                    </div>
                </div>
            </div>

        </div><!-- /.products-grid -->
    </div><!-- /#tab-products -->

    <!-- ══════════════════════════════════════════════
         TAB 2 — SERVICES & PRICING
    ═══════════════════════════════════════════════ -->
    <div class="tab-panel" id="tab-services">

        <div class="section-label">
            <span>Services &amp; Rates</span>
            <span style="font-size:11px;letter-spacing:2px;color:rgba(255,255,255,0.22);">ALL PRICES IN RWF</span>
        </div>

        <div class="services-list">

            <div class="service-row">
                <div class="service-icon-wrap">
                    <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                        <rect x="6" y="12" width="28" height="18" rx="3" stroke="white" stroke-width="1.5"/>
                        <circle cx="20" cy="21" r="5" stroke="white" stroke-width="1.5"/>
                        <circle cx="20" cy="21" r="2" fill="white"/>
                    </svg>
                </div>
                <div class="service-info">
                    <div class="service-name">PORTRAIT PHOTOGRAPHY</div>
                    <div class="service-detail">Indoor or outdoor session. Includes consultation, shoot and editing. Personal, family, or professional headshots.</div>
                </div>
                <div class="service-price-col">
                    <div class="service-price">50,000+</div>
                    <div class="service-unit">PER SESSION</div>
                </div>
            </div>

            <div class="service-row">
                <div class="service-icon-wrap">
                    <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                        <circle cx="20" cy="20" r="14" stroke="white" stroke-width="1.5"/>
                        <path d="M14 20c0-3.3 2.7-6 6-6" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="service-info">
                    <div class="service-name">EVENT PHOTOGRAPHY</div>
                    <div class="service-detail">Corporate events, concerts, sports, ceremonies. Deliverables include edited gallery and USB drive on request.</div>
                </div>
                <div class="service-price-col">
                    <div class="service-price">200,000+</div>
                    <div class="service-unit">PER EVENT</div>
                </div>
            </div>

            <div class="service-row">
                <div class="service-icon-wrap">
                    <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                        <path d="M10 28L12 34L18 32L30 20L24 14L10 28Z" stroke="white" stroke-width="1.5" fill="none"/>
                        <path d="M24 14L28 10L32 14L28 18L24 14Z" stroke="white" stroke-width="1.5" fill="none"/>
                    </svg>
                </div>
                <div class="service-info">
                    <div class="service-name">PHOTO RETOUCHING &amp; EDITING</div>
                    <div class="service-detail">Colour grading, skin retouching, background removal, or composite work on photos you supply.</div>
                </div>
                <div class="service-price-col">
                    <div class="service-price">3,000</div>
                    <div class="service-unit">PER PHOTO</div>
                </div>
            </div>

            <div class="service-row">
                <div class="service-icon-wrap">
                    <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                        <rect x="8" y="8" width="10" height="10" stroke="white" stroke-width="1.5"/>
                        <rect x="22" y="8" width="10" height="10" stroke="white" stroke-width="1.5"/>
                        <rect x="8" y="22" width="10" height="10" stroke="white" stroke-width="1.5"/>
                        <rect x="22" y="22" width="10" height="10" stroke="white" stroke-width="1.5"/>
                    </svg>
                </div>
                <div class="service-info">
                    <div class="service-name">DIGITAL GALLERY CREATION</div>
                    <div class="service-detail">Private online gallery with download links, password-protected and active for 6 months.</div>
                </div>
                <div class="service-price-col">
                    <div class="service-price">20,000</div>
                    <div class="service-unit">PER GALLERY</div>
                </div>
            </div>

            <div class="service-row">
                <div class="service-icon-wrap">
                    <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                        <rect x="8" y="10" width="24" height="20" rx="2" stroke="white" stroke-width="1.5"/>
                        <line x1="8" y1="16" x2="32" y2="16" stroke="white" stroke-width="1.2" opacity="0.5"/>
                    </svg>
                </div>
                <div class="service-info">
                    <div class="service-name">PRINTED PHOTO ALBUM</div>
                    <div class="service-detail">Custom-designed lay-flat albums. Multiple sizes available. Minimum 10 pages.</div>
                </div>
                <div class="service-price-col">
                    <div class="service-price">5,000</div>
                    <div class="service-unit">PER PAGE</div>
                </div>
            </div>

            <div class="service-row">
                <div class="service-icon-wrap">
                    <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                        <rect x="10" y="8" width="20" height="26" rx="2" stroke="white" stroke-width="1.5"/>
                        <line x1="14" y1="16" x2="26" y2="16" stroke="white" stroke-width="1.3" opacity="0.5"/>
                        <line x1="14" y1="20" x2="26" y2="20" stroke="white" stroke-width="1.3" opacity="0.5"/>
                        <line x1="14" y1="24" x2="20" y2="24" stroke="white" stroke-width="1.3" opacity="0.5"/>
                    </svg>
                </div>
                <div class="service-info">
                    <div class="service-name">PRODUCT PHOTOGRAPHY</div>
                    <div class="service-detail">Studio product shots on white or lifestyle backgrounds. Ideal for e-commerce, branding, and catalogues.</div>
                </div>
                <div class="service-price-col">
                    <div class="service-price">15,000</div>
                    <div class="service-unit">PER PRODUCT</div>
                </div>
            </div>

        </div><!-- /.services-list -->

    </div><!-- /#tab-services -->

</div><!-- /.client-wrap -->

<footer class="client-footer">
    &copy; 2026 RUSAGRAPHY ROOM LIMITED — Client portal
</footer>

<!-- ── Cart Sidebar ──────────────────────────────── -->
<div class="cart-overlay" id="cartOverlay"></div>
<div class="cart-sidebar" id="cartSidebar">
    <div class="cart-header">
        <div class="cart-title">My Cart</div>
        <button class="cart-close-btn" id="closeCart">&times;</button>
    </div>
    <div class="cart-body" id="cartBody">
        <div class="cart-empty" id="cartEmpty">
            <div class="cart-empty-icon">🛒</div>
            <p>Your cart is empty.<br>Add a package to get started.</p>
        </div>
        <div id="cartItems"></div>
    </div>
    <div class="cart-footer" id="cartFooter" style="display:none;">
        <div class="cart-total-row">
            <div class="cart-total-label">Total</div>
            <div class="cart-total-amount" id="cartTotal">0 RWF</div>
        </div>
        <button class="btn-checkout" id="btnCheckout">BOOK NOW — SEND ENQUIRY</button>
        <button class="btn-clear-cart" id="btnClearCart">Clear cart</button>
    </div>
</div>

<!-- ── Scripts ─────────────────────────────────────── -->
<script>
// ── Tab switching ────────────────────────────────
document.querySelectorAll('.tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});

// ── Cart state ───────────────────────────────────
var cart = {}; // { id: { name, price, cat } }

var cartCountEl  = document.getElementById('cartCount');
var cartBody     = document.getElementById('cartBody');
var cartEmpty    = document.getElementById('cartEmpty');
var cartItemsEl  = document.getElementById('cartItems');
var cartFooter   = document.getElementById('cartFooter');
var cartTotalEl  = document.getElementById('cartTotal');

function formatPrice(n) {
    return n.toLocaleString('fr-RW') + ' RWF';
}

function renderCart() {
    var keys  = Object.keys(cart);
    var total = 0;

    cartItemsEl.innerHTML = '';

    keys.forEach(function (id) {
        var item = cart[id];
        total += item.price;

        var div = document.createElement('div');
        div.className = 'cart-item';
        div.innerHTML =
            '<div class="cart-item-icon">' +
                '<svg width="22" height="22" viewBox="0 0 40 40" fill="none">' +
                '<rect x="6" y="12" width="28" height="18" rx="3" stroke="white" stroke-width="1.5"/>' +
                '<circle cx="20" cy="21" r="4" stroke="white" stroke-width="1.5"/>' +
                '</svg>' +
            '</div>' +
            '<div class="cart-item-info">' +
                '<div class="cart-item-name">' + item.name + '</div>' +
                '<div class="cart-item-cat">' + item.cat + '</div>' +
            '</div>' +
            '<div class="cart-item-price">' + formatPrice(item.price) + '</div>' +
            '<button class="cart-item-remove" data-remove="' + id + '" title="Remove">×</button>';
        cartItemsEl.appendChild(div);
    });

    // Remove buttons
    cartItemsEl.querySelectorAll('[data-remove]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            removeFromCart(this.dataset.remove);
        });
    });

    var count = keys.length;
    cartCountEl.textContent = count;
    cartCountEl.style.display = count > 0 ? 'flex' : 'none';

    if (count === 0) {
        cartEmpty.style.display = '';
        cartFooter.style.display = 'none';
    } else {
        cartEmpty.style.display = 'none';
        cartFooter.style.display = '';
        cartTotalEl.textContent = formatPrice(total);
    }
}

function addToCart(id, name, price, cat) {
    cart[id] = { name: name, price: parseInt(price), cat: cat };
    renderCart();
    // update button
    var btn = document.querySelector('[data-id="' + id + '"]');
    if (btn) { btn.textContent = '✓ Added'; btn.classList.add('in-cart'); }
}

function removeFromCart(id) {
    delete cart[id];
    renderCart();
    var btn = document.querySelector('[data-id="' + id + '"]');
    if (btn) { btn.textContent = 'Add to Cart'; btn.classList.remove('in-cart'); }
}

// ── Add to cart buttons ───────────────────────────
document.querySelectorAll('.btn-add-cart').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var id    = this.dataset.id;
        var name  = this.dataset.name;
        var price = this.dataset.price;
        var cat   = this.dataset.cat;

        if (cart[id]) {
            removeFromCart(id);
        } else {
            addToCart(id, name, price, cat);
        }
    });
});

// ── Cart sidebar open/close ──────────────────────
var cartOverlay = document.getElementById('cartOverlay');
var cartSidebar = document.getElementById('cartSidebar');

function openCart()  { cartOverlay.classList.add('open'); cartSidebar.classList.add('open'); }
function closeCart() { cartOverlay.classList.remove('open'); cartSidebar.classList.remove('open'); }

document.getElementById('openCart').addEventListener('click', openCart);
document.getElementById('closeCart').addEventListener('click', closeCart);
cartOverlay.addEventListener('click', closeCart);

// ── Clear cart ───────────────────────────────────
document.getElementById('btnClearCart').addEventListener('click', function () {
    cart = {};
    document.querySelectorAll('.btn-add-cart').forEach(function (btn) {
        btn.textContent = 'Add to Cart';
        btn.classList.remove('in-cart');
    });
    renderCart();
});

// ── Checkout / Book now ──────────────────────────
document.getElementById('btnCheckout').addEventListener('click', function () {
    var keys = Object.keys(cart);
    if (keys.length === 0) return;

    var lines = keys.map(k => cart[k].name + ' — ' + formatPrice(cart[k].price));
    var total = keys.reduce((s, k) => s + cart[k].price, 0);
    var itemsArr = keys.map(k => ({ id: k, name: cart[k].name, price: cart[k].price, cat: cart[k].cat }));

    // Save order to database
    var fd = new FormData();
    fd.append('action', 'save_order');
    fd.append('items', JSON.stringify(itemsArr));
    fd.append('total', total);
    fetch('message.php', { method: 'POST', body: fd });

    Swal.fire({
        icon: 'success',
        title: 'Enquiry Sent!',
        html: '<p style="font-size:14px;color:rgba(255,255,255,0.7);line-height:1.8;text-align:left;">' +
              lines.join('<br>') +
              '<br><br><strong style="color:#fff;">Total: ' + formatPrice(total) + '</strong>' +
              '<br><span style="font-size:12px;color:rgba(255,255,255,0.4);">Our team will contact you within 24 hours to confirm your booking.</span>' +
              '</p>',
        confirmButtonColor: '#ffffff',
        background: '#1a1a1a',
        color: '#ffffff'
    }).then(function () {
        // Reset cart after checkout
        cart = {};
        document.querySelectorAll('.btn-add-cart').forEach(function (btn) {
            btn.textContent = 'Add to Cart';
            btn.classList.remove('in-cart');
        });
        renderCart();
        closeCart();
    });
});

renderCart();
</script>

</body>
</html>