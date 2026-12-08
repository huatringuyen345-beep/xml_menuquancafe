<!doctype html>
<html lang="vi">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F312B">
    <title>Coffee House — Thực đơn &amp; Quản trị</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&display=swap">
    <link rel="stylesheet" href="tai-nguyen/giao-dien.css?v=<?= (int) @filemtime(__DIR__ . '/tai-nguyen/giao-dien.css') ?>">
    <script src="tai-nguyen/ung-dung.js?v=<?= (int) @filemtime(__DIR__ . '/tai-nguyen/ung-dung.js') ?>" defer></script>
  </head>
  <body>
    <div class="app-shell">
      <!-- SIDEBAR ĐỒNG BỘ THEO MENU (IMAGE 3) -->
      <aside class="sidebar">
        <a class="brand" id="brand-home" href="index.php" aria-label="Coffee House trang chủ">
          <span class="brand-mark"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v3M10 2v3M14 2v3"/></svg></span>
          <span class="brand-copy">
            <strong>Coffee House</strong>
            <small>Good Coffee Good Mood</small>
          </span>
        </a>
        <div class="sidebar-label">Điều hướng</div>
        <nav class="side-nav" aria-label="Điều hướng chính">
          <a class="nav-link active" href="#menu" data-view="menu"><span class="nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></span>Thực đơn</a>
          <a class="nav-link" href="#pos" data-view="pos"><span class="nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 2v20l3-2 2 2 3-2 3 2 2-2 3 2V2l-3 2-2-2-3 2-3-2-2 2Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span>Bán hàng &amp; Bàn</a>
          <a class="nav-link" href="#reports" data-view="reports" data-admin-only hidden><span class="nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/></svg></span>Thống kê</a>
          <a class="nav-link" href="#admin" data-view="admin" data-admin-only hidden><span class="nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/></svg></span>Quản trị</a>
        </nav>
        <div class="sidebar-bottom">
          <div class="user-card">
            <span class="avatar">CH</span>
            <div class="user-info">
              <strong id="sidebar-user">Khách hàng</strong>
              <small id="sidebar-role">Xem thực đơn</small>
            </div>
          </div>
        </div>
      </aside>

      <!-- MAIN CONTENT -->
      <main class="main-content">
        <!-- TOPBAR -->
        <header class="topbar">
          <div class="breadcrumb">
            <span>Coffee House</span><b>/</b><strong id="breadcrumb-view">Thực đơn</strong>
          </div>
          <div class="topbar-right">
            <span class="today-label"><span class="live-dot"></span> Hôm nay, <span id="today-date"></span></span>
            <span class="customer-points-badge" id="customer-points" hidden aria-live="polite">
              <span class="customer-points-icon" aria-hidden="true">★</span>
              <strong id="customer-points-value">...</strong>
              <small>điểm</small>
            </span>
            <button class="icon-button" id="refresh-button" type="button" aria-label="Tải lại menu" title="Tải lại dữ liệu">↻</button>
            <span id="admin-identity" hidden></span>
            <button class="button button-outline" id="login-button" type="button">Đăng nhập / Đăng ký</button>
            <button class="button button-outline" id="logout-button" type="button" hidden>Đăng xuất</button>
          </div>
        </header>

        <!-- VIEW: THỰC ĐƠN (#menu) -->
        <div id="menu-view-wrapper">
          <!-- HERO PROMO BANNER (IMAGE 3) -->
          <section class="menu-hero-banner" id="menu-hero">
            <div class="hero-content">
              <span class="hero-badge">Cà Phê Nguyên Chất</span>
              <h2 class="hero-title">Cà phê Thơm ngon</h2>
              <p class="hero-subtitle">Cho một ngày tuyệt vời! Khám phá cà phê rang xay nguyên bản và trà sữa mát lạnh.</p>
              <button class="button button-caramel" id="hero-order-btn" type="button">Gọi món ngay</button>
            </div>
            <div class="hero-promo">
              <div class="promo-tag">
                <div>
                  <span>Giảm ngay</span>
                  <strong>20%</strong>
                </div>
                <span>cho hóa đơn từ 100k</span>
              </div>
            </div>
                      </section>

          <!-- CHỌN BÀN NGỒI NGAY TẠI TRANG CHỦ -->
          <section class="table-picker" aria-label="Chọn bàn ngồi">
            <div class="table-picker-heading">
              <div>
                <p class="eyebrow">Sơ đồ bàn</p>
                <h2>Chọn bàn ngồi</h2>
              </div>
              <div class="floor-legend">
                <span class="legend-item"><span class="legend-dot available"></span> Trống</span>
                <span class="legend-item"><span class="legend-dot busy"></span> Có khách</span>
                <span class="legend-item"><span class="legend-dot reserved"></span> Đặt trước</span>
              </div>
            </div>
            <div class="floor-scroll"><div class="floor-map" id="floor-map" aria-label="Sơ đồ bàn 2D"></div></div>
            <div class="floor-admin" data-admin-only hidden>
              <span>Bàn đang chọn: <strong id="floor-selected">—</strong></span>
              <button class="button button-outline" type="button" data-set-status="available">Đặt Trống</button>
              <button class="button button-outline" type="button" data-set-status="reserved">Đặt trước</button>
              <button class="button button-outline" type="button" data-set-status="busy">Có khách</button>
            </div>
            <div class="table-management" data-admin-only hidden>
              <form id="table-config-form" class="table-management-form">
                <h3>Chỉnh sửa bàn đang chọn</h3>
                <label class="form-field">
                  <span>Sức chứa (người)</span>
                  <input id="table-edit-seats" type="number" min="1" max="18" required>
                </label>
                <label class="form-field">
                  <span>Kích thước hiển thị</span>
                  <select id="table-edit-size">
                    <option value="2">2</option><option value="4">4</option><option value="6">6</option>
                    <option value="12">12</option><option value="18">18</option>
                  </select>
                </label>
                <button class="button button-primary" type="submit">Lưu thay đổi</button>
                <button class="button button-outline" id="delete-table-button" type="button">Xóa bàn</button>
              </form>
              <form id="add-table-form" class="table-management-form">
                <h3>Thêm bàn mới</h3>
                <label class="form-field">
                  <span>Khu vực</span>
                  <select id="new-table-zone">
                    <option value="Sân thượng">Sân thượng</option>
                    <option value="Trong nhà">Trong nhà</option>
                  </select>
                </label>
                <label class="form-field">
                  <span>Sức chứa (người)</span>
                  <input id="new-table-seats" type="number" min="1" max="18" value="2" required>
                </label>
                <label class="form-field">
                  <span>Kích thước hiển thị</span>
                  <select id="new-table-size">
                    <option value="2">2</option><option value="4">4</option><option value="6">6</option>
                    <option value="12">12</option><option value="18">18</option>
                  </select>
                </label>
                <button class="button button-primary" type="submit">Thêm bàn</button>
              </form>
            </div>
          </section>

          <!-- COMBO TIẾT KIỆM (đọc từ data/combo.xml) -->
          <section class="combo-section" id="combo-section" aria-labelledby="combo-title" hidden>
            <div class="combo-heading">
              <h2 id="combo-title">Combo tiết kiệm</h2>
              <p>Chọn trọn combo để rẻ hơn mua lẻ từng món.</p>
              <button class="button button-primary" id="add-combo-section-button" type="button" data-admin-only hidden>＋ Thêm combo</button>
            </div>
            <div class="combo-list" id="combo-list"></div>
          </section>

          <!-- CATEGORY PILLS BAR (IMAGE 3) -->
          <div class="category-pills-bar" id="category-pills">
            <button class="category-pill-btn active" data-category="" type="button"><span class="pill-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v3M10 2v3M14 2v3"/></svg></span> Tất cả</button>
            <button class="category-pill-btn" data-category="Cà phê" type="button"><span class="pill-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v3M10 2v3M14 2v3"/></svg></span> Cà phê</button>
            <button class="category-pill-btn" data-category="Trà" type="button"><span class="pill-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 20A7 7 0 0 1 4 13c0-6 7-10 16-10 0 9-4 17-9 17Z"/><path d="M4 21c3-6 6-9 11-12"/></svg></span> Trà</button>
            <button class="category-pill-btn" data-category="Đá xay" type="button"><span class="pill-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14l-2 18H7Z"/><path d="M6 9h12"/></svg></span> Đá xay</button>
            <button class="category-pill-btn" data-category="Bánh ngọt" type="button"><span class="pill-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21h16v-7a3 3 0 0 0-3-3H7a3 3 0 0 0-3 3Z"/><path d="M12 11V7"/><path d="M12 7c-1-1-1-2 0-3 1 1 1 2 0 3Z"/></svg></span> Bánh ngọt</button>
            <button class="category-pill-btn" data-category="Món đặc biệt" type="button"><span class="pill-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8Z"/><path d="M19 17v4M17 19h4"/></svg></span> Món đặc biệt</button>
          </div>

          <!-- PAGE HEADING -->
          <section class="page-heading" id="menu">
            <div>
              <p class="eyebrow" id="page-eyebrow"></p>
              <h1 id="page-title">Thực đơn Coffee House</h1>
              <p class="page-subtitle" id="page-subtitle">Khám phá các món cà phê rang xay, trà hoa quả và bánh ngọt tươi mới.</p>
            </div>
            <div class="heading-actions">
              <button class="button button-outline" id="export-button" type="button" data-admin-only hidden><span class="button-symbol">↓</span> Xuất XML</button>
              <button class="button button-primary" id="add-button" type="button" data-admin-only hidden><span class="button-symbol">＋</span> Thêm món mới</button>
            </div>
          </section>

          <!-- STATS GRID (DÀNH CHO QUẢN TRỊ) -->
          <section class="stats-grid" id="statistics" aria-label="Thống kê menu" data-admin-only hidden>
            <article class="stat-card">
              <div class="stat-icon stat-coffee"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v3M10 2v3M14 2v3"/></svg></div>
              <div><p>Tổng số món</p><strong id="stat-total">—</strong><small>món trong thực đơn</small></div>
            </article>
            <article class="stat-card">
              <div class="stat-icon stat-green"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></div>
              <div><p>Đang bán / Theo mùa</p><strong id="stat-available">—</strong><small>khách có thể gọi món</small></div>
            </article>
            <article class="stat-card">
              <div class="stat-icon stat-peach"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12V4h8l10 10-8 8Z"/><circle cx="7.5" cy="8.5" r="1.2"/></svg></div>
              <div><p>Danh mục</p><strong id="stat-categories">—</strong><small>nhóm đồ uống &amp; bánh</small></div>
            </article>
            <article class="stat-card">
              <div class="stat-icon stat-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M16 14.5h2"/></svg></div>
              <div><p>Giá trung bình</p><strong id="stat-average">—</strong><small>mỗi món</small></div>
            </article>
          </section>

          <!-- MENU PANEL (HỖ TRỢ CẢ THẺ MÓN IMAGE 3 VÀ BẢNG ADMIN) -->
          <section class="menu-panel" id="menu-panel" aria-label="Danh sách món trong menu">
            <div class="panel-heading">
              <div>
                <h2>Danh sách thức uống &amp; Món tráng miệng</h2>
                <p id="menu-description">Chọn món yêu thích từ thực đơn của quán.</p>
              </div>
              <div style="display: flex; align-items: center; gap: 10px;">
                <div class="view-toggle">
                  <button class="view-toggle-btn active" id="view-cards-btn" type="button" title="Dạng thẻ (Grid)">▦</button>
                  <button class="view-toggle-btn" id="view-table-btn" type="button" title="Dạng bảng (Table)">▤</button>
                </div>
                <span class="menu-count" id="menu-count">Đang tải...</span>
              </div>
            </div>

            <div class="toolbar">
              <label class="search-box">
                <span aria-hidden="true">⌕</span>
                <input id="search-input" type="search" placeholder="Tìm tên món, mô tả, danh mục..." autocomplete="off">
                <kbd>/</kbd>
              </label>
              <label class="filter-select">
                <span class="sr-only">Lọc theo danh mục</span>
                <select id="category-filter"><option value="">Tất cả danh mục</option></select>
                <span aria-hidden="true">⌄</span>
              </label>
              <label class="filter-select status-filter" data-admin-only hidden>
                <span class="sr-only">Lọc theo trạng thái</span>
                <select id="status-filter">
                  <option value="">Tất cả trạng thái</option>
                  <option value="available">Đang bán</option>
                  <option value="sold_out">Tạm hết</option>
                  <option value="seasonal">Theo mùa</option>
                  <option value="hidden">Tạm ẩn</option>
                </select>
                <span aria-hidden="true">⌄</span>
              </label>
            </div>

            <!-- CHẾ ĐỘ XEM THẺ (CARD GRID CHUẨN MENU IMAGE 3) -->
            <div class="product-cards-container" id="product-cards-container"></div>

            <!-- CHẾ ĐỘ XEM BẢNG (TABLE VIEW) -->
            <div class="table-wrap" id="menu-table-wrap" hidden>
              <table>
                <thead>
                  <tr>
                    <th class="product-column">Món</th>
                    <th>Danh mục</th>
                    <th>Giá bán</th>
                    <th id="status-heading" data-admin-only hidden>Trạng thái</th>
                    <th class="actions-heading" id="actions-heading" data-admin-only hidden>Thao tác</th>
                  </tr>
                </thead>
                <tbody id="menu-table-body">
                  <tr><td class="loading-cell" colspan="3">Đang tải thực đơn...</td></tr>
                </tbody>
              </table>
            </div>

            <div class="table-footer">
              <span id="results-label"></span>
              <span class="footer-hint">Dữ liệu được lưu trữ trực tiếp trong cơ sở dữ liệu XML.</span>
            </div>
          </section>
        </div>

        <!-- VIEW: BÁN HÀNG & BÀN / POS (#pos - IMAGE 2 + IMAGE 3) -->
        <section class="app-view pos-layout" id="pos" hidden>
          <div class="pos-products">
            <div class="panel-heading">
              <div>
                <h2>Bán hàng &amp; Quản lý bàn</h2>
                <p>Chọn bàn và thêm món vào hóa đơn thanh toán.</p>
              </div>
            </div>

            <div class="pos-toolbar">
              <input id="pos-search" type="search" placeholder="Tìm món để thêm vào đơn...">
              <select id="pos-mode">
                <option value="Tại quán">Dùng tại quán</option>
                <option value="Mang đi">Mang đi (Takeaway)</option>
              </select>
            </div>
            <div class="product-grid" id="pos-products"></div>
          </div>

          <!-- GIỎ HÀNG & HÓA ĐƠN (IMAGE 3 RIGHT PANEL) -->
          <aside class="pos-cart">
            <div class="panel-heading">
              <div>
                <h2>Giỏ hàng / Hóa đơn</h2>
                <p id="cart-count">Chưa có món</p>
              </div>
            </div>
            <div class="cart-fields">
              <input id="table-name" value="Bàn 01" placeholder="Số bàn / Tên khách">
              <input id="customer-name" maxlength="100" placeholder="Tên khách hàng (không bắt buộc)">
              <select id="payment-method">
                <option>Tiền mặt</option>
                <option>Chuyển khoản / VietQR</option>
                <option>Ví điện tử</option>
              </select>
              <select id="tax-rate">
                <option value="0">Không VAT</option>
                <option value="8">VAT 8%</option>
                <option value="10">VAT 10%</option>
              </select>
              <input id="cart-discount" type="number" min="0" value="0" placeholder="Giảm giá (₫)">
            </div>
            <div id="cart-items" class="cart-items"></div>
            <div class="cart-total">
              <span>Tổng thanh toán</span>
              <strong id="cart-total">0 ₫</strong>
            </div>
            <button class="button button-primary cart-pay" id="checkout-button" type="button">Thanh toán và chốt đơn</button>
            <div class="cart-promo-box">
              <span class="promo-gift-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v8h14v-8"/><path d="M12 8c-2-4-6-3-5 0M12 8c2-4 6-3 5 0"/></svg></span>
              <div>
                <strong>Ưu đãi đặc biệt</strong>
                <small>Giảm ngay 20% cho hóa đơn từ 100.000 ₫</small>
              </div>
            </div>
          </aside>
        </section>

        <!-- VIEW: THỐNG KÊ & DASHBOARD (#reports - IMAGE 1 ĐỒNG BỘ MÀU CÀ PHÊ) -->
        <section class="app-view" id="reports" hidden>
          <!-- THẺ CHỈ SỐ KINH DOANH -->
          <div class="kpi-progress-grid">
            <article class="kpi-progress-card">
              <div class="kpi-header">
                <span class="kpi-title"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M16 14.5h2"/></svg>Doanh thu hôm nay</span>
                <span class="kpi-number" id="kpi-today-revenue">0 ₫</span>
              </div>
              <div class="kpi-progress-track">
                <div class="kpi-progress-bar bar-green" id="kpi-today-bar" style="width: 0%;"></div>
              </div>
              <div class="kpi-footer">
                <span id="kpi-today-orders">0 đơn</span>
                <span>Hôm nay</span>
              </div>
            </article>

            <article class="kpi-progress-card">
              <div class="kpi-header">
                <span class="kpi-title"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 2v20l3-2 2 2 3-2 3 2 2-2 3 2V2l-3 2-2-2-3 2-3-2-2 2Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>Giá trị trung bình</span>
                <span class="kpi-number" id="kpi-average-order">0 ₫</span>
              </div>
              <div class="kpi-progress-track">
                <div class="kpi-progress-bar bar-amber" id="kpi-average-bar" style="width: 0%;"></div>
              </div>
              <div class="kpi-footer">
                <span>Trung bình / hóa đơn</span>
                <span id="kpi-total-orders">0 đơn</span>
              </div>
            </article>

            <article class="kpi-progress-card">
              <div class="kpi-header">
                <span class="kpi-title"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Giờ cao điểm</span>
                <span class="kpi-number" id="kpi-peak-hour">Chưa có</span>
              </div>
              <div class="kpi-progress-track">
                <div class="kpi-progress-bar bar-coffee" id="kpi-peak-bar" style="width: 0%;"></div>
              </div>
              <div class="kpi-footer">
                <span id="kpi-peak-orders">Chưa có dữ liệu</span>
                <span>Khung giờ bận nhất</span>
              </div>
            </article>
          </div>

          <!-- BIỂU ĐỒ DOANH THU & DỮ LIỆU KINH DOANH (IMAGE 1) -->
          <div class="dashboard-grid">
            <!-- BIỂU ĐỒ CỘT DOANH THU HÀNG THÁNG -->
            <div class="chart-card">
              <div class="chart-header">
                <div>
                  <p class="eyebrow">Tổng doanh thu</p>
                  <h3>Doanh thu 7 ngày gần nhất</h3>
                </div>
                <span class="menu-count" id="daily-chart-summary">0 ₫</span>
              </div>
              <div class="bar-chart-visual" id="daily-chart"></div>
            </div>

            <!-- CHỈ SỐ KINH DOANH (IMAGE 1) -->
            <div class="business-metrics-card">
              <p class="eyebrow">Chỉ số tổng quan</p>
              <div class="business-item">
                <div>
                  <p>Khách hàng hôm nay</p>
                  <strong id="biz-customers">0</strong>
                </div>
                <span style="color: var(--caramel);"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
              </div>
              <div class="business-item">
                <div>
                  <p>Khách hàng khác nhau</p>
                  <strong id="biz-total-customers">0</strong>
                </div>
                <span style="color: var(--status-blue);"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a7 7 0 0 1 4 6"/></svg></span>
              </div>
              <div class="business-item">
                <div>
                  <p>Tổng hóa đơn đã bán</p>
                  <strong id="report-orders">0</strong>
                </div>
                <span style="color: var(--status-green);"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 2v20l3-2 2 2 3-2 3 2 2-2 3 2V2l-3 2-2-2-3 2-3-2-2 2Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span>
              </div>
              <div class="business-item">
                <div>
                  <p>Doanh thu ghi nhận</p>
                  <strong id="report-revenue">0 ₫</strong>
                </div>
                <span style="color: var(--coffee-primary);"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M16 14.5h2"/></svg></span>
              </div>
              <div class="business-item">
                <div>
                  <p>Số món đã bán</p>
                  <strong id="report-quantity">0 món</strong>
                </div>
                <span style="color: var(--status-green);"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v3M10 2v3M14 2v3"/></svg></span>
              </div>
            </div>
          </div>

          <!-- TOP MÓN BÁN CHẠY (IMAGE 1) & PHƯƠNG THỨC THANH TOÁN -->
          <div class="report-grid">
            <section class="menu-panel">
              <div class="panel-heading">
                <div>
                  <h2>Top món bán chạy</h2>
                  <p>Xếp hạng thức uống &amp; bánh theo số lượng đã bán.</p>
                </div>
              </div>
              <div id="top-products" class="report-list"></div>
            </section>
            <section class="menu-panel">
              <div class="panel-heading">
                <div>
                  <h2>Phương thức thanh toán</h2>
                  <p>Tỷ trọng doanh số theo kênh thu ngân.</p>
                </div>
              </div>
              <div id="payment-report" class="report-list"></div>
            </section>
          </div>

          <!-- LỊCH SỬ GIAO DỊCH -->
          <section class="menu-panel transactions">
            <div class="panel-heading">
              <div>
                <h2>Lịch sử giao dịch gần đây</h2>
                <p>Tra cứu chi tiết hóa đơn bán hàng.</p>
              </div>
              <div style="display: flex; gap: 10px;">
                <button class="button button-outline" id="export-report-button" type="button">Xuất Excel</button>
                <button class="button button-outline" id="export-orders-button" type="button">Xuất hóa đơn XML</button>
              </div>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Mã hóa đơn</th>
                    <th>Ngày giờ</th>
                    <th>Bàn / kênh</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái</th>
                    <th>Tổng tiền</th>
                    <th>Hóa đơn</th>
                  </tr>
                </thead>
                <tbody id="order-history"></tbody>
              </table>
            </div>
          </section>
        </section>

        <!-- VIEW: QUẢN TRỊ (#admin) -->
        <section class="app-view" id="admin" hidden>
          <div class="admin-grid">
            <section class="menu-panel">
              <div class="panel-heading">
                <div>
                  <h2>Quản lý combo</h2>
                  <p>Thêm, sửa, ẩn hoặc xóa các combo trong thực đơn.</p>
                </div>
                <button class="button button-primary" id="add-combo-button" type="button">＋ Thêm combo</button>
              </div>
              <div id="combo-management-list" class="report-list"></div>
            </section>
            <section class="menu-panel">
              <div class="panel-heading">
                <div>
                  <h2>Tài khoản đang đăng nhập</h2>
                  <p>Quyền quản lý cửa hàng và phân quyền hệ thống.</p>
                </div>
              </div>
              <div id="user-list" class="report-list"></div>
            </section>
          </div>
        </section>

        <footer class="page-footer">
          <span>Coffee House &copy; 2026. Good Coffee Good Mood.</span>
          <span>Được pha chế bằng sự tận tâm <b>♥</b></span>
        </footer>
      </main>
    </div>

    <!-- DIALOG THÊM / SỬA MÓN -->
    <dialog class="item-dialog" id="item-dialog" aria-labelledby="dialog-title">
      <form id="item-form">
        <div class="dialog-header">
          <div><p class="eyebrow">Thực đơn</p><h2 id="dialog-title">Thêm món mới</h2></div>
          <button class="dialog-close" id="close-dialog" type="button" aria-label="Đóng">×</button>
        </div>
        <input id="item-id" type="hidden">
        <label class="form-field">
          <span>Tên món <i>*</i></span>
          <input id="item-name" name="name" maxlength="100" placeholder="Ví dụ: Cà phê sữa đá" required>
        </label>
        <div class="form-row">
          <label class="form-field">
            <span>Danh mục <i>*</i></span>
            <select id="item-category" name="category" required>
              <option value="" disabled selected>Chọn danh mục</option>
              <option>Cà phê</option>
              <option>Trà</option>
              <option>Đá xay</option>
              <option>Bánh ngọt</option>
              <option>Món đặc biệt</option>
              <option>Khác</option>
            </select>
          </label>
          <label class="form-field">
            <span>Giá bán (₫) <i>*</i></span>
            <input id="item-price" name="price" type="number" min="0" step="1000" placeholder="35000" required>
          </label>
        </div>
        <label class="form-field">
          <span>Mô tả</span>
          <textarea id="item-description" name="description" rows="3" maxlength="500" placeholder="Mô tả ngắn về hương vị món..."></textarea>
        </label>
        <label class="form-field">
          <span>Nguyên liệu</span>
          <textarea id="item-ingredients" name="ingredients" rows="3" maxlength="500" placeholder="Ví dụ: Cà phê phin, sữa đặc, đá"></textarea>
        </label>
        <div class="form-field">
          <span>Ảnh món</span>
          <input id="item-image-file" name="image_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
          <small>Chọn ảnh JPG, PNG, WEBP hoặc GIF (tối đa 5 MB).</small>
          <div class="menu-image-preview" id="item-image-preview" hidden>
            <img id="item-image-preview-img" alt="Xem trước ảnh món">
          </div>
          <input id="item-image" name="image" maxlength="500" placeholder="Hoặc nhập đường dẫn / URL ảnh">
        </div>
        <label class="form-field">
          <span>Trạng thái món</span>
          <select id="item-status" name="status">
            <option value="available">Đang bán</option>
            <option value="sold_out">Tạm hết</option>
            <option value="seasonal">Theo mùa</option>
            <option value="hidden">Tạm ẩn khỏi thực đơn</option>
          </select>
          <small>Món tạm hết vẫn hiện trong thực đơn nhưng khách chưa thể đặt; món theo mùa vẫn có thể đặt.</small>
        </label>
        <div class="dialog-actions">
          <button class="button button-outline" id="cancel-dialog" type="button">Hủy</button>
          <button class="button button-primary" id="save-button" type="submit">Lưu món</button>
        </div>
      </form>
    </dialog>

    <!-- DIALOG CHI TIẾT / PHÓNG TO ẢNH MÓN -->
    <dialog class="item-dialog product-detail-dialog" id="product-detail-dialog" aria-labelledby="product-detail-name">
      <div class="dialog-header">
        <div><p class="eyebrow" id="product-detail-category">Thực đơn</p><h2 id="product-detail-name">Chi tiết món</h2></div>
        <button class="dialog-close" id="close-product-detail" type="button" aria-label="Đóng">×</button>
      </div>
      <div class="product-detail-content">
        <img id="product-detail-image" alt="">
        <p class="product-detail-description" id="product-detail-description"></p>
        <div class="product-detail-ingredients">
          <strong>Nguyên liệu</strong>
          <p id="product-detail-ingredients"></p>
        </div>
      </div>
    </dialog>

    <!-- DIALOG THÊM / SỬA COMBO -->
    <dialog class="item-dialog" id="combo-dialog" aria-labelledby="combo-dialog-title">
      <form id="combo-form">
        <div class="dialog-header">
          <div><p class="eyebrow">Combo tiết kiệm</p><h2 id="combo-dialog-title">Thêm combo mới</h2></div>
          <button class="dialog-close" id="close-combo-dialog" type="button" aria-label="Đóng">×</button>
        </div>
        <input id="combo-id" type="hidden">
        <label class="form-field">
          <span>Tên combo <i>*</i></span>
          <input id="combo-name" maxlength="100" required placeholder="Ví dụ: Combo Buổi Sáng">
        </label>
        <label class="form-field">
          <span>Mô tả</span>
          <textarea id="combo-description" rows="3" maxlength="500"></textarea>
        </label>
        <div class="form-row">
          <label class="form-field">
            <span>Giá trọn gói (₫) <i>*</i></span>
            <input id="combo-price" type="number" min="0" step="1000" required>
          </label>
          <label class="form-field">
            <span>Trạng thái</span>
            <select id="combo-status">
              <option value="available">Đang bán</option>
              <option value="hidden">Tạm ẩn</option>
            </select>
          </label>
        </div>
        <label class="form-field">
          <span>Ảnh combo</span>
          <input id="combo-image" maxlength="500" placeholder="Ví dụ: Cafe/CF01.jpg hoặc URL ảnh">
        </label>
        <div class="form-field">
          <span>Món trong combo <i>*</i></span>
          <div id="combo-items-editor"></div>
          <button class="button button-outline" id="add-combo-item-button" type="button" style="margin-top: 8px;">＋ Thêm món</button>
        </div>
        <div class="dialog-actions">
          <button class="button button-outline" id="cancel-combo-dialog" type="button">Hủy</button>
          <button class="button button-primary" id="save-combo-button" type="submit">Lưu combo</button>
        </div>
      </form>
    </dialog>

    <!-- DIALOG CHỌN MÓN: nóng/đá, đường, topping, đồ ăn kèm, combo -->
    <dialog class="item-dialog option-dialog" id="option-dialog" aria-labelledby="option-title">
      <form class="option-layout" id="option-form">
        <div class="option-media" id="option-media">
          <img id="option-image" alt="" hidden>
          <span class="option-badge" id="option-badge" hidden></span>
        </div>
        <div class="option-body">
          <div class="dialog-header">
            <div><p class="eyebrow" id="option-category"></p><h2 id="option-title">Chọn món</h2></div>
            <button class="dialog-close" id="close-option" type="button" aria-label="Đóng">×</button>
          </div>
          <p class="option-description" id="option-description"></p>
          <div class="option-combo-items" id="option-combo-items" hidden></div>
          <div class="option-groups" id="option-groups"></div>
          <label class="form-field option-note">
            <span>Ghi chú cho quầy</span>
            <input id="option-note" maxlength="120" placeholder="Ví dụ: ít sữa, không ống hút">
          </label>
          <div class="option-footer">
            <div class="option-counter" role="group" aria-label="Số lượng">
              <button type="button" id="option-minus" aria-label="Giảm số lượng">−</button>
              <span id="option-quantity">1</span>
              <button type="button" id="option-plus" aria-label="Tăng số lượng">+</button>
            </div>
            <button class="button button-primary option-submit" id="option-submit" type="submit">
              <span>Thêm vào đơn</span><strong id="option-total">0 ₫</strong>
            </button>
          </div>
        </div>
      </form>
    </dialog>

    <!-- DIALOG HÓA ĐƠN -->
    <dialog class="item-dialog invoice-dialog" id="invoice-dialog" aria-labelledby="invoice-title">
      <div class="invoice-print-area">
        <div class="dialog-header">
          <div><p class="eyebrow">Coffee House</p><h2 id="invoice-title">Hóa đơn thanh toán</h2></div>
          <button class="dialog-close" id="close-invoice" type="button" aria-label="Đóng">×</button>
        </div>
        <div class="invoice-meta">
          <div><span>Mã hóa đơn</span><strong id="invoice-id"></strong></div>
          <div><span>Ngày giờ</span><strong id="invoice-date"></strong></div>
          <div><span>Bàn / kênh</span><strong id="invoice-table"></strong></div>
          <div><span>Khách hàng</span><strong id="invoice-customer"></strong></div>
          <div><span>Thanh toán</span><strong id="invoice-payment"></strong></div>
        </div>
        <div class="invoice-items" id="invoice-items"></div>
        <div class="invoice-totals">
          <div><span>Tạm tính</span><strong id="invoice-subtotal">0 ₫</strong></div>
          <div><span>Giảm giá</span><strong id="invoice-discount">0 ₫</strong></div>
          <div><span>Thuế</span><strong id="invoice-tax">0 ₫</strong></div>
          <div class="invoice-grand-total"><span>Tổng thanh toán</span><strong id="invoice-total">0 ₫</strong></div>
        </div>
      </div>
      <div class="dialog-actions invoice-actions">
        <button class="button button-outline" id="export-invoice-button" type="button" data-admin-only hidden>Xuất XML</button>
        <button class="button button-primary" id="print-invoice-button" type="button">In hóa đơn</button>
      </div>
    </dialog>

    <!-- DIALOG ĐĂNG NHẬP -->
    <dialog class="item-dialog" id="login-dialog" aria-labelledby="login-title">
      <form id="login-form">
        <div class="dialog-header">
          <div><p class="eyebrow">Tài khoản Coffee House</p><h2 id="login-title">Đăng nhập / tạo tài khoản</h2></div>
          <button class="dialog-close" id="close-login" type="button" aria-label="Đóng">×</button>
        </div>
        <p class="account-hint">Khách mới nhập tên và mật khẩu lần đầu để tự tạo tài khoản.</p>
        <label class="form-field">
          <span>Tên đăng nhập</span>
          <input name="username" autocomplete="username" placeholder="Tên đăng nhập" required>
        </label>
        <label class="form-field">
          <span>Mật khẩu</span>
          <input name="password" type="password" autocomplete="current-password" placeholder="••••••" required>
        </label>
        <p id="login-result" role="status" aria-live="polite" style="color: var(--status-red); font-size: 13px; margin: 0 0 10px;"></p>
        <p class="account-switch">Chưa có tài khoản? <button id="open-register" type="button">Đăng ký</button></p>
        <div class="dialog-actions">
          <button class="button button-outline" id="cancel-login" type="button">Hủy</button>
          <button class="button button-primary" id="submit-login" type="submit">Đăng nhập</button>
        </div>
      </form>
    </dialog>

    <!-- DIALOG ĐĂNG KÝ KHÁCH HÀNG -->
    <dialog class="item-dialog" id="register-dialog" aria-labelledby="register-title">
      <form id="register-form">
        <div class="dialog-header">
          <div><p class="eyebrow">Tài khoản khách hàng</p><h2 id="register-title">Tạo tài khoản mới</h2></div>
          <button class="dialog-close" id="close-register" type="button" aria-label="Đóng">×</button>
        </div>
        <label class="form-field">
          <span>Tên đăng nhập</span>
          <input name="username" autocomplete="username" minlength="3" maxlength="32" placeholder="Ví dụ: nguyen" required>
        </label>
        <label class="form-field">
          <span>Mật khẩu</span>
          <input name="password" type="password" autocomplete="new-password" maxlength="72" required>
        </label>
        <label class="form-field">
          <span>Nhập lại mật khẩu</span>
          <input name="password_confirmation" type="password" autocomplete="new-password" maxlength="72" required>
        </label>
        <p id="register-result" role="status" aria-live="polite" style="color: var(--status-red); font-size: 13px; margin: 0 0 10px;"></p>
        <div class="dialog-actions">
          <button class="button button-outline" id="cancel-register" type="button">Hủy</button>
          <button class="button button-primary" id="submit-register" type="submit">Đăng ký</button>
        </div>
      </form>
    </dialog>

    <!-- TOAST THÔNG BÁO -->
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
  </body>
</html>