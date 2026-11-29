// ==========================================================================
// COFFEE HOUSE — toàn bộ logic giao diện nằm trong MỘT file này.
//
// Mục lục (mỗi mục là một chức năng, code của chức năng nào nằm đúng mục đó):
//   1. Cấu hình & trạng thái dùng chung
//   2. Tiện ích
//   3. Gọi API & tải tệp
//   4. Điều hướng giữa các màn hình
//   5. Thực đơn (hiển thị, lọc, xuất XML)
//   6. Quản lý món (thêm / sửa / xóa, tải ảnh)
//   7. Sơ đồ bàn
//   8. Bán hàng (POS) & giỏ hàng
//   9. Hóa đơn (xem, in, xuất XML)
//  10. Thống kê & Quản trị
//  11. Đăng nhập, đăng ký & phân quyền
//  12. Khởi động
// ==========================================================================
"use strict";

// ==========================================================================
// 1. CẤU HÌNH & TRẠNG THÁI DÙNG CHUNG
// ==========================================================================

const API_BASE = "api.php?route=";
const IMAGE_BASE = "tai-nguyen/";
const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => [...document.querySelectorAll(selector)];

const MENU_STATUS_LABELS = {
  available: "Đang bán",
  sold_out: "Tạm hết",
  seasonal: "Theo mùa",
  hidden: "Tạm ẩn",
};

const TABLE_STATUS_LABELS = {
  available: "Trống",
  busy: "Có khách",
  reserved: "Đặt trước",
};

const VIEW_TITLES = {
  menu: "Thực đơn",
  pos: "Bán hàng & Bàn",
  reports: "Thống kê & Doanh thu",
  admin: "Quản trị",
};

// Sơ đồ bàn: chiều rộng bàn (% chiều rộng sơ đồ) theo số ghế, và các khu vực.
const FLOOR_TABLE_WIDTH = { 2: 7, 4: 9, 6: 11, 8: 13 };
const FLOOR_ZONES = [
  { name: "Sân thượng", top: 2, height: 47 },
  { name: "Trong nhà", top: 53, height: 45 },
];

// Trạng thái dùng chung của cả trang.
const state = {
  menuItems: [],
  tables: [],
  orders: [],
  cart: [],
  currentUser: null,
  isAdmin: false,
  currentInvoice: null,
};

// Các phần tử được dùng ở nhiều chức năng.
const menuBody = $("#menu-table-body");
const productCardsContainer = $("#product-cards-container");
const menuTableWrap = $("#menu-table-wrap");
const searchInput = $("#search-input");
const categoryFilter = $("#category-filter");
const statusFilter = $("#status-filter");
const itemDialog = $("#item-dialog");
const itemForm = $("#item-form");
const toast = $("#toast");

let toastTimer;

// ==========================================================================
// 2. TIỆN ÍCH
// ==========================================================================

// Bỏ dấu tiếng Việt + chữ thường để tìm kiếm không phân biệt dấu.
function normalizeText(value) {
  return String(value || "")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .replaceAll("đ", "d")
    .replaceAll("Đ", "D")
    .toLocaleLowerCase("vi");
}

function formatPrice(price) {
  return new Intl.NumberFormat("vi-VN").format(price) + " ₫";
}

// Escape trước khi ghép dữ liệu vào chuỗi HTML (tên món, tên khách, ...).
function escapeHtml(value) {
  const entities = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" };
  return String(value ?? "").replace(/[&<>"']/g, (char) => entities[char]);
}

function isMenuOrderable(item) {
  return item.status === "available" || item.status === "seasonal";
}

function isMenuVisible(item) {
  return item.status !== "hidden";
}

function showToast(message, isError = false) {
  window.clearTimeout(toastTimer);
  toast.textContent = message;
  toast.classList.toggle("error", isError);
  toast.classList.add("show");
  toastTimer = window.setTimeout(() => toast.classList.remove("show"), 3500);
}

function resolveImageUrl(imagePath) {
  if (!imagePath) return "";
  if (imagePath.startsWith("http://") || imagePath.startsWith("https://") || imagePath.startsWith("data:")) {
    return imagePath;
  }
  return `${IMAGE_BASE}${encodeURI(imagePath.trim())}`;
}

// ==========================================================================
// 3. GỌI API & TẢI TỆP
// ==========================================================================

async function requestJson(url, options = {}) {
  const response = await fetch(url, {
    ...options,
    headers: { "Content-Type": "application/json", ...options.headers },
  });
  const result = await response.json();
  if (!response.ok) {
    // Phiên hết hạn: thoát chế độ quản trị và tải lại thực đơn công khai.
    if (response.status === 401 && state.isAdmin) {
      setAdminMode(null);
      loadMenu();
    }
    throw new Error(result.error || "Không thể hoàn tất yêu cầu.");
  }
  return result;
}

// Gọi một route trả về tệp (XML) rồi cho trình duyệt tải xuống.
async function downloadFile(route, filename, defaultError) {
  const response = await fetch(`${API_BASE}${route}`);
  if (!response.ok) {
    let message = defaultError;
    try {
      message = (await response.json()).error || defaultError;
    } catch {
      // Phản hồi lỗi không phải JSON: dùng thông báo mặc định.
    }
    throw new Error(message);
  }
  const url = URL.createObjectURL(await response.blob());
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  link.click();
  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

// ==========================================================================
// 4. ĐIỀU HƯỚNG GIỮA CÁC MÀN HÌNH
// ==========================================================================

const appViews = $$(".app-view");

function switchView(viewName) {
  if (!state.isAdmin && ["reports", "admin"].includes(viewName)) return;

  $$(".nav-link").forEach((link) => {
    link.classList.toggle("active", link.dataset.view === viewName);
  });
  $("#menu-view-wrapper").hidden = viewName !== "menu";
  appViews.forEach((view) => {
    view.hidden = view.id !== viewName;
  });
  $("#breadcrumb-view").textContent = VIEW_TITLES[viewName] || VIEW_TITLES.menu;

  if (viewName === "pos") renderPos();
  if (viewName === "reports") loadReports();
  if (viewName === "admin") loadUsers();
}

$$(".nav-link").forEach((link) => {
  link.addEventListener("click", (event) => {
    event.preventDefault();
    switchView(link.dataset.view);
  });
});

$("#hero-order-btn").addEventListener("click", () => switchView("pos"));

$("#brand-home").addEventListener("click", (event) => {
  event.preventDefault();
  switchView("menu");
});

// ==========================================================================
// 5. THỰC ĐƠN (HIỂN THỊ, LỌC, XUẤT XML)
// ==========================================================================

async function loadMenu() {
  productCardsContainer.innerHTML =
    '<div class="loading-cell" style="grid-column: 1 / -1; padding: 40px; text-align: center; color: var(--muted);">Đang tải thực đơn Coffee House...</div>';
  menuBody.innerHTML = `<tr><td class="loading-cell" colspan="${state.isAdmin ? 5 : 3}">Đang tải thực đơn...</td></tr>`;

  try {
    state.menuItems = await requestJson(`${API_BASE}menu`);
    renderMenu();
    renderStatistics();
    renderCategoryOptions();
  } catch (error) {
    productCardsContainer.innerHTML =
      '<div class="loading-cell" style="grid-column: 1 / -1; padding: 40px; text-align: center; color: var(--status-red);">Không thể tải dữ liệu menu. Vui lòng thử lại.</div>';
    menuBody.innerHTML = '<tr><td class="loading-cell" colspan="5">Không thể tải dữ liệu menu.</td></tr>';
    $("#menu-count").textContent = "Có lỗi";
    showToast(error.message, true);
  }
}

// Bốn ô thống kê phía trên danh sách (chỉ hiện với quản trị).
function renderStatistics() {
  const items = state.menuItems;
  const categories = new Set(items.map((item) => item.category));
  const average = items.length
    ? Math.round(items.reduce((sum, item) => sum + item.price, 0) / items.length)
    : 0;

  $("#stat-total").textContent = items.length;
  $("#stat-available").textContent = items.filter(isMenuOrderable).length;
  $("#stat-categories").textContent = categories.size;
  $("#stat-average").textContent = formatPrice(average);
}

function renderCategoryOptions() {
  const selected = categoryFilter.value;
  const visibleItems = state.isAdmin ? state.menuItems : state.menuItems.filter(isMenuVisible);
  const categories = [...new Set(visibleItems.map((item) => item.category))]
    .filter(Boolean)
    .sort((a, b) => a.localeCompare(b, "vi"));

  categoryFilter.replaceChildren(new Option("Tất cả danh mục", ""));
  for (const category of categories) {
    categoryFilter.add(new Option(category, category));
  }
  categoryFilter.value = categories.includes(selected) ? selected : "";
}

function renderMenu() {
  const query = normalizeText(searchInput.value.trim());
  const category = categoryFilter.value;
  const selectedStatus = state.isAdmin ? statusFilter.value : "";
  const visibleItems = state.isAdmin ? state.menuItems : state.menuItems.filter(isMenuVisible);

  const filteredItems = visibleItems.filter((item) => {
    const matchesQuery = !query || normalizeText(`${item.name} ${item.description} ${item.category}`).includes(query);
    const matchesCategory = !category || item.category === category;
    const matchesStatus = !selectedStatus || item.status === selectedStatus;
    return matchesQuery && matchesCategory && matchesStatus;
  });

  $("#menu-count").textContent = `${filteredItems.length} món`;
  $("#results-label").textContent = `Hiển thị ${filteredItems.length} / ${visibleItems.length} món`;

  if (filteredItems.length === 0) {
    productCardsContainer.innerHTML = `
      <div style="grid-column: 1 / -1; padding: 48px 20px; text-align: center; color: var(--muted);">
        <span style="font-size: 32px; display: block; margin-bottom: 10px;">☕</span>
        <strong style="color: var(--ink); font-size: 15px;">Không tìm thấy món phù hợp</strong>
        <p style="margin: 6px 0 0; font-size: 12px;">Thử chọn lại danh mục hoặc thay đổi từ khóa tìm kiếm.</p>
      </div>
    `;

    const row = document.createElement("tr");
    const cell = document.createElement("td");
    cell.className = "empty-cell";
    cell.colSpan = state.isAdmin ? 5 : 3;
    cell.innerHTML = "<strong>Không tìm thấy món phù hợp</strong><span>Thử đổi từ khóa hoặc bộ lọc.</span>";
    row.append(cell);
    menuBody.replaceChildren(row);
    return;
  }

  productCardsContainer.replaceChildren(...filteredItems.map(createDrinkCard));
  menuBody.replaceChildren(...filteredItems.map(createRow));
}

// Thẻ món (chế độ xem dạng lưới).
function createDrinkCard(item) {
  const card = document.createElement("article");
  card.className = "drink-card";

  const imageUrl = resolveImageUrl(item.image);
  const statusLabel = MENU_STATUS_LABELS[item.status];
  const canOrder = isMenuOrderable(item);
  const showStatusBadge = state.isAdmin || item.status !== "available";
  const placeholder =
    '<div class="image-placeholder" style="width:100%;height:100%;font-size:36px;background:var(--canvas-warm);">☕</div>';

  card.innerHTML = `
    <div class="drink-card-media">
      ${imageUrl ? `<img src="${escapeHtml(imageUrl)}" alt="${escapeHtml(item.name)}" loading="lazy">` : placeholder}
      ${showStatusBadge ? `<span class="drink-status-badge ${item.status.replace("_", "-")}">${statusLabel}</span>` : ""}
      <button class="drink-fav-btn" type="button" aria-label="Yêu thích món" title="Thêm vào yêu thích">♥</button>
    </div>
    <div class="drink-card-body">
      <span class="drink-card-cat">${escapeHtml(item.category || "Cà phê")}</span>
      <h3 class="drink-card-title" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</h3>
      <p class="drink-card-desc" title="${escapeHtml(item.description)}">${escapeHtml(item.description || "Hương vị cà phê phin đậm đà thơm ngậy.")}</p>
      <div class="drink-card-footer">
        <span class="drink-price">${formatPrice(item.price)}</span>
        ${canOrder ? `
          <div class="drink-counter">
            <button type="button" class="btn-minus" aria-label="Giảm số lượng">−</button>
            <span class="qty-display">1</span>
            <button type="button" class="btn-plus" aria-label="Tăng số lượng">+</button>
          </div>
        ` : ""}
        <button class="drink-add-btn" type="button" ${canOrder ? "" : "disabled"}>
          ${canOrder ? "+ Thêm" : statusLabel}
        </button>
      </div>
    </div>
    ${state.isAdmin ? `
      <div class="drink-admin-bar">
        <button class="row-action btn-edit" type="button" title="Chỉnh sửa">✎</button>
        <button class="row-action delete btn-delete" type="button" title="Xóa">⌫</button>
      </div>
    ` : ""}
  `;

  // Ảnh lỗi thì thay bằng biểu tượng ☕.
  const image = card.querySelector(".drink-card-media img");
  image?.addEventListener("error", () => {
    const fallback = document.createElement("div");
    fallback.className = "image-placeholder";
    fallback.style.cssText = "width:100%;height:100%;font-size:36px;background:var(--canvas-warm);";
    fallback.textContent = "☕";
    image.replaceWith(fallback);
  }, { once: true });

  const favButton = card.querySelector(".drink-fav-btn");
  favButton.addEventListener("click", () => favButton.classList.toggle("active"));

  // Bộ đếm số lượng + nút "Thêm" vào hóa đơn.
  let count = 1;
  const quantityLabel = card.querySelector(".qty-display");
  card.querySelector(".btn-minus")?.addEventListener("click", () => {
    if (count > 1) {
      count -= 1;
      quantityLabel.textContent = count;
    }
  });
  card.querySelector(".btn-plus")?.addEventListener("click", () => {
    count += 1;
    quantityLabel.textContent = count;
  });
  card.querySelector(".drink-add-btn").addEventListener("click", () => {
    addToCart(item, count);
    showToast(`Đã thêm ${count}x "${item.name}" vào hóa đơn.`);
    count = 1;
    if (quantityLabel) quantityLabel.textContent = 1;
  });

  if (state.isAdmin) {
    card.querySelector(".btn-edit").addEventListener("click", () => openItemDialog(item));
    card.querySelector(".btn-delete").addEventListener("click", () => deleteItem(item));
  }

  return card;
}

// Dòng bảng món (chế độ xem dạng bảng).
function createRow(item) {
  const row = document.createElement("tr");

  // Cột MÓN: ảnh + tên + mô tả.
  const productCell = document.createElement("td");
  const product = document.createElement("div");
  product.className = "product-cell";

  const createPlaceholder = () => {
    const placeholder = document.createElement("span");
    placeholder.className = "product-image image-placeholder";
    placeholder.textContent = "☕";
    return placeholder;
  };

  const imageUrl = resolveImageUrl(item.image);
  if (imageUrl) {
    const image = document.createElement("img");
    image.className = "product-image";
    image.src = imageUrl;
    image.alt = "";
    image.loading = "lazy";
    image.addEventListener("error", () => image.replaceWith(createPlaceholder()), { once: true });
    product.append(image);
  } else {
    product.append(createPlaceholder());
  }

  const copy = document.createElement("div");
  copy.className = "product-copy";
  const name = document.createElement("strong");
  name.textContent = item.name;
  const description = document.createElement("small");
  description.textContent = item.description || "Chưa có mô tả";
  copy.append(name, description);
  if (!state.isAdmin && item.status !== "available") {
    const publicStatus = document.createElement("span");
    publicStatus.className = `status-pill menu-row-status ${item.status.replace("_", "-")}`;
    publicStatus.textContent = MENU_STATUS_LABELS[item.status];
    copy.append(publicStatus);
  }
  product.append(copy);
  productCell.append(product);
  row.append(productCell);

  // Cột DANH MỤC.
  const categoryCell = document.createElement("td");
  const category = document.createElement("span");
  category.className = "category-pill";
  category.textContent = item.category || "Cà phê";
  categoryCell.append(category);
  row.append(categoryCell);

  // Cột GIÁ BÁN.
  const priceCell = document.createElement("td");
  priceCell.className = "price";
  priceCell.textContent = formatPrice(item.price);
  row.append(priceCell);

  // Hai cột dành cho quản trị: TRẠNG THÁI và THAO TÁC.
  if (state.isAdmin) {
    const statusCell = document.createElement("td");
    const statusSelect = document.createElement("select");
    statusSelect.className = `status-pill status-select ${item.status.replace("_", "-")}`;
    statusSelect.setAttribute("aria-label", `Trạng thái món ${item.name}`);
    for (const [value, label] of Object.entries(MENU_STATUS_LABELS)) {
      statusSelect.add(new Option(label, value));
    }
    statusSelect.value = item.status;
    statusSelect.addEventListener("change", () => updateItemStatus(item, statusSelect.value, statusSelect));
    statusCell.append(statusSelect);
    row.append(statusCell);

    const actionsCell = document.createElement("td");
    const actions = document.createElement("div");
    actions.className = "row-actions";

    const editButton = document.createElement("button");
    editButton.className = "row-action";
    editButton.type = "button";
    editButton.title = "Chỉnh sửa";
    editButton.textContent = "✎";
    editButton.addEventListener("click", () => openItemDialog(item));

    const deleteButton = document.createElement("button");
    deleteButton.className = "row-action delete";
    deleteButton.type = "button";
    deleteButton.title = "Xóa món";
    deleteButton.textContent = "⌫";
    deleteButton.addEventListener("click", () => deleteItem(item));

    actions.append(editButton, deleteButton);
    actionsCell.append(actions);
    row.append(actionsCell);
  }

  return row;
}

// Đổi trạng thái món ngay trong bảng (Đang bán / Tạm hết / Theo mùa / Tạm ẩn).
async function updateItemStatus(item, status, statusSelect) {
  const previousStatus = item.status;
  statusSelect.disabled = true;

  try {
    const updatedItem = await requestJson(`${API_BASE}menu/${item.id}`, {
      method: "PUT",
      body: JSON.stringify({ ...item, status }),
    });
    const index = state.menuItems.findIndex((menuItem) => menuItem.id === updatedItem.id);
    if (index !== -1) state.menuItems[index] = updatedItem;
    renderMenu();
    renderStatistics();
    showToast(`Đã cập nhật trạng thái món "${item.name}".`);
  } catch (error) {
    statusSelect.value = previousStatus;
    showToast(error.message, true);
  } finally {
    statusSelect.disabled = false;
  }
}

// Chuyển giữa dạng thẻ và dạng bảng.
function setMenuViewMode(mode) {
  const showCards = mode === "cards";
  $("#view-cards-btn").classList.toggle("active", showCards);
  $("#view-table-btn").classList.toggle("active", !showCards);
  productCardsContainer.hidden = !showCards;
  menuTableWrap.hidden = showCards;
}

$("#view-cards-btn").addEventListener("click", () => setMenuViewMode("cards"));
$("#view-table-btn").addEventListener("click", () => setMenuViewMode("table"));

// Các nút lọc danh mục phía trên và ô chọn danh mục luôn đồng bộ với nhau.
const categoryPills = $$(".category-pill-btn");

categoryPills.forEach((pill) => {
  pill.addEventListener("click", () => {
    categoryPills.forEach((other) => other.classList.toggle("active", other === pill));
    categoryFilter.value = pill.dataset.category || "";
    renderMenu();
  });
});

categoryFilter.addEventListener("change", () => {
  categoryPills.forEach((pill) => {
    pill.classList.toggle("active", pill.dataset.category === categoryFilter.value);
  });
  renderMenu();
});

searchInput.addEventListener("input", renderMenu);
statusFilter.addEventListener("change", renderMenu);

// Phím tắt "/" để nhảy vào ô tìm kiếm.
document.addEventListener("keydown", (event) => {
  if (event.key === "/" && !["INPUT", "TEXTAREA", "SELECT"].includes(document.activeElement.tagName)) {
    event.preventDefault();
    searchInput.focus();
  }
});

$("#refresh-button").addEventListener("click", loadMenu);

$("#export-button").addEventListener("click", async () => {
  try {
    await downloadFile("export", "thuc-don-coffee-house.xml", "Không thể xuất dữ liệu XML.");
    showToast("Đã xuất dữ liệu menu ra tệp XML.");
  } catch (error) {
    showToast(error.message, true);
  }
});

// ==========================================================================
// 6. QUẢN LÝ MÓN (THÊM / SỬA / XÓA, TẢI ẢNH)
// ==========================================================================

const itemImageFile = $("#item-image-file");
const itemImagePath = $("#item-image");
const itemImagePreview = $("#item-image-preview");
const itemImagePreviewImage = $("#item-image-preview-img");
let itemImagePreviewObjectUrl = null;

function releaseImagePreviewUrl() {
  if (itemImagePreviewObjectUrl) {
    URL.revokeObjectURL(itemImagePreviewObjectUrl);
    itemImagePreviewObjectUrl = null;
  }
}

// Xem trước ảnh: ưu tiên tệp vừa chọn, nếu không thì dùng đường dẫn đã nhập.
function renderItemImagePreview() {
  releaseImagePreviewUrl();

  const file = itemImageFile.files[0];
  let imageUrl = itemImagePath.value.trim() ? resolveImageUrl(itemImagePath.value.trim()) : "";
  if (file) {
    itemImagePreviewObjectUrl = URL.createObjectURL(file);
    imageUrl = itemImagePreviewObjectUrl;
  }

  itemImagePreview.hidden = !imageUrl;
  if (imageUrl) {
    itemImagePreviewImage.src = imageUrl;
  } else {
    itemImagePreviewImage.removeAttribute("src");
  }
}

async function uploadMenuImage(file) {
  const formData = new FormData();
  formData.append("image", file);
  const response = await fetch(`${API_BASE}menu-image`, { method: "POST", body: formData });
  const result = await response.json();
  if (!response.ok) {
    throw new Error(result.error || "Không thể tải ảnh lên.");
  }
  if (typeof result.image !== "string") {
    throw new Error("Máy chủ chưa trả về đường dẫn ảnh hợp lệ.");
  }
  return result.image;
}

// Mở hộp thoại: không truyền item = thêm món mới, có item = chỉnh sửa.
function openItemDialog(item = null) {
  itemForm.reset();
  $("#item-id").value = item ? item.id : "";
  $("#dialog-title").textContent = item ? "Chỉnh sửa món" : "Thêm món mới";
  $("#save-button").textContent = item ? "Lưu thay đổi" : "Lưu món";
  $("#item-name").value = item?.name || "";
  $("#item-price").value = item ? item.price : "";
  $("#item-description").value = item?.description || "";
  itemImagePath.value = item?.image || "";
  $("#item-status").value = item?.status || "available";
  renderItemImagePreview();

  const categorySelect = $("#item-category");
  if (item && ![...categorySelect.options].some((option) => option.value === item.category)) {
    categorySelect.add(new Option(item.category, item.category));
  }
  categorySelect.value = item?.category || "";
  itemDialog.showModal();
  $("#item-name").focus();
}

async function deleteItem(item) {
  if (!window.confirm(`Bạn có chắc muốn xóa món "${item.name}" khỏi thực đơn?`)) return;
  try {
    await requestJson(`${API_BASE}menu/${item.id}`, { method: "DELETE" });
    showToast("Đã xóa món khỏi thực đơn.");
    await loadMenu();
  } catch (error) {
    showToast(error.message, true);
  }
}

itemForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  const id = $("#item-id").value;
  const saveButton = $("#save-button");
  saveButton.disabled = true;
  saveButton.textContent = "Đang lưu...";

  try {
    const selectedFile = itemImageFile.files[0];
    if (selectedFile) {
      if (selectedFile.size > MAX_IMAGE_SIZE) {
        throw new Error("Ảnh không được vượt quá 5 MB.");
      }
      itemImagePath.value = await uploadMenuImage(selectedFile);
      itemImageFile.value = "";
      renderItemImagePreview();
    }

    const item = {
      name: $("#item-name").value,
      category: $("#item-category").value,
      price: Number($("#item-price").value),
      description: $("#item-description").value,
      image: itemImagePath.value.trim(),
      status: $("#item-status").value,
    };
    await requestJson(id ? `${API_BASE}menu/${id}` : `${API_BASE}menu`, {
      method: id ? "PUT" : "POST",
      body: JSON.stringify(item),
    });
    itemDialog.close();
    showToast(id ? "Đã cập nhật món thành công." : "Đã thêm món mới vào thực đơn.");
    await loadMenu();
  } catch (error) {
    showToast(error.message, true);
  } finally {
    saveButton.disabled = false;
    saveButton.textContent = id ? "Lưu thay đổi" : "Lưu món";
  }
});

itemImageFile.addEventListener("change", renderItemImagePreview);
itemImagePath.addEventListener("input", renderItemImagePreview);
itemImagePreviewImage.addEventListener("error", () => {
  itemImagePreview.hidden = true;
});
itemDialog.addEventListener("close", releaseImagePreviewUrl);

$("#add-button").addEventListener("click", () => openItemDialog());
$("#close-dialog").addEventListener("click", () => itemDialog.close());
$("#cancel-dialog").addEventListener("click", () => itemDialog.close());

// ==========================================================================
// 7. SƠ ĐỒ BÀN
// Vẽ bàn theo toạ độ trong ban.xml, màu theo trạng thái.
// ==========================================================================

const floorMap = $("#floor-map");

async function loadTables() {
  try {
    state.tables = await requestJson(`${API_BASE}tables`);
  } catch (error) {
    state.tables = [];
    showToast(error.message, true);
  }
  renderFloor();
}

function renderFloor() {
  const selected = $("#table-name").value;

  const zones = FLOOR_ZONES.map((zone) => {
    const element = document.createElement("div");
    element.className = "floor-zone";
    element.style.top = `${zone.top}%`;
    element.style.height = `${zone.height}%`;
    element.textContent = zone.name.toUpperCase();
    return element;
  });

  const tables = state.tables.map((table) => {
    const button = document.createElement("button");
    button.type = "button";
    button.className = `floor-table shape-${table.shape} status-${table.status}`;
    button.classList.toggle("active", table.name === selected);
    button.dataset.table = table.name;
    button.dataset.id = table.id;
    button.dataset.status = table.status;
    button.style.left = `${table.x}%`;
    button.style.top = `${table.y}%`;
    button.style.width = `${FLOOR_TABLE_WIDTH[table.seats] || 9}%`;

    const name = document.createElement("strong");
    name.textContent = table.name.replace("Bàn ", "");
    const seats = document.createElement("span");
    seats.textContent = `👤 ${table.seats}`;
    const status = document.createElement("small");
    status.textContent = TABLE_STATUS_LABELS[table.status] || table.status;
    button.append(name, seats, status);

    button.addEventListener("click", () => selectTable(table.name));
    return button;
  });

  floorMap.replaceChildren(...zones, ...tables);
  applyTableAvailability();
  updateFloorSelected();
}

function selectTable(tableName) {
  const table = state.tables.find((item) => item.name === tableName);
  if (!table) return;
  if (!state.isAdmin && table.status !== "available") {
    showToast("Bàn này đang không trống. Vui lòng chọn bàn khác.", true);
    return;
  }
  $("#table-name").value = tableName;
  floorMap.querySelectorAll(".floor-table").forEach((element) => {
    element.classList.toggle("active", element.dataset.table === tableName);
  });
  updateFloorSelected();
  showToast(`Đã chọn ${tableName}.`);
}

function updateFloorSelected() {
  $("#floor-selected").textContent = $("#table-name").value || "—";
}

// Khách chỉ chọn được bàn trống; quản trị chọn được mọi bàn.
function applyTableAvailability() {
  const buttons = [...floorMap.querySelectorAll(".floor-table")];
  buttons.forEach((button) => {
    const unavailable = !state.isAdmin && button.dataset.status !== "available";
    button.classList.toggle("is-unavailable", unavailable);
    button.disabled = unavailable;
  });

  if (state.isAdmin) return;
  const input = $("#table-name");
  const current = buttons.find((button) => button.dataset.table === input.value);
  if (!current || current.dataset.status !== "available") {
    const firstFree = buttons.find((button) => button.dataset.status === "available");
    if (firstFree) {
      input.value = firstFree.dataset.table;
      buttons.forEach((button) => button.classList.toggle("active", button === firstFree));
      updateFloorSelected();
    }
  }
}

// Quản trị đổi trạng thái bàn đang chọn: Trống / Đặt trước / Có khách.
$$("[data-set-status]").forEach((button) => {
  button.addEventListener("click", async () => {
    const table = state.tables.find((item) => item.name === $("#table-name").value);
    if (!table) return showToast("Hãy chọn một bàn trên sơ đồ trước.", true);
    try {
      await requestJson(`${API_BASE}tables/${table.id}`, {
        method: "PUT",
        body: JSON.stringify({ status: button.dataset.setStatus }),
      });
      showToast(`${table.name}: ${TABLE_STATUS_LABELS[button.dataset.setStatus]}.`);
      await loadTables();
    } catch (error) {
      showToast(error.message, true);
    }
  });
});

// ==========================================================================
// 8. BÁN HÀNG (POS) & GIỎ HÀNG
// ==========================================================================

function renderPos() {
  const query = normalizeText($("#pos-search").value.trim());
  const visible = state.menuItems.filter((item) =>
    isMenuOrderable(item) && (!query || normalizeText(`${item.name} ${item.category}`).includes(query)));

  $("#pos-products").replaceChildren(...visible.map((item) => {
    const card = document.createElement("article");
    card.className = "pos-product";
    const imageUrl = resolveImageUrl(item.image);

    card.innerHTML = `
      ${imageUrl ? `<img src="${escapeHtml(imageUrl)}" alt="${escapeHtml(item.name)}">` : ""}
      <div class="pos-product-copy">
        <strong title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</strong>
        <span>${formatPrice(item.price)}</span>
      </div>
    `;

    card.querySelector("img")?.addEventListener("error", (event) => {
      event.currentTarget.style.display = "none";
    }, { once: true });

    card.addEventListener("click", () => addToCart(item));
    return card;
  }));

  renderCart();
}

function addToCart(item, quantity = 1) {
  const existing = state.cart.find((cartItem) => cartItem.id === item.id);
  if (existing) {
    existing.quantity += quantity;
  } else {
    state.cart.push({ ...item, quantity });
  }
  renderCart();
}

// Tạm tính, giảm giá, thuế và tổng — cùng công thức với máy chủ.
function getCartTotals() {
  const subtotal = state.cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
  const discount = Math.max(0, Number($("#cart-discount").value) || 0);
  const taxRate = Number($("#tax-rate").value) || 0;
  const taxable = Math.max(0, subtotal - discount);
  const tax = Math.round(taxable * taxRate / 100);
  return { subtotal, discount, taxRate, tax, total: taxable + tax };
}

function renderCart() {
  $("#cart-items").replaceChildren(...state.cart.map((item) => {
    const row = document.createElement("div");
    row.className = "cart-item";
    row.innerHTML = `
      <div>
        <strong>${escapeHtml(item.name)}</strong>
        <small>${formatPrice(item.price * item.quantity)}</small>
      </div>
      <div class="cart-quantity">
        <button type="button" data-action="minus">−</button>
        <span>${item.quantity}</span>
        <button type="button" data-action="plus">+</button>
      </div>
    `;

    row.querySelector('[data-action="minus"]').addEventListener("click", () => {
      item.quantity -= 1;
      if (item.quantity <= 0) state.cart.splice(state.cart.indexOf(item), 1);
      renderCart();
    });
    row.querySelector('[data-action="plus"]').addEventListener("click", () => {
      item.quantity += 1;
      renderCart();
    });
    return row;
  }));

  const totalQuantity = state.cart.reduce((sum, item) => sum + item.quantity, 0);
  $("#cart-count").textContent = state.cart.length ? `${totalQuantity} món trong hóa đơn` : "Chưa có món";
  $("#cart-total").textContent = formatPrice(getCartTotals().total);
}

// Chốt đơn: gửi giỏ hàng lên máy chủ, nhận hóa đơn rồi mở hộp thoại hóa đơn.
async function checkout() {
  if (!state.cart.length) return showToast("Vui lòng chọn ít nhất một món vào hóa đơn.", true);

  try {
    const order = await requestJson(`${API_BASE}orders`, {
      method: "POST",
      body: JSON.stringify({
        table: $("#table-name").value || "Mang đi",
        mode: $("#pos-mode").value,
        customer: $("#customer-name").value.trim()
          || (state.currentUser?.role === "Khách hàng" ? state.currentUser.username : ""),
        payment: $("#payment-method").value,
        discount: Number($("#cart-discount").value) || 0,
        taxRate: Number($("#tax-rate").value) || 0,
        employee: state.currentUser ? state.currentUser.username : "Khách hàng",
        items: state.cart.map((item) => ({ id: item.id, name: item.name, price: item.price, quantity: item.quantity })),
      }),
    });

    openInvoice(order);
    state.cart.splice(0);
    $("#cart-discount").value = "0";
    renderCart();
    loadTables();
    showToast(`Đã thanh toán hóa đơn ${order.id} thành công! 🎉`);
  } catch (error) {
    showToast(error.message, true);
  }
}

$("#pos-search").addEventListener("input", renderPos);
$("#cart-discount").addEventListener("input", renderCart);
$("#tax-rate").addEventListener("change", renderCart);
$("#checkout-button").addEventListener("click", checkout);

// ==========================================================================
// 9. HÓA ĐƠN (XEM, IN, XUẤT XML)
// Hóa đơn được lưu trong data/don-hang.xml và xuất ra tệp XML.
// ==========================================================================

function openInvoice(order) {
  state.currentInvoice = order;
  $("#invoice-id").textContent = order.id;
  $("#invoice-date").textContent = order.created_at || "";
  $("#invoice-table").textContent = order.table || order.mode || "";
  $("#invoice-customer").textContent = order.customer || "Khách lẻ";
  $("#invoice-payment").textContent = order.payment || "";

  $("#invoice-items").replaceChildren(...order.items.map((item) => {
    const row = document.createElement("div");
    row.className = "invoice-item";
    const name = document.createElement("strong");
    name.textContent = item.name;
    const quantity = document.createElement("small");
    quantity.textContent = `x${item.quantity}`;
    const amount = document.createElement("strong");
    amount.textContent = formatPrice(item.price * item.quantity);
    row.append(name, quantity, amount);
    return row;
  }));

  const subtotal = order.items.reduce((sum, item) => sum + item.price * item.quantity, 0);
  $("#invoice-subtotal").textContent = formatPrice(subtotal);
  $("#invoice-discount").textContent = formatPrice(order.discount || 0);
  $("#invoice-tax").textContent = formatPrice(order.tax || 0);
  $("#invoice-total").textContent = formatPrice(order.total);
  $("#invoice-dialog").showModal();
}

// Không truyền mã = xuất tất cả hóa đơn; có mã = xuất đúng một hóa đơn.
async function exportInvoicesXml(orderId = "") {
  const route = orderId ? `orders-export&id=${encodeURIComponent(orderId)}` : "orders-export";
  const filename = orderId ? `hoa-don-${orderId}.xml` : "hoa-don-coffee-house.xml";
  await downloadFile(route, filename, "Không thể xuất hóa đơn.");
}

$("#close-invoice").addEventListener("click", () => $("#invoice-dialog").close());
$("#print-invoice-button").addEventListener("click", () => window.print());

$("#export-invoice-button").addEventListener("click", async () => {
  if (!state.currentInvoice) return;
  try {
    await exportInvoicesXml(state.currentInvoice.id);
    showToast("Đã xuất hóa đơn ra tệp XML.");
  } catch (error) {
    showToast(error.message, true);
  }
});

$("#export-orders-button").addEventListener("click", async () => {
  try {
    await exportInvoicesXml();
    showToast("Đã xuất danh sách hóa đơn ra tệp XML.");
  } catch (error) {
    showToast(error.message, true);
  }
});

// ==========================================================================
// 10. THỐNG KÊ & QUẢN TRỊ
// ==========================================================================

async function loadReports() {
  try {
    const [report, orders] = await Promise.all([
      requestJson(`${API_BASE}reports`),
      requestJson(`${API_BASE}orders`),
    ]);
    state.orders = orders;

    renderReportSummary(report);
    renderRevenueChart(report);
    renderTopProducts(report);
    renderPaymentReport(report);
    renderOrderHistory(orders);
  } catch (error) {
    showToast(error.message, true);
  }
}

// Các thẻ chỉ số: doanh thu hôm nay, giá trị trung bình, giờ cao điểm, tổng quan.
function renderReportSummary(report) {
  $("#report-revenue").textContent = formatPrice(report.revenue);
  $("#report-orders").textContent = report.orders;
  $("#biz-customers").textContent = report.today_customers;
  $("#biz-total-customers").textContent = report.customers;
  $("#report-quantity").textContent = `${report.quantity} món`;

  $("#kpi-today-revenue").textContent = formatPrice(report.today_revenue);
  $("#kpi-today-orders").textContent = `${report.today_orders} đơn hôm nay`;
  $("#kpi-average-order").textContent = formatPrice(report.average_order);
  $("#kpi-total-orders").textContent = `${report.orders} đơn`;
  $("#kpi-today-bar").style.width = `${report.today_revenue ? 100 : 0}%`;
  $("#kpi-average-bar").style.width =
    `${Math.min(100, report.average_order ? Math.max(12, report.average_order / 1000) : 0)}%`;

  if (report.peak_hour) {
    $("#kpi-peak-hour").textContent = `${String(report.peak_hour.hour).padStart(2, "0")}:00`;
    $("#kpi-peak-orders").textContent = `${report.peak_hour.orders} đơn trong khung giờ`;
    $("#kpi-peak-bar").style.width = `${Math.min(100, report.peak_hour.orders * 20)}%`;
  } else {
    $("#kpi-peak-hour").textContent = "Chưa có";
    $("#kpi-peak-orders").textContent = "Chưa có dữ liệu";
    $("#kpi-peak-bar").style.width = "0%";
  }
}

// Biểu đồ cột doanh thu 7 ngày gần nhất.
function renderRevenueChart(report) {
  const maxRevenue = Math.max(...report.daily.map((day) => day.revenue), 1);
  const weekRevenue = report.daily.reduce((sum, day) => sum + day.revenue, 0);
  $("#daily-chart-summary").textContent = `${formatPrice(weekRevenue)} · 7 ngày`;

  $("#daily-chart").innerHTML = report.daily.map((day) => {
    const height = day.revenue ? Math.max(8, Math.round(day.revenue / maxRevenue * 100)) : 3;
    return `
      <div class="chart-col ${day.revenue === maxRevenue ? "active" : ""}">
        <div class="chart-col-bar" style="height: ${height}%;">
          ${day.revenue ? `<div class="chart-tooltip">${formatPrice(day.revenue)}</div>` : ""}
        </div>
        <span class="chart-label">${escapeHtml(day.label)}</span>
      </div>
    `;
  }).join("");
}

// Top món bán chạy, vẽ bằng thanh tiến độ.
function renderTopProducts(report) {
  const container = $("#top-products");
  if (!report.top_products.length) {
    container.innerHTML = '<div class="report-row"><span>Chưa có dữ liệu bán hàng</span></div>';
    return;
  }

  const maxQuantity = Math.max(...report.top_products.map((product) => product.quantity), 1);
  container.innerHTML = report.top_products.map((product) => `
    <div class="dish-progress-item">
      <span class="dish-progress-name" title="${escapeHtml(product.name)}">${escapeHtml(product.name)}</span>
      <div class="dish-progress-track">
        <div class="dish-progress-fill" style="width: ${Math.round((product.quantity / maxQuantity) * 100)}%;"></div>
      </div>
      <span class="dish-progress-count">${product.quantity} ly</span>
    </div>
  `).join("");
}

// Doanh số theo phương thức thanh toán.
function renderPaymentReport(report) {
  const payments = Object.entries(report.payments);
  $("#payment-report").innerHTML = payments.length
    ? payments.map(([name, amount]) => `
      <div class="report-row">
        <strong>${escapeHtml(name)}</strong>
        <span style="color: var(--coffee-primary); font-weight: 700;">${formatPrice(amount)}</span>
      </div>
    `).join("")
    : '<div class="report-row"><span>Chưa có giao dịch</span></div>';
}

// Lịch sử giao dịch (mới nhất trước) với nút "Xem bill" mở hóa đơn.
function renderOrderHistory(orders) {
  $("#order-history").innerHTML = orders.length
    ? orders.slice().reverse().map((order) => `
      <tr>
        <td><strong style="color: var(--coffee-primary);">${escapeHtml(order.id)}</strong></td>
        <td>${escapeHtml(order.created_at)}</td>
        <td><span class="category-pill">${escapeHtml(order.table || order.mode)}</span></td>
        <td>${escapeHtml(order.payment)}</td>
        <td><span class="status-pill available">Hoàn thành</span></td>
        <td><strong class="price">${formatPrice(order.total)}</strong></td>
        <td><button class="button button-outline" type="button" data-view-invoice="${escapeHtml(order.id)}">Xem bill</button></td>
      </tr>
    `).join("")
    : '<tr><td class="loading-cell" colspan="7">Chưa có giao dịch</td></tr>';
}

$("#order-history").addEventListener("click", (event) => {
  const button = event.target.closest("[data-view-invoice]");
  if (!button) return;
  const order = state.orders.find((item) => item.id === button.dataset.viewInvoice);
  if (order) openInvoice(order);
});

async function loadUsers() {
  try {
    const users = await requestJson(`${API_BASE}users`);
    $("#user-list").innerHTML = users.map((user) => `
      <div class="report-row">
        <strong>${escapeHtml(user.username)}</strong>
        <span class="status-pill available">${escapeHtml(user.role)}</span>
      </div>
    `).join("");
  } catch (error) {
    showToast(error.message, true);
  }
}

// ==========================================================================
// 11. ĐĂNG NHẬP, ĐĂNG KÝ & PHÂN QUYỀN
// ==========================================================================

const loginDialog = $("#login-dialog");
const loginForm = $("#login-form");
const registerDialog = $("#register-dialog");
const registerForm = $("#register-form");

// Áp dụng quyền theo người dùng hiện tại (null = khách chưa đăng nhập).
function setAdminMode(user) {
  state.currentUser = user;
  const isLoggedIn = Boolean(user);
  state.isAdmin = ["Quản lý", "Nhân viên"].includes(user?.role);
  applyTableAvailability();

  $$("[data-admin-only]").forEach((element) => {
    element.hidden = !state.isAdmin;
  });

  $("#login-button").hidden = isLoggedIn;
  $("#logout-button").hidden = !isLoggedIn;

  const identity = $("#admin-identity");
  identity.hidden = !isLoggedIn;
  identity.textContent = isLoggedIn ? `${user.username} · ${user.role}` : "";

  $("#sidebar-user").textContent = isLoggedIn ? user.username : "Khách hàng";
  $("#sidebar-role").textContent = isLoggedIn ? user.role : "Đặt món";

  $("#page-title").textContent = state.isAdmin
    ? "Quản lý thực đơn Coffee House"
    : "Thực đơn Coffee House";
  $("#page-eyebrow").textContent = state.isAdmin
    ? "KHÔNG GIAN QUẢN TRỊ"
    : "THỰC ĐƠN COFFEE HOUSE";
  $("#page-subtitle").textContent = state.isAdmin
    ? "Quản trị danh mục món, bán hàng tại quầy và theo dõi thống kê."
    : "Khám phá các món cà phê rang xay, trà hoa quả và bánh ngọt tươi mới.";

  $("#statistics").hidden = !state.isAdmin;
  $("#status-heading").hidden = !state.isAdmin;
  $("#actions-heading").hidden = !state.isAdmin;

  if (!state.isAdmin) switchView("menu");

  renderMenu();
  renderCategoryOptions();
}

$("#login-button").addEventListener("click", () => {
  $("#login-result").textContent = "";
  loginDialog.showModal();
  loginForm.elements.username.focus();
});

$("#open-register").addEventListener("click", () => {
  loginDialog.close();
  $("#register-result").textContent = "";
  registerDialog.showModal();
  registerForm.elements.username.focus();
});

$("#close-login").addEventListener("click", () => loginDialog.close());
$("#cancel-login").addEventListener("click", () => loginDialog.close());
$("#close-register").addEventListener("click", () => registerDialog.close());
$("#cancel-register").addEventListener("click", () => registerDialog.close());

$("#logout-button").addEventListener("click", async () => {
  try {
    await requestJson(`${API_BASE}logout`, { method: "POST", body: "{}" });
    setAdminMode(null);
    showToast("Đã đăng xuất tài khoản.");
    await loadMenu();
  } catch (error) {
    showToast(error.message, true);
  }
});

loginForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  const form = new FormData(loginForm);
  const submitButton = $("#submit-login");
  submitButton.disabled = true;

  try {
    const user = await requestJson(`${API_BASE}login`, {
      method: "POST",
      body: JSON.stringify({ username: form.get("username"), password: form.get("password") }),
    });
    setAdminMode(user);
    loginDialog.close();
    loginForm.reset();
    showToast(`Xin chào ${user.username}! Đăng nhập thành công.`);
    await loadMenu();
  } catch (error) {
    $("#login-result").textContent = error.message;
  } finally {
    submitButton.disabled = false;
  }
});

registerForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  const form = new FormData(registerForm);
  const password = form.get("password");
  if (password !== form.get("password_confirmation")) {
    $("#register-result").textContent = "Mật khẩu nhập lại chưa khớp.";
    return;
  }

  const submitButton = $("#submit-register");
  submitButton.disabled = true;
  try {
    const user = await requestJson(`${API_BASE}register`, {
      method: "POST",
      body: JSON.stringify({ username: form.get("username"), password }),
    });
    setAdminMode(user);
    registerDialog.close();
    registerForm.reset();
    showToast(`Đăng ký thành công. Xin chào ${user.username}!`);
    await loadMenu();
  } catch (error) {
    $("#register-result").textContent = error.message;
  } finally {
    submitButton.disabled = false;
  }
});

// ==========================================================================
// 12. KHỞI ĐỘNG
// ==========================================================================

function renderToday() {
  $("#today-date").textContent = new Intl.DateTimeFormat("vi-VN", {
    weekday: "long",
    day: "numeric",
    month: "long",
  }).format(new Date());
}

async function initialize() {
  renderToday();
  loadTables();

  try {
    const session = await requestJson(`${API_BASE}session`);
    setAdminMode(session.authenticated ? session.user : null);
  } catch (error) {
    setAdminMode(null);
  } finally {
    await loadMenu();
  }
}

initialize();
