// UC-31: Ban giám đốc từ chối kế hoạch sản xuất → kế hoạch ở trạng thái REJECTED kèm lý do.
// CSDL đóng gói (database/init/warehouse.sql) đã có sẵn cột và trạng thái này nên chỉ thêm khi còn thiếu.
const STATUSES = "'DRAFT','REJECTED','APPROVED','IN_PROGRESS','COMPLETED','CANCELLED'";

async function up(c) {
  const [columns] = await c.query(
    "SELECT 1 FROM information_schema.COLUMNS" +
      " WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='KeHoachSanXuat' AND COLUMN_NAME='LyDoTuChoi'",
  );
  if (!columns.length)
    await c.query("ALTER TABLE KeHoachSanXuat ADD COLUMN LyDoTuChoi TEXT NULL AFTER MaBienBanBu");

  const [checks] = await c.query(
    "SELECT tc.CONSTRAINT_NAME AS rang_buoc, cc.CHECK_CLAUSE AS dieu_kien" +
      " FROM information_schema.TABLE_CONSTRAINTS tc" +
      " JOIN information_schema.CHECK_CONSTRAINTS cc" +
      " ON cc.CONSTRAINT_SCHEMA=tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME=tc.CONSTRAINT_NAME" +
      " WHERE tc.CONSTRAINT_SCHEMA=DATABASE() AND tc.TABLE_NAME='KeHoachSanXuat' AND tc.CONSTRAINT_TYPE='CHECK'",
  );
  const statusCheck = checks.find((r) => r.dieu_kien.includes("CANCELLED"));
  if (statusCheck && statusCheck.dieu_kien.includes("REJECTED")) return;
  if (statusCheck) await c.query("ALTER TABLE KeHoachSanXuat DROP CHECK `" + statusCheck.rang_buoc + "`");
  await c.query(
    "ALTER TABLE KeHoachSanXuat ADD CONSTRAINT KeHoachSanXuat_chk_2 CHECK (TrangThai IN (" + STATUSES + "))",
  );
}

module.exports = { up };
