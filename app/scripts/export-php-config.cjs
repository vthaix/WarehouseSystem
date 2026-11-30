// Sinh các tệp cấu hình PHP (php/config/*.php) từ cấu hình của bản Node,
// để menu, nhãn, cột danh sách, quyền và tên cột CSDL của hai bản luôn giống hệt nhau.
// Chạy lại mỗi khi sửa src/config/navigation.js, services/domain/policy.js, public/js/presentation.js
// hoặc database/adminer/identifiers.json:  node app/scripts/export-php-config.cjs
const fs = require("node:fs");
const path = require("node:path");
const nav = require("../src/config/navigation");
const presentation = require("../public/js/presentation");
const policy = require("../src/services/domain/policy");
const identifiers = require("../database/adminer/identifiers.json");
const out = path.join(__dirname, "../../php/config");

function php(value, indent = "") {
  const next = indent + "    ";
  if (value === null || value === undefined) return "null";
  if (typeof value === "boolean") return value ? "true" : "false";
  if (typeof value === "number") return String(value);
  if (typeof value === "string") return "'" + value.replace(/\\/g, "\\\\").replace(/'/g, "\\'") + "'";
  if (Array.isArray(value)) {
    if (value.every((v) => typeof v !== "object" || v === null)) return "[" + value.map((v) => php(v)).join(", ") + "]";
    return "[\n" + value.map((v) => next + php(v, next)).join(",\n") + ",\n" + indent + "]";
  }
  const entries = Object.entries(value);
  if (!entries.length) return "[]";
  return "[\n" + entries.map(([k, v]) => next + php(k) + " => " + php(v, next)).join(",\n") + ",\n" + indent + "]";
}
function write(file, title, data) {
  const text = "<?php\n// " + title + "\n// TỆP SINH TỰ ĐỘNG bằng app/scripts/export-php-config.cjs — không sửa tay.\nreturn " + php(data) + ";\n";
  fs.writeFileSync(path.join(out, file), text);
  console.log("đã ghi php/config/" + file);
}

const keys = [...new Set([...nav.modules.map((m) => m[0]), "dashboard", "notifications"])];
write("dieu_huong.php", "Menu chức năng, nhãn trạng thái, tên trường và cột danh sách (giống bản Node).", {
  modules: nav.modules,
  labels: presentation.labels,
  fields: presentation.fields,
  role_labels: nav.roleLabels,
  columns: Object.fromEntries(keys.map((k) => [k, nav.columnsFor(k)])),
});
write("quyen_truy_cap.php", "Vai trò được xem / tạo / sửa từng chức năng (giống services/domain/policy.js).", {
  read: policy.read,
  create: policy.create,
  editable: policy.editable,
  action_resources: policy.actionResources,
  // Danh sách module nghiệp vụ (src/modules/index.js) cho GET /api/v1/modules.
  registry: require("../src/modules").map((m) => ({ name: m.name, status: m.status, uc: m.uc, resources: m.resources })),
});
write("ten_cot_csdl.php", "Tên bảng / cột tiếng Anh dùng trong dữ liệu trả về ↔ tên tiếng Việt trong CSDL.", identifiers);
write("cong_thuc_san_xuat.php", "Công thức định lượng nguyên vật liệu cho một đơn vị thành phẩm (giống src/config/production-recipes.json).",
  require("../src/config/production-recipes.json"));
// Bộ dữ liệu mặc định cho nút "Xóa dữ liệu test" của bản PHP (sinh lại mỗi khi thêm migration).
fs.mkdirSync(path.join(out, "../du_lieu"), { recursive: true });
fs.copyFileSync(path.join(__dirname, "../database/seeders/default-data.json"), path.join(out, "../du_lieu/default-data.json"));
console.log("đã chép php/du_lieu/default-data.json");
