<!doctype html>
<html lang="vi">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#21140D">
    <title>Coffee House — Thực đơn &amp; Quản trị</title>
    <link rel="stylesheet" href="tai-nguyen/giao-dien.css">
    <script src="tai-nguyen/ung-dung.js" defer></script>
  </head>
  <body>
    <div class="app-shell">
      <!-- SIDEBAR ĐỒNG BỘ THEO MENU (IMAGE 3) -->
      <aside class="sidebar">
        <a class="brand" id="brand-home" href="index.php" aria-label="Coffee House trang chủ">
          <span class="brand-mark">☕</span>
          <span class="brand-copy">
            <strong>Coffee House</strong>
            <small>Good Coffee Good Mood</small>
          </span>
        </a>
        <div class="sidebar-label">ĐIỀU HƯỚNG</div>
        <nav class="side-nav" aria-label="Điều hướng chính">
          <a class="nav-link active" href="#menu" data-view="menu"><span class="nav-icon">▦</span>Thực đơn</a>
          <a class="nav-link" href="#pos" data-view="pos"><span class="nav-icon">₫</span>Bán hàng &amp; Bàn</a>
          <a class="nav-link" href="#reports" data-view="reports" data-admin-only hidden><span class="nav-icon">◷</span>Thống kê</a>
          <a class="nav-link" href="#admin" data-view="admin" data-admin-only hidden><span class="nav-icon">⚙</span>Quản trị</a>
        </nav>
        <div class="sidebar-bottom">
          <!-- HỘP QUÉT QR MENU (IMAGE 3) -->
          <div class="coffee-qr-card">
            <span class="qr-icon">📱</span>
            <p><strong>Quét QR Code</strong><br>để xem thực đơn</p>
          </div>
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
              <button class="button button-caramel" id="hero-order-btn" type="button">Khám phá ngay →</button>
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
            <span class="hero-beans-bg" aria-hidden="true">☕</span>
          </section>

          <!-- CHỌN BÀN NGỒI NGAY TẠI TRANG CHỦ -->
          <section class="table-picker" aria-label="Chọn bàn ngồi">
            <div class="table-picker-heading">
              <div>
                <p class="eyebrow">SƠ ĐỒ BÀN</p>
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
          </section>

          <!-- CATEGORY PILLS BAR (IMAGE 3) -->
          <div class="category-pills-bar" id="category-pills">
            <button class="category-pill-btn active" data-category="" type="button"><span class="pill-icon">☕</span> Tất cả</button>
            <button class="category-pill-btn" data-category="Cà phê" type="button"><span class="pill-icon">☕</span> Cà phê</button>
            <button class="category-pill-btn" data-category="Trà" type="button"><span class="pill-icon">🍃</span> Trà</button>
            <button class="category-pill-btn" data-category="Đá xay" type="button"><span class="pill-icon">🧋</span> Đá xay</button>
            <button class="category-pill-btn" data-category="Bánh ngọt" type="button"><span class="pill-icon">🧁</span> Bánh ngọt</button>
            <button class="category-pill-btn" data-category="Món đặc biệt" type="button"><span class="pill-icon">✨</span> Món đặc biệt</button>
          </div>

          <!-- PAGE HEADING -->
          <section class="page-heading" id="menu">
            <div>
              <p class="eyebrow" id="page-eyebrow">THỰC ĐƠN COFFEE HOUSE</p>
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
              <div class="stat-icon stat-coffee">☕</div>
              <div><p>Tổng số món</p><strong id="stat-total">—</strong><small>món trong thực đơn</small></div>
              <span class="stat-decoration">✳</span>
            </article>
            <article class="stat-card">
              <div class="stat-icon stat-green">✓</div>
              <div><p>Đang bán / Theo mùa</p><strong id="stat-available">—</strong><small>khách có thể gọi món</small></div>
              <span class="stat-decoration">✳</span>
            </article>
            <article class="stat-card">
              <div class="stat-icon stat-peach">◈</div>
              <div><p>Danh mục</p><strong id="stat-categories">—</strong><small>nhóm đồ uống &amp; bánh</small></div>
              <span class="stat-decoration">✳</span>
            </article>
            <article class="stat-card">
              <div class="stat-icon stat-blue">₫</div>
              <div><p>Giá trung bình</p><strong id="stat-average">—</strong><small>mỗi món</small></div>
              <span class="stat-decoration">✳</span>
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
                    <th class="product-column">MÓN</th>
                    <th>DANH MỤC</th>
                    <th>GIÁ BÁN</th>
                    <th id="status-heading" data-admin-only hidden>TRẠNG THÁI</th>
                    <th class="actions-heading" id="actions-heading" data-admin-only hidden>THAO TÁC</th>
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
            <button class="button button-primary cart-pay" id="checkout-button" type="button">Thanh toán &amp; Chốt đơn →</button>
            <div class="cart-promo-box">
              <span class="promo-gift-icon">🎁</span>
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
                <span class="kpi-title">💰 Doanh thu hôm nay</span>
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
                <span class="kpi-title">🧾 Giá trị trung bình</span>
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
                <span class="kpi-title">⏰ Giờ cao điểm</span>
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
                  <p class="eyebrow">TỔNG DOANH THU</p>
                  <h3>Doanh thu 7 ngày gần nhất</h3>
                </div>
                <span class="menu-count" id="daily-chart-summary">0 ₫</span>
              </div>
              <div class="bar-chart-visual" id="daily-chart"></div>
            </div>

            <!-- CHỈ SỐ KINH DOANH (IMAGE 1) -->
            <div class="business-metrics-card">
              <p class="eyebrow">CHỈ SỐ TỔNG QUAN</p>
              <div class="business-item">
                <div>
                  <p>Khách hàng hôm nay</p>
                  <strong id="biz-customers">0</strong>
                </div>
                <span style="font-size: 20px; color: var(--caramel);">👤</span>
              </div>
              <div class="business-item">
                <div>
                  <p>Khách hàng khác nhau</p>
                  <strong id="biz-total-customers">0</strong>
                </div>
                <span style="font-size: 20px; color: var(--status-blue);">👥</span>
              </div>
              <div class="business-item">
                <div>
                  <p>Tổng hóa đơn đã bán</p>
                  <strong id="report-orders">0</strong>
                </div>
                <span style="font-size: 20px; color: var(--status-green);">🧾</span>
              </div>
              <div class="business-item">
                <div>
                  <p>Doanh thu ghi nhận</p>
                  <strong id="report-revenue">0 ₫</strong>
                </div>
                <span style="font-size: 20px; color: var(--coffee-primary);">💰</span>
              </div>
              <div class="business-item">
                <div>
                  <p>Số món đã bán</p>
                  <strong id="report-quantity">0 món</strong>
                </div>
                <span style="font-size: 20px; color: var(--status-green);">☕</span>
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
              <button class="button button-outline" id="export-orders-button" type="button">Xuất XML</button>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>MÃ HÓA ĐƠN</th>
                    <th>NGÀY GIỜ</th>
                    <th>BÀN / KÊNH</th>
                    <th>THANH TOÁN</th>
                    <th>TRẠNG THÁI</th>
                    <th>TỔNG TIỀN</th>
                    <th>HÓA ĐƠN</th>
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
                  <h2>Tài khoản đang đăng nhập</h2>
                  <p>Quyền quản lý cửa hàng và phân quyền hệ thống.</p>
                </div>
              </div>
              <div id="user-list" class="report-list"></div>
            </section>
          </div>
        </section>

        <footer class="page-footer">
          <span>COFFEE HOUSE &copy; 2026 — GOOD COFFEE GOOD MOOD</span>
          <span>Được pha chế bằng sự tận tâm <b>♥</b></span>
        </footer>
      </main>
    </div>

    <!-- DIALOG THÊM / SỬA MÓN -->
    <dialog class="item-dialog" id="item-dialog" aria-labelledby="dialog-title">
      <form id="item-form">
        <div class="dialog-header">
          <div><p class="eyebrow">COFFEE HOUSE MENU</p><h2 id="dialog-title">Thêm món mới</h2></div>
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

    <!-- DIALOG HÓA ĐƠN -->
    <dialog class="item-dialog invoice-dialog" id="invoice-dialog" aria-labelledby="invoice-title">
      <div class="invoice-print-area">
        <div class="dialog-header">
          <div><p class="eyebrow">COFFEE HOUSE</p><h2 id="invoice-title">Hóa đơn thanh toán</h2></div>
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
          <div><p class="eyebrow">TÀI KHOẢN COFFEE HOUSE</p><h2 id="login-title">Đăng nhập</h2></div>
          <button class="dialog-close" id="close-login" type="button" aria-label="Đóng">×</button>
        </div>
        <label class="form-field">
          <span>Tên đăng nhập</span>
          <input name="username" autocomplete="username" placeholder="Tên đăng nhập" required>
        </label>
        <label class="form-field">
          <span>Mật khẩu</span>
          <input name="password" type="password" autocomplete="current-password" placeholder="••••••" required>
        </label>
        <p id="login-result" role="status" aria-live="polite" style="color: var(--status-red); font-size: 11px; margin: 0 0 10px;"></p>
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
          <div><p class="eyebrow">TÀI KHOẢN KHÁCH HÀNG</p><h2 id="register-title">Tạo tài khoản mới</h2></div>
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
        <p id="register-result" role="status" aria-live="polite" style="color: var(--status-red); font-size: 11px; margin: 0 0 10px;"></p>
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