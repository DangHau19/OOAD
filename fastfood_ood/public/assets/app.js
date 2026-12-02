function openModal(id) {
  document.getElementById(id)?.classList.add("open");
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove("open");
}
document.addEventListener("click", (e) => {
  if (e.target.classList.contains("modal")) e.target.classList.remove("open");
});
// Gõ lại vào ô đang báo lỗi thì bỏ đánh dấu lỗi.
document.addEventListener("input", (e) => e.target.classList?.remove("invalid"));
// Mở form bị lỗi từ server, đánh dấu ô nhập sai và đưa con trỏ vào đó.
function showFormError(containerId, field) {
  const box = document.getElementById(containerId);
  if (!box) return;
  if (box.classList.contains("modal")) openModal(containerId);
  const el = field ? box.querySelector(`[name="${field}"]`) : null;
  if (el) {
    el.classList.add("invalid");
    el.focus();
  }
  box.scrollIntoView({ block: "nearest" });
}
// Hiển thị lỗi kiểm tra phía trình duyệt ngay trên form (thay cho alert()).
function showClientError(msg, el) {
  const box = document.getElementById("clientError");
  if (box) {
    box.textContent = "⚠ " + msg;
    box.style.display = "block";
    box.scrollIntoView({ behavior: "smooth", block: "center" });
  }
  if (el) el.classList.add("invalid");
}
function clearClientError() {
  const box = document.getElementById("clientError");
  if (box) box.style.display = "none";
}
function toggleTables() {
  const r = document.querySelector("input[name=hinhThuc]:checked");
  const b = document.getElementById("tableBox");
  if (!r || !b) return;
  b.style.display = r.value === "Tại bàn" ? "block" : "none";
  if (r.value === "Mang đi")
    document.querySelector("select[name=maBan]").value = "";
}
const cart = [];
function addItem(btn) {
  if (btn.disabled) return;
  const id = btn.dataset.id;
  let x = cart.find((i) => i.id === id);
  if (x) x.qty++;
  else
    cart.push({
      id,
      name: btn.dataset.name,
      price: +btn.dataset.price,
      qty: 1,
      note: "",
    });
  renderCart();
}
function renderCart() {
  const box = document.getElementById("items"),
    empty = document.getElementById("emptyOrder"),
    total = document.getElementById("total");
  if (!box) return;
  box.innerHTML = "";
  let sum = 0;
  cart.forEach((x, i) => {
    sum += x.qty * x.price;
    const row = document.createElement("div");
    row.className = "cart-row";
    row.innerHTML = `<div><b>${esc(x.name)}</b><small>${money(x.price)} đ</small></div><div class="qty"><button type="button" onclick="changeQty(${i},-1)">−</button><span>${x.qty}</span><button type="button" onclick="changeQty(${i},1)">+</button></div><input type="hidden" name="ma[]" value="${esc(x.id)}"><input type="hidden" name="qty[]" value="${x.qty}"><input name="note[]" value="${esc(x.note)}" placeholder="Ghi chú món"><button type="button" class="link danger" onclick="removeItem(${i})">Xóa</button>`;
    box.appendChild(row);
  });
  empty.style.display = cart.length ? "none" : "block";
  total.textContent = money(sum) + " đ";
}
function changeQty(i, d) {
  cart[i].qty = Math.max(1, cart[i].qty + d);
  renderCart();
}
function removeItem(i) {
  cart.splice(i, 1);
  renderCart();
}
function money(n) {
  return new Intl.NumberFormat("vi-VN").format(n);
}
function esc(s) {
  return String(s).replace(
    /[&<>"']/g,
    (m) =>
      ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;",
      })[m],
  );
}
document.addEventListener("DOMContentLoaded", () => {
  toggleTables();
  const f = document.getElementById("orderForm");
  // Khôi phục giỏ hàng khi server báo lỗi (tránh mất các món đã chọn).
  if (window.__restoreCart && Array.isArray(window.__restoreCart)) {
    window.__restoreCart.forEach((x) =>
      cart.push({
        id: String(x.id),
        name: x.name,
        price: +x.price,
        qty: Math.max(1, +x.qty || 1),
        note: x.note || "",
      }),
    );
    renderCart();
  }
  if (f)
    f.addEventListener("submit", (e) => {
      clearClientError();
      const hinhThuc = document.querySelector("input[name=hinhThuc]:checked");
      const ban = document.querySelector("select[name=maBan]");
      if (!cart.length) {
        e.preventDefault();
        showClientError("Đơn hàng trống. Vui lòng chọn ít nhất một món.");
      } else if (hinhThuc && hinhThuc.value === "Tại bàn" && ban && !ban.value) {
        e.preventDefault();
        showClientError("Vui lòng chọn bàn phục vụ.", ban);
        ban.focus();
      } else {
        document
          .querySelectorAll('#items input[name="note[]"]')
          .forEach((el, i) => {
            if (cart[i]) cart[i].note = el.value;
          });
      }
    });
});
