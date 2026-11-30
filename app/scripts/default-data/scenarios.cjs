// Dữ liệu cho từng test case: mỗi TC cần thao tác trên bản ghi có sẵn đều có bản ghi riêng, ghi chú/tên mang nhãn [UC-xx-TCyyy].
// TC chỉ xem, nhập sai, bấm Hủy, chưa đăng nhập hoặc sai vai trò thì dùng chung dữ liệu của UC (không làm đổi dữ liệu).
// add() ghi lại mã các bản ghi để sinh bảng hướng dẫn docs/DU_LIEU_TEST_MAC_DINH.md.
const F = require("./flows.cjs");
const { api, item, user, warehouse } = F;

const guide = [];
let db = null;
// Công việc / đợt kiểm kê: ghi cả tiêu đề lẫn mã đợt vì mỗi màn hình hiện một kiểu.
function code(record) {
  if (typeof record === "string") return record;
  if (record.title) return record.inspection ? `${record.title} (${record.inspection.code})` : record.title;
  if (record.username) return record.username;
  return record.display_code || record.code || record.name;
}
function add(uc, name, account, screen, how, records) {
  guide.push({ uc, name, account, screen, how, records: records.map(code) });
}
async function times(count, build) {
  const rows = [];
  for (let n = 1; n <= count; n++) rows.push(await build(n));
  return rows;
}
/** Mỗi TC một bản ghi riêng; trả về các dòng "TCxxx: mã" cho bảng hướng dẫn. */
async function each(uc, ids, build) {
  const rows = [];
  for (const id of ids) rows.push(`TC${id}: ${code(await build(`[${uc}-TC${id}]`, id))}`);
  return rows;
}
const step = (text) => console.log(new Date().toISOString().slice(11, 19), text);
const PRODUCTS = ["TP-001", "TP-003", "TP-004"];
const pick = (n) => PRODUCTS[(Number(n) || 0) % PRODUCTS.length];

// ------------------------------------------------------------- tồn kho và lịch sử
/** Tồn nguyên vật liệu lớn, hạn dùng dài: mọi UC xuất kho đều đủ hàng, không tranh nhau. */
async function openingStock() {
  step("Tồn kho nguyên vật liệu");
  const MATERIALS = ["NVL-001", "NVL-002", "NVL-003", "PK-001", "BB-002", "BB-TUI", "BB-DE", "NL-MEN", "NL-SUA-01", "NL-KEM", "NL-NHAN-02", "NL-NHAN-03"];
  for (const round of [1, 2]) {
    const stock = await F.checkedMaterial("Tồn kho đầu kỳ đợt " + round, MATERIALS.map((product) => ({ product, quantity: "500" })));
    const request = await F.stockRequest("Nhập tồn kho đầu kỳ đợt " + round, "PURCHASE_RECEIPT", "ORDER:" + stock.purchase.id);
    await F.fullyPosted(request);
  }
}
/** Các đơn đã giao xong, rải trong một tháng trước: có số liệu cho báo cáo, hồ sơ nhập/xuất, tra cứu. */
async function history(backdate) {
  const LIST = ["TP-001", "TP-003", "TP-004", "TP-CUPCAKE", "TP-MI-02", "TP-001"];
  const orders = [];
  for (const [index, days] of [28, 21, 14, 10, 6, 3].entries()) {
    step("Lịch sử giao hàng " + days + " ngày trước");
    await backdate(days, async () => {
      const sold = await F.delivered("Đơn đã giao (lịch sử)", { product: LIST[index], quantity: String(10 + index * 5) });
      orders.push(sold.order);
    });
  }
  // Kho riêng có cả phiếu nhập và phiếu xuất, để lọc hồ sơ theo kho (UC-19, UC-20).
  await backdate(5, async () => {
   try {
    const place = await api.post("manager", "warehouses", { code: "KHO-THU-NX", name: "Kho thử UC nhập xuất", address: "Kho để thử hồ sơ nhập/xuất", is_active: true });
    const spot = await api.post("manager", "warehouse-locations", { warehouse_id: String(place.id), code: "VT-01", name: "Vị trí 1", is_active: true });
    const stock = await F.checkedMaterial("[UC-19/20] Hàng nhập kho thử", [{ product: "NVL-001", quantity: "30" }]);
    await F.fullyPosted(await F.stockRequest("[UC-19/20] Nhập kho thử", "PURCHASE_RECEIPT", "ORDER:" + stock.purchase.id, { warehouseId: String(place.id) }), { location: String(spot.id) });
    const plan = await F.approvedPlan("[UC-19/20] KHSX lấy hàng từ kho thử");
    await F.fullyPosted(await F.stockRequest("[UC-19/20] Xuất kho thử", "PRODUCTION_ISSUE", plan.plan.id, { warehouseId: String(place.id), lines: [{ item_id: item("NVL-001"), quantity: "1" }] }));
   } catch (error) { console.log("BỎ QUA kho thử nhập xuất:", error.message.split("\n")[0]); }
  });
  return orders;
}

// ----------------------------------------------------------------------- danh mục
async function catalog() {
  step("UC-06, UC-07");
  const category = (name, kind = "MATERIAL", active = true) => api.post("manager", "categories", { name, catalog_kind: kind, description: "Danh mục để thử", is_active: active });
  add("UC-06 / 06.1", "Quản lý, thêm danh mục kho", "manager", "Danh mục", "Thêm mới; thử trùng tên với danh mục có sẵn. Danh mục ngừng hoạt động dùng cho UC-07.1-TC007.", [
    (await category("[UC-06.1] Danh mục có sẵn 1")).name,
    (await category("[UC-07.1-TC007] Danh mục đã ngừng hoạt động", "MATERIAL", false)).name,
    (await category("[UC-07.1-TC009] Danh mục sẽ bị ngừng khi đang thêm mặt hàng")).name,
  ]);
  // Không tự tạo mặt hàng: danh mục đang có mặt hàng thì dùng danh mục có sẵn (ví dụ Bột).
  add("UC-06.2", "Xóa danh mục kho", "manager", "Danh mục", "Mỗi TC xóa danh mục trống của mình; thử xóa danh mục Bột (đang có mặt hàng) để thấy bị chặn.", await each("UC-06.2", ["001", "005", "006", "007", "009", "013"], (label, n) => category(label + " Danh mục để xóa", Number(n) % 2 ? "FINISHED_PRODUCT" : "MATERIAL").then((r) => r.name)));
  add("UC-06.3", "Sửa danh mục kho", "manager", "Danh mục", "Mỗi TC sửa danh mục của mình (TC004, TC010 dùng danh mục Bột).", await each("UC-06.3", ["001", "003", "005", "006", "008", "009", "011", "012", "017"], (label, n) => category(label + " Danh mục thử UC", Number(n) % 2 ? "MATERIAL" : "FINISHED_PRODUCT").then((r) => r.name)));
  const places = (label, prefix) => times(2, (n) => api.post("manager", "warehouses", { code: `${prefix}-${n}`, name: `${label} ${n}`, address: "Kho để thử", is_active: true }));
  const suppliers = (label, prefix) => times(2, (n) => api.post("manager", "suppliers", { code: `${prefix}-${n}`, name: `${label} ${n}`, phone: "0901234567", email: "ncc@example.com", address: "TP Hồ Chí Minh", is_active: true }));
  const [home] = await places("Kho để thử vị trí", "KHO-THU-VT");
  const spots = (label, prefix) => times(2, (n) => api.post("manager", "warehouse-locations", { warehouse_id: String(home.id), code: `${prefix}-${n}`, name: `${label} ${n}`, is_active: true }));
  const names = (rows) => rows.map((r) => r.name);
  add("UC-07 / 07.1", "Quản lý, thêm dữ liệu danh mục", "manager", "Mặt hàng, Kho hàng, Vị trí lưu kho, Nhà cung cấp", "Thêm mới; thử trùng mã KHO-THU-VT-1. Mặt hàng dùng các mặt hàng có sẵn.", [home.name]);
  add("UC-07.2", "Xóa dữ liệu danh mục", "manager", "Mặt hàng, Kho hàng, Vị trí lưu kho, Nhà cung cấp", "Mặt hàng: dùng mặt hàng có sẵn chưa phát sinh chứng từ (hoặc tự thêm một mặt hàng rồi xóa); thử xóa Bột mì, KHO-01 để thấy bị chặn. Kho, vị trí, nhà cung cấp để xóa dùng chung.", [
    ...names([...(await places("[UC-07.2] Kho để xóa", "KHO-XOA")), ...(await spots("[UC-07.2] Vị trí để xóa", "VT-XOA")), ...(await suppliers("[UC-07.2] Nhà cung cấp để xóa", "NCC-XOA"))]),
  ]);
  add("UC-07.3", "Sửa dữ liệu danh mục", "manager", "Mặt hàng, Kho hàng, Vị trí lưu kho, Nhà cung cấp", "Mặt hàng: dùng mặt hàng có sẵn (TC006, TC010 dùng Bột mì). Kho, vị trí, nhà cung cấp để sửa dùng chung.", [
    ...names([...(await places("[UC-07.3] Kho để sửa", "KHO-SUA")), ...(await spots("[UC-07.3] Vị trí để sửa", "VT-SUA")), ...(await suppliers("[UC-07.3] Nhà cung cấp để sửa", "NCC-SUA"))]),
  ]);
}
async function accounts() {
  step("Tài khoản");
  const account = (username, full_name, status = "ACTIVE", role = "WAREHOUSE_STAFF") => api.post("admin", "accounts", { username, full_name, email: username + "@example.com", password: "123456", roles: [role], workshop_ids: [], status });
  add("UC-01", "Đăng nhập", "mọi tài khoản", "Đăng nhập", "Mật khẩu chung 123456. khoa01 đang bị khóa; TC004 (quản trị khóa), TC005, TC007 (đổi mật khẩu) dùng tài khoản thử riêng. Sai mật khẩu 5 lần thì tạm khóa 15 phút (bấm Xóa dữ liệu test để mở lại ngay).", [
    (await account("khoa01", "Tài khoản đang bị khóa", "LOCKED")).username,
    ...(await each("UC-01", ["004", "005", "007"], (label, n) => account("uc01tc" + n, "Tài khoản thử " + label))),
  ]);
  add("Tài khoản", "Quản lý tài khoản", "admin", "Quản lý tài khoản", "Sửa, khóa, xóa các tài khoản thử.", (await times(3, (n) => account("thu0" + n, "Tài khoản thử " + n))).map((a) => a.username));
}

// ------------------------------------------------------------------ hàng khách trả
async function customerReturns() {
  step("Hàng khách trả");
  const sold = await times(10, (n) => F.delivered(`[Hàng trả] Đơn đã giao ${n}`));
  const create = async (source, text) => {
    const line = (await api.get("manager", "customer-return-deliveries?q=" + encodeURIComponent(source.deliveryDocument.code)))[0];
    return api.post("manager", "customer-returns", { warehouse_id: warehouse("KHO-03"), receiver_id: user("staff"), reason: text, lines: [{ original_stock_document_line_id: String(line.id), quantity: "2", location_id: F.ref.locations.get("KHO-03/A01") }] });
  };
  add("Hàng khách trả", "Lập phiếu hàng trả", "manager", "Hàng khách trả", "Tạo mới, chọn phiếu đã giao.", sold.slice(0, 3).map((s) => s.deliveryDocument));
  const waiting = [];
  for (const source of sold.slice(3, 6)) waiting.push(await create(source, "Khách báo bao bì hở"));
  add("Hàng khách trả", "Nhận hàng trả / hủy phiếu", "staff (nhận), manager (hủy)", "Hàng khách trả", "Phiếu trả chờ nhân viên kho nhận.", waiting);
  const received = async (source) => {
    const row = await create(source, "Khách báo bánh vỡ");
    const done = await api.post("staff", `customer-returns/${row.id}/receive`, { version: row.version });
    const campaign = await F.returnInspection("[Hàng trả] " + done.code, done.lines.map((l) => l.returned_lot_detail_id));
    return { done, campaign };
  };
  const toCheck = [await received(sold[6]), await received(sold[7])];
  add("Hàng khách trả", "QC hàng trả", "qc", "Kiểm tra QA / QC", "Hàng trả đã nhận vào khu cách ly, đợt kiểm tra đang mở.", toCheck.map((x) => `${x.done.code} (${x.campaign.code})`));
  for (const source of sold.slice(8)) {
    const { done, campaign } = await received(source);
    await api.post("qc", "qc-inspections", {
      campaign_id: String(campaign.id), inspected_at: new Date().toISOString(), note: "[Hàng trả] Kết quả kiểm tra",
      lines: done.lines.map((l) => ({ lot_id: String(l.returned_lot_detail_id), inspected_quantity: "2", passed_quantity: "1", failed_quantity: "1", issue: "Một hộp vỡ" })),
    });
  }
  add("Hàng khách trả", "Xử lý hàng cách ly", "manager lập, workshop duyệt", "Xử lý ngoại lệ", "Tạo mới → Xử lý hàng cách ly: phần đạt giải phóng, phần lỗi tiêu hủy.", (await api.get("manager", "lookup/quarantine-lines")).map((l) => l.name.split(" · ").slice(0, 2).join(" · ")));
  add("Hàng đã nhập", "Điều chỉnh QC hàng đã nhập", "manager lập, workshop duyệt, qc tái kiểm", "Xử lý ngoại lệ", "Tạo mới → Điều chỉnh QC hàng đã nhập, chọn lô đang tồn.", ["Mọi lô còn tồn khả dụng"]);
}

// ------------------------------------------------- kiểm đếm tồn cả kho (kho riêng)
/** Kho đang kiểm kê bị khóa nhập/xuất nên mỗi trạng thái một kho riêng KHO-KD-n. */
async function warehouseCounts() {
  step("Kiểm đếm tồn kho (kho riêng)");
  const stages = [
    ["PLANNED"], ["COUNTING"], ["COMPLETED"], ["DIFFERENCE"], ["PROPOSAL"], ["APPROVED"], ["CLOSED"],
    ["DIFFERENCE", "UC-16-TC004"], ["APPROVED", "UC-16-TC004"], ["PROPOSAL", "UC-16-TC007"], ["LOCKED", "UC-10-TC005"],
  ];
  const shared = [], own = new Map();
  for (const [index, [stage, tc]] of stages.entries()) {
    const label = tc ? `[${tc}] Kho ${index + 1}` : `[Kiểm đếm] Kho ${index + 1}`;
    const place = await api.post("manager", "warehouses", { code: "KHO-KD-" + (index + 1), name: label, address: "Kho riêng để thử kiểm đếm", is_active: true });
    const spot = await api.post("manager", "warehouse-locations", { warehouse_id: String(place.id), code: "VT-01", name: "Vị trí 1", is_active: true });
    const stock = await F.checkedMaterial(label + " hàng tồn", [{ product: "NVL-001", quantity: "20" }]);
    const request = await F.stockRequest(label + " nhập tồn", "PURCHASE_RECEIPT", "ORDER:" + stock.purchase.id, { warehouseId: String(place.id) });
    await F.fullyPosted(request, { location: String(spot.id) });
    let pending = null;
    if (stage === "LOCKED") {
      // Phiếu nhập đã giao nhân viên kho, sau đó kho bắt đầu kiểm đếm nên bị khóa.
      const more = await F.checkedMaterial(label + " hàng chờ nhập", [{ product: "NVL-001", quantity: "5" }]);
      pending = await F.stockRequest(label + " nhập khi kho đang kiểm kê", "PURCHASE_RECEIPT", "ORDER:" + more.purchase.id, { warehouseId: String(place.id) });
      await F.dispatch(pending, { location: String(spot.id) });
    }
    const campaign = await api.post("director", "stocktakes", {
      campaign_type: "COUNT",
      planned_date: F.day(100),
      ...F.slot(),
      note: label,
      warehouses: [{ warehouse_id: String(place.id), assignee_ids: [user("stocktaker")], conclusion_assignee_ids: [user("qc")] }],
    });
    (tc ? own.set(tc, [...(own.get(tc) || []), pending ? `${code(pending)} (kho ${place.code} đang kiểm đếm)` : campaign]) : shared.push(campaign));
    if (stage === "PLANNED") continue;
    try {
      await api.post("director", `stocktakes/${campaign.id}/start`, { version: campaign.version });
    } catch (error) {
      if (stage !== "LOCKED") throw error;
      console.log("BỎ QUA kho đang kiểm đếm có phiếu chờ:", error.message.split("\n")[0]);
      own.set(tc, ["Không dựng được: " + error.message.split("\n")[0]]);
    }
    if (["COUNTING", "LOCKED"].includes(stage)) continue;
    const path = `stocktakes/${campaign.id}/warehouses/${place.id}`;
    const sheet = await api.get("stocktaker", path + "/lines");
    const saved = await api.patch("stocktaker", path + "/counts", { lines: sheet.lines.map((l) => ({ id: l.id, version: l.version, actual_quantity: stage === "CLOSED" ? l.system_quantity : "19" })) });
    await api.post("stocktaker", path + "/complete", { version: saved.version });
    if (stage === "COMPLETED") continue;
    const minute = await api.post("qc", "stocktake-minutes", { stocktake_id: String(campaign.id), warehouse_id: String(place.id), remarks: label + ": biên bản kiểm đếm" });
    await api.post("qc", `stocktake-minutes/${minute.id}/submit`, { version: minute.version });
    if (stage === "CLOSED") {
      const current = await api.get("director", "stocktakes/" + campaign.id);
      await api.post("director", `stocktakes/${campaign.id}/close`, { version: current.version });
      continue;
    }
    if (stage === "DIFFERENCE") continue;
    const [difference] = await api.get("manager", "stocktake-differences?stocktake_id=" + campaign.id);
    const proposal = await api.post("manager", "exception-proposals", { stocktake_id: String(campaign.id), warehouse_id: String(place.id), stocktake_line_id: String(difference.id), reason: "Thiếu 1 kg khi kiểm đếm", resolution_note: "Điều chỉnh tồn theo số thực đếm" });
    if (stage === "APPROVED") await api.post("workshop", `exception-proposals/${proposal.id}/review`, { version: proposal.version, decision: "APPROVE" });
  }
  add("UC-15 / 16 / 17 / 28", "Kiểm đếm tồn cả kho (kho riêng KHO-KD-1 … KHO-KD-7)", "director, stocktaker, qc, manager, workshop", "Lập đợt kiểm kê, Quản lý kiểm kê, Biên bản kiểm kê, Xử lý ngoại lệ", "Lần lượt: chưa bắt đầu, đang đếm, đếm xong chờ biên bản, có chênh lệch chưa xử lý, đề xuất chờ duyệt, đề xuất đã duyệt chờ thực hiện, đã đóng.", shared);
  return own;
}

// ------------------------------------------------------------- QC, kiểm kê, ngoại lệ
const product = async (title, { assignees = ["qc"], author, start = true, quantity = "10", ...options } = {}) => {
  const source = await F.approvedPlan(title, { quantity, ...options });
  return F.inspection(title, { reports: [await F.finishedReport(title, source.plan, { completed: false, quantity })], assignees, author, start });
};
const material = async (title, { quantity = "20", assignees = ["qc"], author, lines } = {}) => {
  const purchase = await F.purchaseOrder(title, lines || [{ product: "NVL-001", quantity }]);
  const lots = await F.receiveLots(purchase);
  return F.inspection(title, { purchase, lotIds: lots.map((l) => l.id), assignees, author });
};
/** Đợt có 2 phần lô thành phẩm × 2 cái để đếm. */
const twoParts = async (title, assignees = ["stocktaker"], { start = true } = {}) => {
  const source = await F.approvedPlan(title, { quantity: "4" });
  const reports = [await F.finishedReport(title + " phần 1", source.plan, { completed: false, quantity: "2" }), await F.finishedReport(title + " phần 2", source.plan, { completed: false, quantity: "2" })];
  return F.inspection(title, { reports, assignees, author: assignees[0], start });
};
/** Đợt đã đếm và đã QC xong (shortage: thiếu khi đếm, failed: hàng lỗi). */
const finished = async (title, { shortage = 0, failed = 0, assignees = ["stocktaker", "qc"], author } = {}) => {
  const task = await product(title, { assignees, author: author || assignees[0] });
  if (assignees.includes("stocktaker")) await F.recordCount(task, { shortage });
  await F.recordQuality(title, task, { failed });
  return api.get("director", "tasks/" + task.id);
};
const exception = async (title, options) => {
  const task = await finished(title, options);
  return F.minutes(task, "Biên bản " + title, { author: "stocktaker", exception: title.replace(/^\[.*?\] /, "") });
};
const propose = async (title, options) => {
  const minute = await exception(title, options);
  const row = await api.get("manager", "exception-proposals/" + minute.id);
  return api.post("manager", `exception-proposals/${minute.id}/apply`, { version: row.version, resolution_note: "Đề nghị sản xuất bù và kiểm tra lại quy trình đóng gói", request_approval: true, workshop_id: row.source_workshop.id });
};
const exceptionCode = (minute) => "NL-" + minute.source_code;

async function quality() {
  step("UC-12");
  const result = async (title, { failed = 0, kind = "product" } = {}) => F.recordQuality(title, kind === "product" ? await product(title) : await material(title), { failed });
  add("UC-12", "Xem / quản lý kết quả QC", "qc", "Kiểm tra QA / QC", "Kết quả chưa lập biên bản; TC003, TC006 dùng đợt đang mở chưa có kết quả; TC005 có biên bản đã gửi.", [
    ...(await each("UC-12", ["001", "004", "009", "010", "012", "017"], (label, n) => result(label + " Kết quả QC", { kind: Number(n) % 2 ? "product" : "material" }))),
    ...(await each("UC-12", ["003", "006"], (label) => product(label + " Đợt kiểm đang mở"))),
    ...(await each("UC-12", ["005"], async (label) => {
      const task = await product(label + " Đợt đã có biên bản");
      const row = await F.recordQuality(label, task);
      await F.minutes(task, "Biên bản " + label, { author: "qc" });
      return row;
    })),
  ]);

  step("UC-12.1");
  add("UC-12 / 12.1", "Thêm kết quả QC/AC", "qc", "Kiểm tra QA / QC", "Đợt đang mở, lô chưa có kết quả. TC007 đợt chưa bắt đầu; TC008 đợt 2 lô, một lô đã có kết quả; TC013 vừa ghi kết quả có lỗi.", [
    ...(await each("UC-12.1", ["001", "003"], (label) => material(label + " Nguyên vật liệu 2 kg chờ QC", { quantity: "2" }))),
    ...(await each("UC-12.1", ["003"], (label) => material(label + " Nguyên vật liệu 2 kg chờ QC (đợt 2)", { quantity: "2" }))),
    ...(await each("UC-12.1", ["004"], (label) => product(label + " Đợt QC và Ban kiểm kê", { assignees: ["qc", "stocktaker"], author: "qc" }))),
    ...(await each("UC-12.1", ["005", "006", "010", "011", "012", "018"], (label, n) => product(label + " Thành phẩm chờ QC", { product: pick(n) }))),
    ...(await each("UC-12.1", ["007"], (label) => product(label + " Đợt chưa bắt đầu", { start: false }))),
    ...(await each("UC-12.1", ["008"], async (label) => {
      const task = await material(label + " Đợt 2 lô", { lines: [{ product: "NVL-001", quantity: "2" }, { product: "NVL-002", quantity: "2" }] });
      const [lot] = F.lotsOf(task);
      await api.post("qc", "qc-inspections", { campaign_id: String(task.stocktake_id), inspected_at: new Date().toISOString(), note: label, lines: [{ lot_id: String(lot.id), inspected_quantity: String(Number(lot.received_quantity)), passed_quantity: String(Number(lot.received_quantity)), failed_quantity: "0", issue: "" }] });
      return task;
    })),
    ...(await each("UC-12.1", ["013"], (label) => result(label + " Kết quả có hàng lỗi", { failed: 2 }))),
    ...(await each("UC-12.1", ["022"], (label) => material(label + " Nguyên vật liệu 55 kg chờ QC", { quantity: "55" }))),
    await (async () => {
      const label = "[UC-12.1] Thực kiểm theo kế hoạch mua";
      const plan = await F.purchasePlan(label, { approve: true, planned: 90 });
      await F.purchaseOrderFromPlan(label, plan);
      return F.inspection(label, { purchasePlanId: plan.id, assignees: ["qc"] });
    })(),
  ]);
  add("UC-12 / 12.2", "Sửa kết quả QC/AC", "qc", "Kiểm tra QA / QC", "Kết quả chưa lập biên bản, lô chưa nhập kho.", await each("UC-12.2", ["001", "002", "003", "005", "006"], (label, n) => result(label + " Kết quả để sửa", { kind: Number(n) % 2 ? "product" : "material", failed: n === "002" ? 2 : 0 })));
  add("UC-12 / 12.3", "Xóa kết quả QC/AC", "qc", "Kiểm tra QA / QC", "Kết quả chưa lập biên bản, lô chưa nhập kho; TC003 là kết quả mà đợt đã gửi biên bản nên không xóa được.", [
    ...(await each("UC-12.3", ["001", "002", "005", "006", "007", "008", "009"], (label, n) => result(label + " Kết quả để xóa", { kind: Number(n) % 2 ? "product" : "material" }))),
    ...(await each("UC-12.3", ["003"], async (label) => {
      const task = await product(label + " Đợt đã có biên bản");
      const row = await F.recordQuality(label, task);
      await F.minutes(task, "Biên bản " + label, { author: "qc" });
      return row;
    })),
  ]);

  step("UC-15");
  add("UC-15", "Thực hiện kiểm kê", "stocktaker", "Quản lý kiểm kê", "Đợt đang mở, 2 phần lô × 2 cái, chưa nhập số đếm. TC011 đợt có cả QC chưa ghi kết quả.", [
    ...(await each("UC-15", ["001", "002", "003", "004", "007", "008", "009", "010", "016"], (label) => twoParts(label + " Đợt chờ đếm"))),
    ...(await each("UC-15", ["011"], (label) => twoParts(label + " Đợt đếm và QC cùng làm", ["stocktaker", "qc"]))),
  ]);
  const notStarted = await twoParts("[UC-15-TC005] Đợt chưa bắt đầu", ["stocktaker"], { start: false });
  const counted = await twoParts("[UC-15-TC005] Đợt đã đếm xong");
  await F.recordCount(counted);
  add("UC-15", "Đợt không nhập số đếm được", "stocktaker, stocktaker2", "Quản lý kiểm kê", "TC005: đợt chưa bắt đầu; đợt đã đếm xong; stocktaker2 không được giao các đợt trên.", [notStarted, counted]);

  step("UC-28");
  add("UC-28", "Lập biên bản kiểm kê", "qc", "Biên bản kiểm kê", "Đợt đã hoàn tất, Nhân viên QC (qc) lập biên bản. TC004 có hàng lỗi; TC006 mới có kết quả QC, chưa có số đếm.", [
    ...(await each("UC-28", ["001", "002", "007", "011", "012", "013", "018"], (label) => finished(label + " Đợt chờ lập biên bản", { assignees: ["qc"], author: "qc" }))),
    ...(await each("UC-28", ["003", "020"], (label) => finished(label + " Đợt QC và Ban kiểm kê chờ lập biên bản", { assignees: ["qc", "stocktaker"], author: "qc" }))),
    ...(await each("UC-28", ["004"], (label) => finished(label + " Đợt có hàng lỗi", { assignees: ["qc", "stocktaker"], author: "qc", failed: 2 }))),
    ...(await each("UC-28", ["006"], async (label) => {
      const task = await product(label + " Đợt mới có kết quả QC", { assignees: ["qc", "stocktaker"], author: "qc" });
      await F.recordQuality(label, task);
      return task;
    })),
    ...(await each("UC-28", ["019"], async (label) => {
      const plan = await F.purchasePlan(label + " Kế hoạch mua 55 kg bột mì", { approve: true, planned: 90, lines: [{ product: "NVL-001", quantity: "55" }] });
      await F.purchaseOrderFromPlan(label, plan);
      return F.inspection(label + " Thực kiểm theo kế hoạch mua", { purchasePlanId: plan.id, assignees: ["qc", "stocktaker"], author: "qc" });
    })),
  ]);
  add("UC-28", "Biên bản đang lưu tạm", "qc", "Biên bản kiểm kê", "Sửa hoặc gửi biên bản nháp.", await each("UC-28", ["005", "010"], async (label) => F.minutes(await finished(label + " Đợt có biên bản nháp", { assignees: ["qc"], author: "qc" }), label + " Biên bản lưu tạm", { author: "qc", submit: false })));
  add("UC-28", "Biên bản đã gửi và đợt chưa hoàn thành", "qc, stocktaker", "Biên bản kiểm kê", "TC008: biên bản đã gửi; đợt còn chưa đếm xong nên chưa lập được biên bản.", [
    ...(await each("UC-28", ["008"], async (label) => F.minutes(await finished(label + " Đợt đã gửi biên bản", { assignees: ["qc"], author: "qc" }), label + " Biên bản đã gửi", { author: "qc" }))),
    await product("[UC-28] Đợt chưa hoàn thành", { assignees: ["stocktaker"] }),
  ]);

  step("UC-16, UC-17, UC-21");
  const open = await each("UC-16", ["001", "002", "005", "006", "009", "010", "011", "012", "013", "018"], async (label, n) => exceptionCode(await exception(label + (Number(n) % 2 ? " Thiếu 1 hộp khi đếm" : " Hai hộp bao bì rách"), Number(n) % 2 ? { shortage: 1 } : { failed: 2 })));
  add("UC-16", "Xử lý chênh lệch kiểm kê", "manager", "Xử lý ngoại lệ", "Ngoại lệ từ biên bản, chờ quản lý xử lý: tự xử lý hoặc gửi chủ xưởng duyệt.", open);
  const review = async (title, decision) => {
    const row = await propose(title, { shortage: 1 });
    return api.post("workshop", `exception-proposals/${row.id}/review`, { version: row.version, decision, reason: decision === "REJECT" ? "Đếm lại rồi lập đề xuất khác" : "Đồng ý" });
  };
  add("UC-16", "Thực hiện phương án đã có ý kiến chủ xưởng", "manager", "Xử lý ngoại lệ", "TC003: một đề xuất đã được duyệt, một bị từ chối kèm hướng xử lý của chủ xưởng. UC-17-TC005 dùng đề xuất đã duyệt.", [await review("[UC-16-TC003] Đã duyệt, chờ thực hiện", "APPROVE"), await review("[UC-16-TC003] Bị từ chối, chờ xử lý lại", "REJECT")]);
  add("Kế hoạch bù", "Lập kế hoạch sản xuất bù từ biên bản thiếu hàng", "planner", "Kế hoạch sản xuất", "Tạo mới, nguồn lập kế hoạch chọn biên bản thiếu hàng.", await times(3, (n) => exception(`[Kế hoạch bù] Thiếu ${n} hộp khi đếm`, { shortage: n })));
  add("UC-17", "Phê duyệt đề xuất xử lý ngoại lệ", "workshop", "Xử lý ngoại lệ", "Đề xuất từ biên bản, đang chờ chủ xưởng duyệt hoặc từ chối.", await each("UC-17", ["001", "002", "003", "007", "008", "009", "010", "011", "016"], (label, n) => propose(label + " Đề xuất chờ duyệt", Number(n) % 2 ? { shortage: 1 } : { failed: 1 })));
  const failures = await times(5, (n) => F.checkedProduct(n <= 3 ? `[UC-17] Thành phẩm QC lỗi ${n}` : `[UC-16] Thành phẩm QC lỗi ${n - 3}`, { failed: 2, completed: false }));
  const scrap = (source, text) => api.post("manager", "exception-proposals", { qc_inspection_line_id: String(source.quality.lines[0].id), action: "SCRAP", quantity: "2", reason: text, resolution_note: "Tiêu hủy phần lỗi sau khi được duyệt" });
  const proposals = [];
  for (const source of failures.slice(0, 3)) proposals.push(await scrap(source, "Bánh vỡ, bao bì rách"));
  add("UC-17", "Phê duyệt đề xuất hàng QC lỗi", "workshop", "Xử lý ngoại lệ", "Đề xuất tiêu hủy hàng lỗi đang chờ duyệt.", proposals);
  add("UC-16", "Lập đề xuất xử lý hàng QC lỗi", "manager", "Xử lý ngoại lệ", "Tạo mới, chọn kết quả QC có hàng lỗi chưa lập đề xuất.", failures.slice(3).map((s) => `${code(s.quality)} (lô ${s.report.outputs[0].lot_code})`));
  await finished("[UC-21] Đợt đã có biên bản 1").then((t) => F.minutes(t, "Đủ số lượng, đạt chất lượng", { author: "stocktaker" }));
  add("UC-21", "Xem báo cáo kiểm kê", "director", "Báo cáo kiểm kê", "Đợt đã đếm, đã có biên bản, đủ số và thiếu số; lọc theo thời gian, xuất CSV.", ["Toàn bộ đợt trong báo cáo"]);
}

// ---------------------------------------------------------------------- công việc
async function tasks() {
  step("UC-25");
  const general = (title) => api.post("director", "tasks", { title, description: "Việc chưa tới giờ bắt đầu", priority: "NORMAL", ...F.slot(130), assignee_ids: [user("stocktaker"), user("qc")] });
  const advance = async (task, statuses) => {
    let row = task;
    for (const status of statuses) row = await api.post("stocktaker", `tasks/${row.id}/progress`, { version: row.version, status });
    return row;
  };
  const inspectionTask = async (title) => {
    const source = await F.approvedPlan(title);
    const report = await F.finishedReport(title, source.plan, { completed: false, quantity: "5" });
    return F.inspection(title, { reports: [report], assignees: ["qc2", "stocktaker2"], start: false });
  };
  add("UC-25", "Quản lý công việc", "director", "Quản lý công việc", "Xem danh sách, lọc theo trạng thái, mở chi tiết. Các TC dưới đây có công việc chưa bắt đầu riêng (giao stocktaker và qc).", await each("UC-25", ["003", "005", "006", "010"], (label) => general(label + " Công việc thử")));
  add("UC-25.1", "Chỉnh sửa công việc", "director", "Quản lý công việc", "Giờ bắt đầu còn hơn 3 tháng nữa nên luôn sửa được; TC008, TC013 là việc đã hoàn thành (không có nút Sửa).", [
    ...(await each("UC-25.1", ["001", "003", "004", "006", "007", "010", "011", "012", "014", "015", "016", "021"], (label) => general(label + " Công việc để sửa"))),
    ...(await each("UC-25.1", ["008", "013"], async (label) => advance(await general(label + " Công việc đã hoàn thành"), ["IN_PROGRESS", "COMPLETED"]))),
    await inspectionTask("[UC-25.1] Đợt kiểm tra để sửa"),
  ]);
  add("UC-25.2", "Xóa công việc", "director", "Quản lý công việc", "Việc chưa bắt đầu xóa được; TC003, TC009 việc đang thực hiện và TC004 việc đã hoàn thành nên không cho xóa.", [
    ...(await each("UC-25.2", ["001", "006", "007", "008", "010", "014"], (label) => general(label + " Công việc để xóa"))),
    ...(await each("UC-25.2", ["003", "009"], async (label) => advance(await general(label + " Đang thực hiện, không xóa được"), ["IN_PROGRESS"]))),
    ...(await each("UC-25.2", ["004"], async (label) => advance(await general(label + " Đã hoàn thành"), ["IN_PROGRESS", "COMPLETED"]))),
    await inspectionTask("[UC-25.2] Đợt kiểm tra để xóa"),
  ]);
}

// --------------------------------------------------------------- yêu cầu nhập/xuất
const material20 = (note) => F.checkedMaterial(note, [{ product: "NVL-001", quantity: "20" }]);
const make = {
  importMaterial: async (note) => F.stockRequest(note, "PURCHASE_RECEIPT", "ORDER:" + (await material20(note)).purchase.id),
  importProduct: async (note) => F.stockRequest(note, "PRODUCTION_RECEIPT", (await F.checkedProduct(note)).report.id),
  exportMaterial: async (note) => F.stockRequest(note, "PRODUCTION_ISSUE", (await F.approvedPlan(note)).plan.id),
  exportProduct: async (note) => F.stockRequest(note, "SALE_ISSUE", (await F.salePlan(note, { approve: true, dueToday: true })).plan.id),
};
const KINDS = ["importMaterial", "exportMaterial", "importProduct", "exportProduct"];
const KIND_NAME = { importMaterial: "Nhập NVL", exportMaterial: "Xuất NVL", importProduct: "Nhập thành phẩm", exportProduct: "Xuất thành phẩm" };
const request = (kind) => (label) => make[kind](`${label} ${KIND_NAME[kind]}`);
const dispatched = (kind, options) => async (label) => { const row = await make[kind](`${label} ${KIND_NAME[kind]} đã phân công`); await F.dispatch(row, options); return row; };

async function stockRequests() {
  step("UC-24");
  const cancelled = await make.importMaterial("[UC-24] Yêu cầu đã hủy");
  await api.remove("workshop", "stock-requests/" + cancelled.id, { version: cancelled.version });
  const partial = await make.exportMaterial("[UC-24] Yêu cầu xử lý một phần");
  await F.postStock(await F.dispatch(partial), 0.5);
  add("UC-24", "Quản lý yêu cầu nhập xuất", "workshop", "Yêu cầu nhập / xuất", "Mỗi TC một yêu cầu chờ xử lý riêng. Bên cạnh là yêu cầu đã hủy và yêu cầu xử lý một phần.", [
    ...(await each("UC-24", ["001", "002", "003", "004", "005", "006", "009", "010", "011", "012", "017"], (label, n) => request(KINDS[Number(n) % 2])(label))),
    cancelled, partial,
  ]);
  add("UC-24.1", "Sửa yêu cầu", "workshop", "Yêu cầu nhập / xuất", "Yêu cầu chờ xử lý, kho chưa phân công; TC003 đã được Quản lý kho phân công nên không sửa được.", [
    ...(await each("UC-24.1", ["001", "004", "005", "007", "008", "009", "010", "011", "012", "017", "021"], (label, n) => request(n === "001" ? "importMaterial" : KINDS[Number(n) % 4])(label))),
    ...(await each("UC-24.1", ["003"], dispatched("importMaterial"))),
  ]);
  add("UC-24.2", "Xóa yêu cầu", "workshop", "Yêu cầu nhập / xuất", "Yêu cầu chờ xử lý, kho chưa phân công; TC003 đã phân công nên không xóa được.", [
    ...(await each("UC-24.2", ["001", "005", "006", "007", "008"], (label, n) => request(KINDS[Number(n) % 4])(label))),
    ...(await each("UC-24.2", ["003"], dispatched("importMaterial"))),
  ]);

  step("UC-08");
  add("UC-08", "Quản lý nhập kho – phân công", "manager", "Quản lý nhập kho", "Yêu cầu nhập chờ phân công; TC004 đã phân công (giờ thực hiện còn hơn 3 tháng nên giải phóng, phân công lại được).", [
    ...(await each("UC-08", ["001", "003", "006", "008", "009", "010", "011", "018"], (label, n) => request(Number(n) % 2 ? "importMaterial" : "importProduct")(label))),
    ...(await each("UC-08", ["004"], dispatched("importMaterial"))),
  ]);
  step("UC-09");
  add("UC-09", "Quản lý xuất kho – phân công", "manager", "Quản lý xuất kho", "Yêu cầu xuất chờ phân công, kho đủ hàng; TC005 đã phân công. TC003, TC022, TC023: chủ xưởng (workshop) tạo yêu cầu xuất Bột mì từ KHSX có sẵn rồi quản lý kho xem lô đề xuất.", [
    ...(await each("UC-09", ["001", "004", "009", "010", "011", "018", "024"], (label, n) => request(n === "001" || Number(n) % 2 === 0 ? "exportMaterial" : "exportProduct")(label))),
    ...(await each("UC-09", ["005"], dispatched("exportMaterial"))),
    ...(await each("UC-09", ["003", "022", "023"], async (label) => (await F.approvedPlan(label + " KHSX để tạo yêu cầu xuất Bột mì")).plan)),
  ]);
  step("UC-10, UC-11");
  add("UC-10", "Nhập kho", "staff", "Quản lý nhập kho", "Phiếu nhập đã giao cho nhân viên kho staff, chưa ghi. TC005 xem dòng UC-10-TC005 (kho đang kiểm đếm).", await each("UC-10", ["001", "002", "003", "004", "007", "008", "009", "010", "011", "016"], (label, n) => dispatched(Number(n) % 2 ? "importMaterial" : "importProduct")(label)));
  add("UC-10", "Nhập kho (nhân viên 2)", "staff2", "Quản lý nhập kho", "Phiếu giao cho nhân viên khác; tài khoản staff không thấy.", [await dispatched("importMaterial", { assignee: "staff2" })("[UC-10] Nhân viên 2")]);
  add("UC-11", "Xuất kho", "staff", "Quản lý xuất kho", "Phiếu xuất đã giao cho nhân viên kho staff, chưa ghi. TC003 là phiếu giao thành phẩm.", await each("UC-11", ["001", "003", "006", "007", "008", "013"], (label, n) => dispatched(n === "003" || n === "007" ? "exportProduct" : "exportMaterial")(label)));
  add("UC-11.01", "Xuất nguyên vật liệu", "staff", "Quản lý xuất kho", "Phiếu xuất nguyên vật liệu đã giao cho staff, chưa ghi.", await each("UC-11.01", ["001", "003", "004", "005", "006", "008", "009", "010", "011", "012", "013", "014", "015", "020"], dispatched("exportMaterial")));
  add("UC-11.02", "Xuất thành phẩm", "staff", "Quản lý xuất kho", "Phiếu giao thành phẩm đã giao cho staff, đã tới ngày giao.", await each("UC-11.02", ["001", "003", "004", "005", "006", "008", "009", "010", "011", "012", "013", "014", "015", "020"], dispatched("exportProduct")));
}

// ----------------------------------------------------------- UC-13: nguồn lập đợt
async function campaignSources() {
  step("UC-13");
  const finishedPart = async (label) => {
    const source = await F.approvedPlan(label + " KHSX có thành phẩm chờ kiểm", { quantity: "10" });
    return F.finishedReport(label + " Phần thành phẩm chờ kiểm", source.plan, { completed: false, quantity: "10" });
  };
  const planWithLots = async (label, quantity) => {
    const plan = await F.purchasePlan(label + ` Kế hoạch mua bột mì ${quantity} kg`, { approve: true, planned: 10, lines: [{ product: "NVL-001", quantity }] });
    const order = await F.purchaseOrderFromPlan(label, plan);
    await F.receiveLots(order);
    return plan;
  };
  const shared = [];
  for (const n of [1, 2]) {
    const source = await F.approvedPlan(`[UC-13] KHSX có thành phẩm chờ kiểm ${n}`, { quantity: "30" });
    for (const part of [1, 2, 3]) shared.push(await F.finishedReport(`[UC-13] Phần ${part}`, source.plan, { completed: false, quantity: "10" }));
  }
  add("UC-13", "Lập đợt kiểm kê", "director", "Lập đợt kiểm kê", "Nguồn riêng cho từng TC: phần thành phẩm chờ kiểm, kế hoạch mua đã có lô hoặc chưa về hàng; TC006, TC012 là đợt đã lập chưa bắt đầu. Các TC nhập sai dùng hai lô thành phẩm chung (mỗi lô 3 phần).", [
    ...(await each("UC-13", ["001"], (label) => planWithLots(label, "2"))),
    ...(await each("UC-13", ["023"], (label) => planWithLots(label, "55"))),
    ...(await each("UC-13", ["005"], async (label) => {
      const plan = await F.purchasePlan(label + " Kế hoạch mua chưa về hàng (nhận sau 5 ngày)", { approve: true, planned: 5 });
      await F.purchaseOrderFromPlan(label, plan);
      return plan;
    })),
    ...(await each("UC-13", ["004", "013", "015", "016", "021", "022"], async (label) => { const r = await finishedPart(label); return `${code(r)} (lô ${r.outputs[0].lot_header_code})`; })),
    ...(await each("UC-13", ["006", "012"], (label) => product(label + " Đợt đã lập, chưa bắt đầu", { start: false }))),
    ...shared.map((r) => `Dùng chung: ${code(r)} (lô ${r.outputs[0].lot_header_code})`),
  ]);
}

// ---------------------------------------------------------------------- mua hàng
async function purchasing() {
  step("UC-27, UC-14");
  const approved = (label, options = {}) => F.purchasePlan(label + " Kế hoạch mua đã duyệt", { approve: true, ...options });
  const flour = (quantity) => ({ lines: [{ product: "NVL-001", quantity }] });
  add("UC-27", "Mua hàng theo kế hoạch", "purchaser", "Đơn mua hàng", "Kế hoạch mua đã duyệt, chưa có đơn mua. TC003, TC013 lập trực tiếp không cần kế hoạch; TC007 dùng kế hoạch chờ duyệt và kế hoạch đã có đơn mua bên dưới.", [
    ...(await each("UC-27", ["001", "016", "026"], (label) => approved(label, flour("13.2")))),
    ...(await each("UC-27", ["004"], (label) => approved(label, { lines: [{ product: "NVL-001", quantity: "10" }, { product: "NVL-002", quantity: "5", price: "22000" }] }))),
    ...(await each("UC-27", ["008", "027"], (label) => approved(label, { planned: 7 }))),
    ...(await each("UC-27", ["006", "009", "011", "012", "015", "021"], (label) => approved(label))),
    ...(await each("UC-27", ["014"], async (label) => {
      const source = await F.approvedPlan(label + " KHSX thiếu NVL");
      const report = await F.productionReport(label + " Báo cáo thiếu nguyên vật liệu", source.plan);
      const line = [...report.lines].sort((x, y) => Number(y.shortage_quantity) - Number(x.shortage_quantity))[0];
      const plan = await api.post("planner", "business-plans", { type: "PURCHASE", planned_date: F.day(F.FAR.planned), note: label + " Kế hoạch mua theo báo cáo", production_plan_id: report.production_plan_id, production_report_id: report.id, ...(Number(line.shortage_quantity) >= 10 ? {} : { confirm_plan_overage: true }), lines: [{ item_id: String(line.item_id), quantity: "10", unit_price: "18000" }] });
      return api.post("director", `business-plans/${plan.id}/review`, { version: plan.version, decision: "APPROVE", confirm_plan_overage: true });
    })),
    ...(await each("UC-27", ["007", "025"], (label) => F.purchasePlan(label + " Kế hoạch mua còn chờ duyệt"))),
    ...(await each("UC-27", ["007"], async (label) => { const plan = await approved(label + " (đã có đơn mua)"); await F.purchaseOrderFromPlan(label, plan); return plan; })),
  ]);
  const partial = await F.purchaseOrder("[UC-14] Đã nhận một phần", [{ product: "NVL-001", quantity: "30" }]);
  await F.receiveLots(partial, { [partial.lines[0].id]: "10" });
  add("UC-14", "Xem/Quản lý đơn hàng mua", "purchaser", "Đơn mua hàng", "Đơn chưa nhận, đơn nhận một phần và các đơn đã nhận đủ (tồn kho đầu kỳ).", [
    await F.purchaseOrder("[UC-14] Đơn mua chưa nhận 1", undefined, 150),
    await F.purchaseOrder("[UC-14] Đơn mua chưa nhận 2", [{ product: "NVL-002", quantity: "40" }, { product: "NVL-001", quantity: "40" }], 150),
    partial,
  ]);
  add("Ghi nhận lô", "Ghi nhận lô hàng", "manager", "Lô hàng", "Tạo mới, chọn đơn mua đang chờ nhận.", await times(3, (n) => F.purchaseOrder(`[Ghi nhận lô] Đơn mua chờ ghi nhận lô ${n}`, [{ product: ["NVL-001", "NVL-002", "NVL-003"][n - 1], quantity: "20" }], 150)));
}

// ------------------------------------------------------------------ kế hoạch mua/bán
/** Báo cáo nhu cầu đã gửi (có lượng thiếu) để lập kế hoạch mua theo báo cáo. */
const demandReport = async (label) => F.productionReport(label + " Báo cáo thiếu nguyên vật liệu", (await F.approvedPlan(label + " KHSX thiếu NVL")).plan);
/** Dòng thiếu nhiều nhất của báo cáo; lượng mua không vượt phần thiếu (trừ khi muốn vượt và đã xác nhận). */
const shortLine = (report) => [...report.lines].sort((x, y) => Number(y.shortage_quantity) - Number(x.shortage_quantity))[0];
const fromReport = async (label, { quantity = "10", approve = false, confirm = false } = {}) => {
  const report = await demandReport(label);
  const line = shortLine(report), short = Number(line.shortage_quantity);
  const amount = confirm ? String(short + 10) : String(Math.min(Number(quantity), short) || quantity);
  const plan = await api.post("planner", "business-plans", {
    type: "PURCHASE", planned_date: F.day(F.FAR.planned), note: label + " Kế hoạch mua theo báo cáo",
    production_plan_id: report.production_plan_id, production_report_id: report.id,
    ...(confirm || !short ? { confirm_plan_overage: true } : {}),
    lines: [{ item_id: String(line.item_id), quantity: amount, unit_price: "18000" }],
  });
  return approve ? api.post("director", `business-plans/${plan.id}/review`, { version: plan.version, decision: "APPROVE" }) : plan;
};
async function businessPlans() {
  const pending = (label) => F.purchasePlan(label + " Kế hoạch mua chờ duyệt");
  step("UC-05");
  add("UC-05", "Quản lý kế hoạch mua / bán", "planner", "Kế hoạch mua / bán", "Kế hoạch chờ duyệt riêng cho từng TC; TC001, TC011 là kế hoạch mua theo báo cáo nhu cầu.", [
    ...(await each("UC-05", ["001", "011"], (label) => fromReport(label))),
    ...(await each("UC-05", ["003", "004", "005", "008"], pending)),
  ]);
  add("UC-05 / 05.1", "Sửa kế hoạch", "planner", "Kế hoạch mua / bán", "Kế hoạch mua chờ duyệt (5 kg); TC003, TC011 theo báo cáo nhu cầu; TC005 đã duyệt nên không có nút Sửa.", [
    ...(await each("UC-05.1", ["001", "004", "006", "008", "010", "012", "013", "020"], (label) => F.purchasePlan(label + " Kế hoạch mua để sửa", { lines: [{ product: "NVL-001", quantity: "5" }] }))),
    ...(await each("UC-05.1", ["003", "011"], (label) => fromReport(label))),
    ...(await each("UC-05.1", ["005"], (label) => F.purchasePlan(label + " Kế hoạch đã duyệt", { approve: true }))),
    (await F.salePlan("[UC-05.1] Kế hoạch bán để sửa")).sale,
  ]);
  const refused = [];
  for (const n of [1, 2]) {
    const plan = await F.purchasePlan(`[UC-05.1] Kế hoạch bị từ chối ${n}`);
    refused.push(await api.post("director", `business-plans/${plan.id}/review`, { version: plan.version, decision: "REJECT", reason: "Số lượng chưa hợp lý, đề nghị điều chỉnh" }));
  }
  add("UC-05 / 05.1", "Sửa kế hoạch bị từ chối", "planner", "Kế hoạch mua / bán", "Kế hoạch bị ban giám đốc từ chối, sửa rồi gửi lại.", refused);
  add("UC-05 / 05.2", "Xóa kế hoạch", "planner", "Kế hoạch mua / bán", "Kế hoạch chờ duyệt xóa được; TC003 đã duyệt nên không còn nút xóa; TC007 thử với kế hoạch đã duyệt, bị từ chối ở trên và kế hoạch chờ duyệt của mình.", [
    ...(await each("UC-05.2", ["001", "005", "006", "007", "008", "009", "013"], (label) => F.purchasePlan(label + " Kế hoạch mua để xóa"))),
    ...(await each("UC-05.2", ["003"], (label) => F.purchasePlan(label + " Đã duyệt, không xóa được", { approve: true }))),
    (await F.salePlan("[UC-05.2] Kế hoạch bán để xóa")).sale,
  ]);

  step("UC-32");
  add("UC-32", "Phê duyệt kế hoạch mua / bán", "director", "Kế hoạch mua / bán", "Kế hoạch chờ duyệt riêng cho từng TC. TC004 kế hoạch theo báo cáo vượt lượng thiếu (đã xác nhận); TC007 ngày nhận đã qua; TC012, TC013 kế hoạch bán.", [
    ...(await each("UC-32", ["001", "002", "003", "006", "009", "011"], (label, n) => F.purchasePlan(label + " Kế hoạch mua chờ duyệt", { lines: [{ product: ["NVL-001", "NVL-002", "BB-002"][Number(n) % 3], quantity: "40" }] }))),
    ...(await each("UC-32", ["004"], (label) => fromReport(label, { confirm: true }))),
    ...(await each("UC-32", ["007"], async (label) => {
      const plan = await F.purchasePlan(label + " Kế hoạch mua đã qua ngày nhận");
      await db.query("UPDATE KeHoachMuaBan SET NgayDuKien=DATE_SUB(?,INTERVAL 2 DAY) WHERE MaBanGhi=?", [F.today, plan.id]);
      return plan;
    })),
    ...(await each("UC-32", ["012", "013"], async (label) => (await F.salePlan(label + " Kế hoạch bán chờ duyệt")).sale)),
    ...(await each("UC-32", ["012"], (label) => fromReport(label))),
  ]);
}

// ------------------------------------------------------------ nguồn yêu cầu (UC-23)
async function requestSources() {
  step("UC-23");
  const planMaterial = async (label) => {
    const plan = await F.purchasePlan(label + " Kế hoạch mua đã nhận hàng, QC đạt 20 kg", { approve: true, planned: 10 });
    const order = await F.purchaseOrderFromPlan(label, plan);
    const lots = await F.receiveLots(order);
    const task = await F.inspection(label, { purchasePlanId: plan.id, lotIds: lots.map((l) => l.id), assignees: ["qc3"] });
    await F.recordQuality(label, task, { inspector: "qc3" });
    await F.minutes(task, "Hàng đủ số lượng, đạt chất lượng", { author: "qc3" });
    return plan;
  };
  add("UC-23", "Lập yêu cầu nhập / xuất", "workshop", "Yêu cầu nhập / xuất", "Mỗi TC một nguồn riêng: kế hoạch mua đã nhận hàng (TC001, TC002, TC015), kế hoạch mua chưa về hàng (TC008), báo cáo thành phẩm đạt QC (TC003), KHSX đã duyệt (xuất NVL), kế hoạch bán đã duyệt tới ngày giao (TC005), KHSX đã cấp NVL (TC031). TC007 có thêm KHSX của xưởng edxn.", [
    ...(await each("UC-23", ["001", "002", "015"], planMaterial)),
    ...(await each("UC-23", ["008"], async (label) => { const plan = await F.purchasePlan(label + " Kế hoạch mua chưa về hàng", { approve: true, planned: 10 }); await F.purchaseOrderFromPlan(label, plan); return plan; })),
    ...(await each("UC-23", ["003"], async (label) => (await F.checkedProduct(label + " Thành phẩm đạt QC")).report)),
    ...(await each("UC-23", ["005"], async (label) => (await F.salePlan(label + " Kế hoạch bán đã duyệt", { approve: true, dueToday: true })).sale)),
    ...(await each("UC-23", ["031"], async (label) => (await F.issuedPlan(label + " KHSX đã cấp NVL")).plan)),
    ...(await each("UC-23", ["004", "007", "010", "012", "013", "018", "019", "020", "021", "022", "027", "032"], async (label) => (await F.approvedPlan(label + " KHSX chờ cấp NVL")).plan)),
    ...(await each("UC-23", ["007"], async (label) => (await F.approvedPlan(label + " KHSX của xưởng edxn", { workshop: "XUONG-02" })).plan)),
  ]);
}

// --------------------------------------------------------------------- báo cáo SX
async function workshopReports() {
  step("UC-34");
  add("UC-34", "Lập phiếu báo cáo sản xuất", "workshop", "Báo cáo sản xuất", "KHSX đã duyệt chưa có báo cáo, riêng cho từng TC; TC011 KHSX đã có báo cáo nhu cầu. TC009 dùng KHSX của xưởng edxn và KHSX nháp bên dưới.", [
    ...(await each("UC-34", ["001", "002", "004", "005", "006", "007", "010", "012", "015", "016", "018", "019", "020", "021", "022", "023", "024", "025", "026", "027", "028", "029", "034"], async (label, n) => (await F.approvedPlan(label + " KHSX chờ báo cáo", { product: pick(n) })).plan)),
    ...(await each("UC-34", ["011"], async (label) => { const source = await F.approvedPlan(label + " KHSX đã có báo cáo nhu cầu"); await F.productionReport(label + " Báo cáo nhu cầu đang hiệu lực", source.plan); return source.plan; })),
    ...(await each("UC-34", ["009"], async (label) => (await F.approvedPlan(label + " KHSX của xưởng edxn", { workshop: "XUONG-02" })).plan)),
    ...(await each("UC-34", ["009"], async (label) => (await F.draftPlan(label + " KHSX chưa duyệt")).plan)),
  ]);
  const draftSource = await F.approvedPlan("[UC-34] KHSX có báo cáo nháp");
  add("UC-34", "Báo cáo sản xuất đang nháp", "workshop", "Báo cáo sản xuất", "Sửa hoặc gửi báo cáo nháp.", [await F.productionReport("[UC-34] Báo cáo nháp", draftSource.plan, { purpose: "TIEN_DO", submit: false })]);

  step("UC-35");
  add("UC-35", "Báo cáo thành phẩm", "workshop", "Báo cáo thành phẩm", "KHSX đã cấp nguyên vật liệu, chưa có báo cáo thành phẩm, riêng cho từng TC; TC006, TC014 báo cáo nháp; TC009 KHSX đã có báo cáo tổng kết nháp.", [
    ...(await each("UC-35", ["001", "003", "004", "005", "007", "010", "015", "016", "017", "018", "023", "027", "028", "029"], async (label, n) => (await F.issuedPlan(label + " KHSX đã cấp NVL", { product: pick(n) })).plan)),
    ...(await each("UC-35", ["006", "014"], async (label) => F.finishedReport(label + " Báo cáo thành phẩm nháp", (await F.approvedPlan(label + " KHSX có báo cáo nháp")).plan, { submit: false }))),
    ...(await each("UC-35", ["009"], async (label) => F.finishedReport(label + " Báo cáo tổng kết nháp", (await F.approvedPlan(label + " KHSX có báo cáo tổng kết nháp")).plan, { submit: false, completed: true }))),
  ]);
}

// ---------------------------------------------------------------------- KHSX
async function productionPlans() {
  step("UC-31, UC-05 KHSX");
  const draft = (label, n, options) => F.draftPlan(label, { product: pick(n), ...options }).then((x) => x.plan);
  add("UC-31", "Phê duyệt kế hoạch sản xuất", "director", "Kế hoạch sản xuất", "KHSX chờ duyệt riêng cho từng TC. TC003 sản lượng lớn hơn đơn (đã xác nhận vượt); TC007 ngày kết thúc sau hạn giao của đơn.", [
    ...(await each("UC-31", ["001", "002", "004", "005", "006", "009", "010", "011", "012", "013"], (label, n) => draft(label + " KHSX chờ duyệt", n))),
    ...(await each("UC-31", ["003"], async (label) => {
      const order = await F.receivedOrder(label + " Đơn 10 cái", { product: "TP-001", quantity: "10" });
      return api.post("planner", "production-plans", {
        customer_order_id: order.id, workshop_id: F.ref.workshops.get("XUONG-01"), start_date: F.day(F.FAR.planStart), end_date: F.day(F.FAR.planEnd),
        note: label + " KHSX vượt số lượng đơn", material_source: "RECIPE", confirm_plan_overage: true,
        outputs: [{ item_id: item("TP-001"), quantity: "15" }],
      });
    })),
    ...(await each("UC-31", ["007"], async (label) => {
      const plan = await draft(label + " KHSX kết thúc sau hạn giao", "007");
      await db.query("UPDATE KeHoachSanXuat k JOIN DonHang d ON d.MaBanGhi=k.MaDonHang SET k.NgayKetThuc=DATE_ADD(d.NgayGiaoChamNhat,INTERVAL 5 DAY) WHERE k.MaBanGhi=?", [plan.id]);
      return plan;
    })),
  ]);
  add("UC-05", "Sửa / hủy kế hoạch sản xuất", "planner", "Kế hoạch sản xuất", "KHSX nháp chưa duyệt.", await times(2, (n) => draft(`[UC-05] KHSX nháp ${n}`, n)));
}

// ---------------------------------------------------------- UC-04: nguồn lập kế hoạch
async function planSources() {
  step("UC-04");
  add("UC-04", "Lập kế hoạch mua từ báo cáo sản xuất", "planner", "Kế hoạch mua / bán", "Báo cáo thiếu nguyên vật liệu riêng cho từng TC; TC019 báo cáo đã có một kế hoạch mua 10 kg; TC013 dùng báo cáo nháp bên dưới.", [
    ...(await each("UC-04", ["001", "005", "006", "016"], (label) => demandReport(label))),
    ...(await each("UC-04", ["019"], async (label) => {
      const report = await demandReport(label);
      const line = shortLine(report);
      await api.post("planner", "business-plans", { type: "PURCHASE", planned_date: F.day(F.FAR.planned), note: label + " Kế hoạch mua 10 kg đã có", production_plan_id: report.production_plan_id, production_report_id: report.id, ...(Number(line.shortage_quantity) >= 10 ? {} : { confirm_plan_overage: true }), lines: [{ item_id: String(line.item_id), quantity: "10", unit_price: "18000" }] });
      return report;
    })),
    ...(await each("UC-04", ["013"], async (label) => F.productionReport(label + " Báo cáo nhu cầu còn nháp", (await F.approvedPlan(label + " KHSX có báo cáo nháp")).plan, { submit: false }))),
  ]);
  add("UC-04", "Lập kế hoạch bán từ báo cáo thành phẩm", "planner", "Kế hoạch mua / bán", "Báo cáo thành phẩm đã nhập kho, chưa có kế hoạch bán; TC013 dùng báo cáo thành phẩm còn nháp.", [
    ...(await each("UC-04", ["002", "033"], async (label) => (await F.stockedProduct(label + " Thành phẩm chờ bán")).report)),
    ...(await each("UC-04", ["013"], async (label) => F.finishedReport(label + " Báo cáo thành phẩm còn nháp", (await F.approvedPlan(label + " KHSX có báo cáo thành phẩm nháp")).plan, { submit: false }))),
  ]);
  const compensation = async (label, failed) => {
    const purchase = await F.purchaseOrder(label, [{ product: "NVL-001", quantity: "55" }]);
    const lots = await F.receiveLots(purchase);
    const task = await F.inspection(label, { purchase, lotIds: lots.map((l) => l.id), assignees: ["qc3"] });
    await F.recordQuality(label, task, { failed, inspector: "qc3" });
    return F.minutes(task, label + " Biên bản: cần 55 kg, đạt " + (55 - failed) + " kg", { author: "qc3", exception: `Thiếu ${failed} kg bột mì đạt chất lượng` });
  };
  add("UC-04", "Lập kế hoạch mua bù từ biên bản", "planner", "Kế hoạch mua / bán", "Khung \"Biên bản chờ lập kế hoạch bù\": biên bản nguyên vật liệu thiếu 5 kg, riêng cho từng TC.", await each("UC-04", ["030", "031"], (label) => compensation(label + " Bột mì 55 kg, lỗi 5 kg", 5)));
}

// --------------------------------------------------------------------- khách hàng
async function customerOrders(historyOrders) {
  step("UC-03.1, UC-03");
  add("UC-03.1", "Sửa đơn hàng khách hàng", "customer", "Đơn hàng", "Đơn chờ tiếp nhận (10 cái) riêng cho từng TC; TC005 đơn đã giao; TC007 đơn đã có KHSX (kết thúc sau 7 ngày); TC014 đơn đã tiếp nhận.", [
    ...(await each("UC-03.1", ["001", "003", "004", "006", "008", "010", "011", "012", "013", "015", "020"], (label) => F.order(label + " Đơn để sửa"))),
    `TC005: ${code(historyOrders[historyOrders.length - 1])} (đơn đã giao)`,
    ...(await each("UC-03.1", ["007"], async (label) => (await F.draftPlan(label + " Đơn đã có KHSX", { start: 1, end: 7 })).order)),
    ...(await each("UC-03.1", ["014"], (label) => F.receivedOrder(label + " Đơn đã tiếp nhận"))),
  ]);
  add("UC-03", "Quản lý đơn hàng khách hàng", "customer", "Đơn hàng", "Danh sách có đơn ở mọi trạng thái. TC003, TC007 đơn chờ tiếp nhận; TC004 đơn đã tiếp nhận.", [
    ...(await each("UC-03", ["003", "007"], (label) => F.order(label + " Đơn chờ tiếp nhận"))),
    ...(await each("UC-03", ["004"], (label) => F.receivedOrder(label + " Đơn đã tiếp nhận"))),
  ]);
  step("UC-04 đơn, UC-31/32 đơn");
  const dueSoon = (label) => F.receivedOrder(label + " Đơn đã tiếp nhận, hạn giao sau 14 ngày", { delivery: 14 });
  add("UC-04", "Lập kế hoạch sản xuất", "planner", "Kế hoạch sản xuất", "Đơn đã tiếp nhận, chưa có KHSX, riêng cho từng TC; TC012, TC034 hạn giao sau 14 ngày. Cũng dùng cho UC-05.1-TC022, UC-31-TC018/019, UC-32-TC018/019.", [
    ...(await each("UC-04", ["003", "017", "026"], (label, n) => F.receivedOrder(label + " Đơn chờ lập KHSX", { product: pick(n) }))),
    ...(await each("UC-04", ["012", "034"], dueSoon)),
    ...(await each("UC-05.1", ["022"], dueSoon)).map((r) => "UC-05.1-" + r),
    ...(await each("UC-31", ["018", "019"], dueSoon)).map((r) => "UC-31-" + r),
    ...(await each("UC-32", ["018", "019"], dueSoon)).map((r) => "UC-32-" + r),
  ]);
  step("UC-29");
  add("UC-29", "Tiếp nhận đơn hàng", "planner", "Đơn hàng", "Đơn chờ tiếp nhận riêng cho từng TC; TC008 đơn nhiều mặt hàng.", [
    ...(await each("UC-29", ["001", "003", "005", "006", "009", "010", "011", "015", "016"], (label, n) => F.order(label + " Đơn chờ tiếp nhận", { product: pick(n), quantity: String(10 + Number(n)) }))),
    ...(await each("UC-29", ["008"], (label) => F.order(label + " Đơn nhiều mặt hàng", { lines: [{ item_id: item("TP-001"), quantity: "20" }, { item_id: item("TP-004"), quantity: "30" }, { item_id: item("TP-KEM-01"), quantity: "5" }] }))),
  ]);
}

/** Các UC chỉ xem: dùng chung dữ liệu lịch sử. */
function viewing() {
  add("UC-02", "Đặt đơn hàng", "customer2 (lần đầu), customer", "Đơn hàng", "Đặt mới. customer2 chưa có người nhận trong hồ sơ nên phải nhập.", ["Mọi mặt hàng đang bán"]);
  add("UC-18", "Xem danh sách hàng tồn kho", "director, workshop, manager", "Báo cáo tồn kho", "Có nguyên vật liệu, thành phẩm, hàng cách ly, nhiều lô với hạn dùng khác nhau.", ["Toàn bộ tồn kho"]);
  add("UC-19", "Xem hồ sơ xuất kho", "director, workshop", "Phiếu nhập / xuất", "Lọc theo thời gian (phiếu rải trong 1 tháng), theo kho \"Kho thử UC nhập xuất\", xuất CSV.", ["Các phiếu xuất"]);
  add("UC-20", "Xem hồ sơ nhập kho", "director, workshop", "Phiếu nhập / xuất", "Lọc theo thời gian (phiếu rải trong 1 tháng), theo kho \"Kho thử UC nhập xuất\", xuất CSV.", ["Các phiếu nhập"]);
  add("UC-22", "Tra cứu dữ liệu trong kho", "manager, workshop", "Tra cứu kho", "Tra theo mặt hàng, lô, vị trí.", ["Toàn bộ kho"]);
}

async function build({ db: connection, backdate }) {
  db = connection;
  await openingStock();
  await catalog();
  await F.loadReferences(db);
  await accounts();
  // Các ô chọn trên form chỉ hiện 100–200 bản ghi mới nhất: chuỗi phụ dựng trước, nguồn cần chọn trên form dựng sau cùng.
  const historyOrders = await history(backdate);
  await customerReturns();
  const counts = await warehouseCounts();
  await quality();
  await tasks();
  await stockRequests();
  add("UC-10 / UC-16", "Kho đang kiểm đếm và chênh lệch kiểm đếm riêng", "staff, manager", "Quản lý nhập kho, Xử lý ngoại lệ", "UC-10-TC005: phiếu nhập đã giao nhưng kho đang kiểm đếm (bị khóa). UC-16-TC004: chênh lệch chưa xử lý và đề xuất đã duyệt; UC-16-TC007: đề xuất điều chỉnh chờ duyệt.", [...counts].flatMap(([tc, rows]) => rows.map((r) => `${tc}: ${code(r)}`)));
  await campaignSources();
  await purchasing();
  await businessPlans();
  await requestSources();
  await workshopReports();
  await productionPlans();
  await planSources();
  await customerOrders(historyOrders);
  viewing();
  return guide;
}
module.exports = { build };
