const crypto = require("node:crypto");
const confirmation=require('../../shared/planning-confirmation');
const C = require("../../services/domain/core");
const P = require("../../services/domain/policy");
const paginate = require("../../utils/pagination");
const recordCode = require("../../shared/record-code");

const isId = (value) => /^[1-9]\d*$/.test(String(value));
const asDate = (value) =>
  value instanceof Date ? value.toISOString().slice(0, 10) : value;

class ProductionPlanService {
  constructor(pool) {
    this.pool = pool;
  }

  visible(user, plan) {
    if (user.roles.includes("DIRECTOR") || user.roles.includes("PLANNER"))
      return true;
    if (user.roles.includes("WORKSHOP_OWNER"))
      return (
        ["APPROVED", "IN_PROGRESS", "COMPLETED"].includes(plan.status) &&
        user.workshop_ids.includes(String(plan.workshop_id))
      );
    return false;
  }

  present(user, row) {
    return {
      ...row,
      ...(row.order_sequence != null ? {display_code: recordCode.displayCode(row.code, recordCode.code('KHSX', row.customer_name, Number(row.order_sequence)) + (Number(row.plan_sequence) > 1 ? `-${String(row.plan_sequence).padStart(2, '0')}` : '')),customer_order_display_code: recordCode.displayCode(row.customer_order_code,recordCode.code('DH',row.customer_name,Number(row.order_sequence)))} : {}),
      id: String(row.id),
      customer_order_id: String(row.customer_order_id),
      workshop_id: String(row.workshop_id),
      created_by: String(row.created_by),
      start_date: asDate(row.start_date),
      end_date: asDate(row.end_date),
      latest_delivery_date: asDate(row.latest_delivery_date),
      actions:
        user.roles.includes("PLANNER") && ["DRAFT", "REJECTED"].includes(row.status)
          ? ["edit", "cancel"]
          : user.roles.includes("DIRECTOR") && row.status === "DRAFT"
            ? ["review"]
            : [],
    };
  }

  async list(user, query = {}) {
    P.role(user, P.read["production-plans"]);
    C.fields(query, ["page", "per_page", "q", "status", "sort"]);
    const pagination = paginate(query);
    const where = [],
      params = [];
    if (!user.roles.includes("PLANNER") && !user.roles.includes("DIRECTOR")) {
      if (!user.roles.includes("WORKSHOP_OWNER") || !user.workshop_ids.length)
        where.push("1=0");
      else {
        where.push(
          "p.workshop_id IN (" +
            user.workshop_ids.map(() => "?").join(",") +
            ")",
        );
        params.push(...user.workshop_ids);
        where.push("p.status IN ('APPROVED','IN_PROGRESS','COMPLETED')");
      }
    }
    if (query.q) {
      C.text(query.q, "q", 150);
      where.push("(p.code LIKE ? OR o.code LIKE ?)");
      params.push(`%${query.q}%`, `%${query.q}%`);
    }
    if (query.status) {
      C.fail(
        ![
          "DRAFT",
          "REJECTED",
          "APPROVED",
          "IN_PROGRESS",
          "COMPLETED",
          "CANCELLED",
        ].includes(query.status),
        "VALIDATION_ERROR",
        "Trạng thái không hợp lệ.",
      );
      where.push("p.status=?");
      params.push(query.status);
    }
    C.fail(
      query.sort && query.sort !== "newest",
      "VALIDATION_ERROR",
      "Cách sắp xếp không hợp lệ.",
    );
    const filter = where.length ? " WHERE " + where.join(" AND ") : "";
    const [[count]] = await this.pool.execute(
      "SELECT COUNT(*) AS total FROM production_plans p JOIN customer_orders o ON o.id=p.customer_order_id" +
        filter,
      params,
    );
    const [rows] = await this.pool.execute(
      "SELECT p.*,o.code AS customer_order_code,o.quoted_total AS order_total,c.name AS customer_name,(SELECT COUNT(*) FROM customer_orders prior WHERE prior.customer_id=o.customer_id AND prior.id<=o.id) AS order_sequence,(SELECT COUNT(*) FROM production_plans prior WHERE prior.customer_order_id=p.customer_order_id AND prior.id<=p.id) AS plan_sequence,w.name AS workshop_name,u.full_name AS created_by_name FROM production_plans p JOIN customer_orders o ON o.id=p.customer_order_id JOIN customers c ON c.id=o.customer_id JOIN workshops w ON w.id=p.workshop_id JOIN users u ON u.id=p.created_by" +
        filter +
        " ORDER BY p.id DESC LIMIT ? OFFSET ?",
      [...params, String(pagination.per_page), String(pagination.offset)],
    );
    return {
      data: rows.map((row) => this.present(user, row)),
      meta: {
        page: pagination.page,
        per_page: pagination.per_page,
        total: Number(count.total),
        total_pages: Math.ceil(Number(count.total) / pagination.per_page),
      },
    };
  }

  async get(user, id, connection = this.pool) {
    P.role(user, P.read["production-plans"]);
    C.fail(!isId(id), "NOT_FOUND", "Không tìm thấy kế hoạch.", 404);
    const [rows] = await connection.execute(
      "SELECT p.*,o.code AS customer_order_code,o.quoted_total AS order_total,o.TenNguoiNhan AS recipient_name,o.SoDienThoaiNguoiNhan AS recipient_phone,o.delivery_address,o.latest_delivery_date,o.note AS customer_note,o.status AS customer_order_status,c.name AS customer_name,(SELECT COUNT(*) FROM customer_orders prior WHERE prior.customer_id=o.customer_id AND prior.id<=o.id) AS order_sequence,(SELECT COUNT(*) FROM production_plans prior WHERE prior.customer_order_id=p.customer_order_id AND prior.id<=p.id) AS plan_sequence,w.name AS workshop_name,u.full_name AS created_by_name FROM production_plans p JOIN customer_orders o ON o.id=p.customer_order_id JOIN customers c ON c.id=o.customer_id JOIN workshops w ON w.id=p.workshop_id JOIN users u ON u.id=p.created_by WHERE p.id=?",
      [id],
    );
    C.fail(
      !rows.length || !this.visible(user, rows[0]),
      "NOT_FOUND",
      "Không tìm thấy kế hoạch.",
      404,
    );
    const [outputs] = await connection.execute(
      "SELECT po.*,i.name AS item_name,i.code AS item_code FROM production_plan_outputs po JOIN items i ON i.id=po.item_id WHERE po.production_plan_id=? ORDER BY po.id",
      [id],
    );
    const [materials] = await connection.execute(
      "SELECT pm.*,i.name AS item_name,i.code AS item_code FROM production_plan_materials pm JOIN items i ON i.id=pm.item_id WHERE pm.production_plan_id=? ORDER BY pm.id",
      [id],
    );
    const [orderLines] = await connection.execute(
      "SELECT l.item_id,i.code AS item_code,i.name AS item_name,l.quantity,l.unit_price,l.note FROM customer_order_lines l JOIN items i ON i.id=l.item_id WHERE l.customer_order_id=? ORDER BY l.id",
      [rows[0].customer_order_id],
    );
    return {
      ...this.present(user, rows[0]),
      order_lines: orderLines.map((l) => ({
        ...l,
        item_id: String(l.item_id),
      })),
      finished_report_progress:await require('./finished-report-progress')(connection,id),
      outputs: outputs.map((row) => ({
        ...row,
        id: String(row.id),
        item_id: String(row.item_id),
      })),
      materials: materials.map((row) => ({
        ...row,
        id: String(row.id),
        item_id: String(row.item_id),
      })),
      details: [
        ...outputs.map((row) => ({
          ...row,
          id: String(row.id),
          item_id: String(row.item_id),
          detail_kind: "THANH_PHAM",
        })),
        ...materials.map((row) => ({
          ...row,
          id: String(row.id),
          item_id: String(row.item_id),
          detail_kind: "NGUYEN_VAT_LIEU",
        })),
      ],
    };
  }

  async materialComparison(user, id) {
    P.role(user, ["WORKSHOP_OWNER", "PLANNER", "DIRECTOR"]);
    const c = await this.pool.getConnection();
    try {
      await c.beginTransaction();
      const plan = await this.get(user, id, c);
      C.state(plan, ["APPROVED", "IN_PROGRESS"]);
      C.fail(
        !plan.materials.length,
        "PLAN_MATERIALS_MISSING",
        "Kế hoạch chưa có định lượng nguyên vật liệu để đối chiếu; không thể kết luận đủ nguyên vật liệu.",
        409,
      );
      const available = plan.materials.length
        ? await require("../../shared/available-stock")(
            c,
            plan.materials.map((l) => l.item_id),
          )
        : new Map();
      let recipe = null,
        recipe_warning = null;
      try {
        recipe =
          await require("../../shared/production-recipes").fromDatabase(
            c,
            plan.outputs.map((l) => ({
              item_id: l.item_id,
              quantity: l.quantity,
            })),
          );
      } catch (e) {
        if (e.code !== "RECIPE_MISSING") throw e;
        recipe_warning = e.message;
      }
      const [units] = await c.query(
        "SELECT i.id,u.name AS unit_name FROM items i JOIN units u ON u.id=i.unit_id",
      );
      const unitMap = new Map(units.map((r) => [String(r.id), r.unit_name]));
      const lines = plan.materials.map((l) => {
        const required = C.qty(l.required_quantity),
          stock = available.get(l.item_id) || 0n;
        return {
          ...l,
          unit: unitMap.get(l.item_id),
          available_quantity: C.decimal(stock),
          shortage_quantity: C.decimal(
            required > stock ? required - stock : 0n,
          ),
        };
      });
      await c.commit();
      return {
        production_plan_id: plan.id,
        production_plan_code: plan.code,
        workshop_id: plan.workshop_id,
        workshop_name: plan.workshop_name,
        checked_at: new Date().toISOString(),
        outputs: plan.outputs,
        lines,
        has_shortage: lines.some((l) => C.qty(l.shortage_quantity, false) > 0n),
        recipe,
        recipe_warning,
        notice:
          "Nhu cầu lấy định lượng đã lưu trong KHSX, gồm dự phòng 10% một lần. Tồn khả dụng loại trừ giữ chỗ/hàng không đủ điều kiện; đây không phải kiểm kê vật lý.",
      };
    } catch (e) {
      await c.rollback();
      throw e;
    } finally {
      c.release();
    }
  }

  async validateLines(connection, lines, kind, quantityField) {
    C.fail(
      !Array.isArray(lines) ||
        (kind === "FINISHED_PRODUCT" && !lines.length) ||
        lines.length > 100,
      "VALIDATION_ERROR",
      "Danh sách mặt hàng không hợp lệ.",
    );
    const seen = new Set();
    for (const line of lines) {
      C.fields(line, ["item_id", quantityField]);
      C.fail(
        !isId(line.item_id) || seen.has(String(line.item_id)),
        "VALIDATION_ERROR",
        "Mặt hàng trùng hoặc không hợp lệ.",
      );
      seen.add(String(line.item_id));
      C.qty(line[quantityField]);
    }
    if (!lines.length) return [];
    const [items] = await connection.execute(
      "SELECT id,kind,is_active FROM items WHERE id IN (" +
        [...seen].map(() => "?").join(",") +
        ") FOR SHARE",
      [...seen],
    );
    const byId = new Map(items.map((item) => [String(item.id), item]));
    const available =
      kind === "MATERIAL"
        ? await require("../../shared/available-stock")(connection, [
            ...seen,
          ])
        : new Map();
    return lines.map((line) => {
      const item = byId.get(String(line.item_id));
      C.fail(
        !item || item.kind !== kind || !item.is_active,
        "VALIDATION_ERROR",
        "Loại mặt hàng không phù hợp kế hoạch.",
      );
      const base = C.qty(line[quantityField]);
      return {
        item_id: String(line.item_id),
        [quantityField]: C.decimal(
          kind === "MATERIAL" ? (base * 110n + 99n) / 100n : base,
        ),
        ...(kind === "MATERIAL"
          ? {
              base_quantity: C.decimal(base),
              estimated_shortage_quantity: C.decimal(
                (base * 110n + 99n) / 100n >
                  (available.get(String(line.item_id)) || 0n)
                  ? (base * 110n + 99n) / 100n -
                      (available.get(String(line.item_id)) || 0n)
                  : 0n,
              ),
            }
          : {}),
      };
    });
  }

  async create(user, body, requestId) {
    P.role(user, ["PLANNER"]);
    confirmation.validate(body);
    C.fields(body, ["confirm_plan_overage", "compensation_minute_id",
      "customer_order_id",
      "workshop_id",
      "start_date",
      "end_date",
      "outputs",
      "materials",
      "material_source",
      "note",
    ]);
    C.fail(
      !isId(body.customer_order_id) || !isId(body.workshop_id),
      "VALIDATION_ERROR",
      "Đơn hàng hoặc xưởng không hợp lệ.",
    );
    C.date(body.start_date, "start_date", true);
    C.date(body.end_date, "end_date", true);
    C.fail(
      body.end_date < body.start_date,
      "VALIDATION_ERROR",
      "Ngày kết thúc trước ngày bắt đầu.",
    );
    C.fail(
      body.materials !== undefined && !Array.isArray(body.materials),
      "VALIDATION_ERROR",
      "Danh sách nguyên liệu không hợp lệ.",
    );
    if (body.note !== undefined) C.text(body.note, "note", 5000, false);
    const connection = await this.pool.getConnection();
    let id;
    try {
      await connection.beginTransaction();
      const [[order]] = await connection.execute(
        "SELECT * FROM customer_orders WHERE id=? FOR UPDATE",
        [body.customer_order_id],
      );
      C.fail(!order, "NOT_FOUND", "Không tìm thấy đơn hàng.", 404);
      C.state(order, ["RECEIVED", "APPROVED", "IN_PROGRESS"]);
      require('../../shared/planning-dates').window(body.start_date, body.end_date, order.latest_delivery_date);
      const [workshops] = await connection.execute(
        "SELECT id FROM workshops WHERE id=? AND is_active=1",
        [body.workshop_id],
      );
      C.fail(!workshops.length, "VALIDATION_ERROR", "Xưởng không hoạt động.");
      const outputs = await this.validateLines(
        connection,
        body.outputs,
        "FINISHED_PRODUCT",
        "quantity",
      );
      if(body.compensation_minute_id)await require('../../shared/minute-compensations').validate(connection,body.compensation_minute_id,'FINISHED_PRODUCT',outputs,null,body);
      C.fail(
        body.material_source &&
          !["RECIPE", "MANUAL"].includes(body.material_source),
        "VALIDATION_ERROR",
        "Nguồn định lượng không hợp lệ.",
      );
      const automatic =
        body.material_source === "RECIPE" ||
        (body.material_source === undefined && body.materials === undefined);
      const recipe = automatic
        ? await require("../../shared/production-recipes").fromDatabase(
            connection,
            outputs,
          )
        : null;
      const materials = await this.validateLines(
        connection,
        automatic ? recipe.materials : body.materials || [],
        "MATERIAL",
        "required_quantity",
      );
      const [orderLines] = await connection.execute(
        "SELECT item_id,quantity FROM customer_order_lines WHERE customer_order_id=?",
        [body.customer_order_id],
      );
      const remaining = new Map(
        orderLines.map((line) => [
          String(line.item_id),
          C.qty(String(line.quantity)),
        ]),
      );
      const [allocated] = await connection.execute(
        "SELECT po.item_id,po.quantity FROM production_plan_outputs po JOIN production_plans p ON p.id=po.production_plan_id WHERE p.customer_order_id=? AND p.status<>'CANCELLED'",
        [body.customer_order_id],
      );
      for (const line of [...allocated, ...outputs]) {
        const key = String(line.item_id);
        C.fail(!remaining.has(key),'SOURCE_MISMATCH','Mặt hàng không thuộc đơn hàng nguồn.');
        const rest = (remaining.get(key) || 0n) - C.qty(String(line.quantity));
        confirmation.check(rest < 0n,!!body.compensation_minute_id||body.confirm_plan_overage,"Tổng kế hoạch vượt số lượng đơn hàng.");
        remaining.set(key, rest);
      }
      const [[customer]] = await connection.execute("SELECT c.id,c.name FROM customer_orders o JOIN customers c ON c.id=o.customer_id WHERE o.id=? FOR UPDATE", [body.customer_order_id]);
      const [[orderSequence]] = await connection.execute("SELECT COUNT(*) AS total FROM customer_orders WHERE customer_id=? AND id<=?", [customer.id, body.customer_order_id]);
      const [[planSequence]] = await connection.execute("SELECT COUNT(*) AS total FROM production_plans WHERE customer_order_id=?", [body.customer_order_id]);
      const proposedCode = recordCode.code("KHSX", customer.name, Number(orderSequence.total)) + (Number(planSequence.total) ? `-${String(Number(planSequence.total) + 1).padStart(2, '0')}` : '');
      const code = await recordCode.distinguishNames(connection, 'production_plans', proposedCode, customer.id);
      const [created] = await connection.execute(
        "INSERT INTO production_plans (code,customer_order_id,workshop_id,created_by,start_date,end_date,note,status,version) VALUES (?,?,?,?,?,?,?,'DRAFT',1)",
        [
          code,
          body.customer_order_id,
          body.workshop_id,
          user.id,
          body.start_date,
          body.end_date,
          body.note || null,
        ],
      );
      id = created.insertId;
      if(body.compensation_minute_id)await connection.execute('UPDATE production_plans SET MaBienBanBu=? WHERE id=?',[body.compensation_minute_id,id]);
      for (const line of outputs)
        await connection.execute(
          "INSERT INTO production_plan_outputs (production_plan_id,item_id,quantity) VALUES (?,?,?)",
          [id, line.item_id, line.quantity],
        );
      for (const line of materials)
        await connection.execute(
          "INSERT INTO production_plan_materials (production_plan_id,item_id,required_quantity,base_quantity,estimated_shortage_quantity,reserve_rate,detail_kind) VALUES (?,?,?,?,?,10,'NGUYEN_VAT_LIEU')",
          [
            id,
            line.item_id,
            line.required_quantity,
            line.base_quantity,
            line.estimated_shortage_quantity,
          ],
        );
      await connection.execute(
        "INSERT INTO audit_logs (actor_id,resource_type,resource_id,action,after_data,request_id) VALUES (?,'production-plans',?,'CREATE',?,?)",
        [
          user.id,
          id,
          JSON.stringify({ code, customer_order_id: body.customer_order_id }),
          requestId,
        ],
      );
      await connection.execute(
        "INSERT INTO notifications (user_id,subject,body,resource_type,resource_id,business_key) SELECT u.id,?,?, 'production-plans',?,? FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.status='ACTIVE' AND r.code='DIRECTOR' ON DUPLICATE KEY UPDATE id=notifications.id",
        [
          `KHSX ${code} chờ phê duyệt`,
          `Xem đơn hàng và xưởng của kế hoạch ${code} để phê duyệt tại UC-31.`,
          id,
          `plan-${id}-pending-review`,
        ],
      );
      await connection.commit();
    } catch (error) {
      await connection.rollback();
      throw error;
    } finally {
      connection.release();
    }
    return this.get(user, id);
  }

  async cancel(user, id, body, requestId) {
    P.role(user, ["PLANNER"]);
    C.fields(body, ["version"]);
    C.fail(
      !Number.isInteger(body.version),
      "VALIDATION_ERROR",
      "Thiếu phiên bản kế hoạch.",
    );
    C.fail(!isId(id), "NOT_FOUND", "Không tìm thấy kế hoạch.", 404);
    const connection = await this.pool.getConnection();
    try {
      await connection.beginTransaction();
      const [rows] = await connection.execute(
        "SELECT * FROM production_plans WHERE id=? FOR UPDATE",
        [id],
      );
      C.fail(!rows.length, "NOT_FOUND", "Không tìm thấy kế hoạch.", 404);
      C.version(rows[0], body.version);
      C.state(rows[0], ["DRAFT", "REJECTED"]);
      await connection.execute(
        "UPDATE production_plans SET status='CANCELLED',version=version+1 WHERE id=?",
        [id],
      );
      await connection.execute(
        "INSERT INTO audit_logs (actor_id,resource_type,resource_id,action,before_data,after_data,request_id) VALUES (?,'production-plans',?,'CANCEL',?,?,?)",
        [
          user.id,
          id,
          JSON.stringify({ status: rows[0].status }),
          JSON.stringify({ status: "CANCELLED" }),
          requestId,
        ],
      );
      await connection.commit();
    } catch (error) {
      await connection.rollback();
      throw error;
    } finally {
      connection.release();
    }
    return this.get(user, id);
  }

  async update(user, id, body, requestId) {
    P.role(user, ["PLANNER"]);
    C.fail(!isId(id), "NOT_FOUND", "Không tìm thấy kế hoạch.", 404);
    confirmation.validate(body);
    C.fields(body, ["confirm_plan_overage",
      "version",
      "workshop_id",
      "start_date",
      "end_date",
      "outputs",
      "materials",
      "note",
    ]);
    C.fail(
      !Number.isInteger(body.version),
      "VALIDATION_ERROR",
      "Thiếu phiên bản kế hoạch.",
    );
    C.fail(
      ![
        "workshop_id",
        "start_date",
        "end_date",
        "outputs",
        "materials",
        "note",
      ].some((key) => Object.hasOwn(body, key)),
      "VALIDATION_ERROR",
      "Không có nội dung cần sửa.",
    );
    if (body.workshop_id !== undefined)
      C.fail(
        !isId(body.workshop_id),
        "VALIDATION_ERROR",
        "Xưởng không hợp lệ.",
      );
    if (body.start_date !== undefined) C.date(body.start_date, "start_date");
    if (body.end_date !== undefined) C.date(body.end_date, "end_date");
    if (body.note !== undefined) C.text(body.note, "note", 5000, false);
    const connection = await this.pool.getConnection();
    try {
      await connection.beginTransaction();
      const [source] = await connection.execute(
        "SELECT customer_order_id FROM production_plans WHERE id=?",
        [id],
      );
      C.fail(!source.length, "NOT_FOUND", "Không tìm thấy kế hoạch.", 404);
      const [orders] = await connection.execute(
        "SELECT * FROM customer_orders WHERE id=? FOR UPDATE",
        [source[0].customer_order_id],
      );
      C.fail(!orders.length, "NOT_FOUND", "Không tìm thấy đơn hàng.", 404);
      const [rows] = await connection.execute(
        "SELECT * FROM production_plans WHERE id=? FOR UPDATE",
        [id],
      );
      const plan = rows[0];
      C.version(plan, body.version);
      C.state(plan, ["DRAFT", "REJECTED"]);
      const workshopId = body.workshop_id || plan.workshop_id;
      const [workshops] = await connection.execute(
        "SELECT id FROM workshops WHERE id=? AND is_active=1",
        [workshopId],
      );
      C.fail(!workshops.length, "VALIDATION_ERROR", "Xưởng không hoạt động.");
      const start = body.start_date || asDate(plan.start_date);
      const end = body.end_date || asDate(plan.end_date);
      require('../../shared/planning-dates').window(start, end, orders[0].latest_delivery_date);
      C.fail(
        end < start,
        "VALIDATION_ERROR",
        "Ngày kết thúc trước ngày bắt đầu.",
      );
      const outputs =
        body.outputs === undefined
          ? null
          : await this.validateLines(
              connection,
              body.outputs,
              "FINISHED_PRODUCT",
              "quantity",
            );
      const materials =
        body.materials === undefined
          ? null
          : await this.validateLines(
              connection,
              body.materials,
              "MATERIAL",
              "required_quantity",
            );
      if(plan.MaBienBanBu){const [saved]=await connection.execute('SELECT item_id,quantity FROM production_plan_outputs WHERE production_plan_id=?',[id]);await require('../../shared/minute-compensations').validate(connection,plan.MaBienBanBu,'FINISHED_PRODUCT',outputs||saved,id,{customer_order_id:plan.customer_order_id,workshop_id:workshopId});}
      if (outputs) {
        const [orderLines] = await connection.execute(
          "SELECT item_id,quantity FROM customer_order_lines WHERE customer_order_id=?",
          [plan.customer_order_id],
        );
        const remaining = new Map(
          orderLines.map((line) => [
            String(line.item_id),
            C.qty(String(line.quantity)),
          ]),
        );
        const [allocated] = await connection.execute(
          "SELECT po.item_id,po.quantity FROM production_plan_outputs po JOIN production_plans p ON p.id=po.production_plan_id WHERE p.customer_order_id=? AND p.id<>? AND p.status<>'CANCELLED'",
          [plan.customer_order_id, id],
        );
        for (const line of [...allocated, ...outputs]) {
          const key = String(line.item_id);
          C.fail(!remaining.has(key),'SOURCE_MISMATCH','Mặt hàng không thuộc đơn hàng nguồn.');
        const rest = (remaining.get(key) || 0n) - C.qty(String(line.quantity));
          confirmation.check(rest < 0n,!!plan.MaBienBanBu||body.confirm_plan_overage,"Tổng kế hoạch vượt số lượng đơn hàng.");
          remaining.set(key, rest);
        }
        await connection.execute(
          "DELETE FROM production_plan_outputs WHERE production_plan_id=?",
          [id],
        );
        for (const line of outputs)
          await connection.execute(
            "INSERT INTO production_plan_outputs (production_plan_id,item_id,quantity) VALUES (?,?,?)",
            [id, line.item_id, line.quantity],
          );
      }
      if (materials) {
        await connection.execute(
          "DELETE FROM production_plan_materials WHERE production_plan_id=?",
          [id],
        );
        for (const line of materials)
          await connection.execute(
            "INSERT INTO production_plan_materials (production_plan_id,item_id,required_quantity,base_quantity,estimated_shortage_quantity,reserve_rate,detail_kind) VALUES (?,?,?,?,?,10,'NGUYEN_VAT_LIEU')",
            [
              id,
              line.item_id,
              line.required_quantity,
              line.base_quantity,
              line.estimated_shortage_quantity,
            ],
          );
      }
      await connection.execute(
        // Kế hoạch bị từ chối được sửa xong thì về Nháp để Ban giám đốc duyệt lại; giữ lý do từ chối lần trước.
        "UPDATE production_plans SET workshop_id=?,start_date=?,end_date=?,note=?,status='DRAFT',version=version+1 WHERE id=?",
        [
          workshopId,
          start,
          end,
          body.note === undefined ? plan.note : body.note || null,
          id,
        ],
      );
      await connection.execute(
        "INSERT INTO audit_logs (actor_id,resource_type,resource_id,action,before_data,after_data,request_id) VALUES (?,'production-plans',?,'UPDATE',?,?,?)",
        [
          user.id,
          id,
          JSON.stringify({ version: plan.version }),
          JSON.stringify(body),
          requestId,
        ],
      );
      await connection.commit();
    } catch (error) {
      await connection.rollback();
      throw error;
    } finally {
      connection.release();
    }
    return this.get(user, id);
  }

  async review(user, id, body, key, requestId) {
    P.role(user, ["DIRECTOR"]);
    C.fail(!isId(id), "NOT_FOUND", "Không tìm thấy kế hoạch.", 404);
    confirmation.validate(body);
    C.fields(body, ["confirm_plan_overage","version", "decision", "reason"]);
    C.fail(
      !Number.isInteger(body.version) ||
        !["APPROVE", "REJECT"].includes(body.decision),
      "VALIDATION_ERROR",
      "Quyết định không hợp lệ.",
    );
    if (body.decision === "REJECT") C.text(body.reason, "reason", 2000);
    else if (body.reason !== undefined) C.text(body.reason, "reason", 2000, false);
    C.fail(
      typeof key !== "string" || key.length < 8 || key.length > 100,
      "VALIDATION_ERROR",
      "Cần Idempotency-Key hợp lệ.",
    );
    const hash = crypto
      .createHash("sha256")
      .update(JSON.stringify({ id: String(id), ...body }))
      .digest("hex");
    const connection = await this.pool.getConnection();
    try {
      await connection.beginTransaction();
      await connection.execute(
        "INSERT INTO idempotency_records (user_id,operation,idempotency_key,request_hash,response_status,response_body,expires_at) VALUES (?,'production-plan-review',?,?,0,'{}',DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY)) ON DUPLICATE KEY UPDATE id=id",
        [user.id, key, hash],
      );
      const [[record]] = await connection.execute(
        "SELECT * FROM idempotency_records WHERE user_id=? AND operation='production-plan-review' AND idempotency_key=? FOR UPDATE",
        [user.id, key],
      );
      C.fail(
        record.request_hash !== hash,
        "IDEMPOTENCY_CONFLICT",
        "Khóa yêu cầu đã dùng cho nội dung khác.",
        409,
      );
      if (record.response_status === 200) {
        await connection.commit();
        return typeof record.response_body === "string"
          ? JSON.parse(record.response_body)
          : record.response_body;
      }
      const [source] = await connection.execute(
        "SELECT customer_order_id FROM production_plans WHERE id=?",
        [id],
      );
      C.fail(!source.length, "NOT_FOUND", "Không tìm thấy kế hoạch.", 404);
      const [orders] = await connection.execute(
        "SELECT * FROM customer_orders WHERE id=? FOR UPDATE",
        [source[0].customer_order_id],
      );
      const [rows] = await connection.execute(
        "SELECT * FROM production_plans WHERE id=? FOR UPDATE",
        [id],
      );
      const plan = rows[0];
      C.version(plan, body.version);
      C.state(plan, ["DRAFT"]);
      if (body.decision === "APPROVE") {
        if(plan.MaBienBanBu){const [saved]=await connection.execute('SELECT item_id,quantity FROM production_plan_outputs WHERE production_plan_id=?',[id]);await require('../../shared/minute-compensations').validate(connection,plan.MaBienBanBu,'FINISHED_PRODUCT',saved,id,plan);}
        C.fail(!orders.length, 'NOT_FOUND', 'Không tìm thấy đơn nguồn.', 404);
        require('../../shared/planning-dates').window(asDate(plan.start_date), asDate(plan.end_date), orders[0].latest_delivery_date);
        C.fail(
          !orders.length ||
            !["RECEIVED", "APPROVED", "IN_PROGRESS"].includes(orders[0].status),
          "INVALID_STATE",
          "Đơn hàng chưa tiếp nhận hoặc không còn được lập kế hoạch sản xuất.",
          409,
        );
        const [orderLines] = await connection.execute(
          "SELECT item_id,quantity FROM customer_order_lines WHERE customer_order_id=?",
          [plan.customer_order_id],
        );
        const remaining = new Map(
          orderLines.map((line) => [
            String(line.item_id),
            C.qty(String(line.quantity)),
          ]),
        );
        const [allocated] = await connection.execute(
          "SELECT po.item_id,po.quantity FROM production_plan_outputs po JOIN production_plans p ON p.id=po.production_plan_id WHERE p.customer_order_id=? AND p.status<>'CANCELLED'",
          [plan.customer_order_id],
        );
        for (const line of allocated) {
          const key = String(line.item_id);
          C.fail(!remaining.has(key),'SOURCE_MISMATCH','Mặt hàng không thuộc đơn hàng nguồn.');
        const rest = (remaining.get(key) || 0n) - C.qty(String(line.quantity));
          confirmation.check(rest < 0n,!!plan.MaBienBanBu||body.confirm_plan_overage,"Kế hoạch vượt số lượng đơn hàng.");
          remaining.set(key, rest);
        }
        await connection.execute(
          "UPDATE production_plans SET status='APPROVED',rejection_reason=NULL,version=version+1 WHERE id=?",
          [id],
        );
        if (orders[0].status === "RECEIVED") {
          await connection.execute(
            "UPDATE customer_orders SET status='APPROVED',reviewed_by=?,reviewed_at=UTC_TIMESTAMP(6),rejection_reason=NULL,version=version+1 WHERE id=?",
            [user.id, plan.customer_order_id],
          );
          await connection.execute(
            "INSERT INTO audit_logs (actor_id,resource_type,resource_id,action,before_data,after_data,request_id) VALUES (?,'customer-orders',?,'PLAN_APPROVED',?,?,?)",
            [user.id, plan.customer_order_id, JSON.stringify({status: "RECEIVED"}),
              JSON.stringify({status: "APPROVED", production_plan_id: String(id)}), requestId],
          );
          await connection.execute(
            "INSERT INTO notifications (user_id,subject,body,resource_type,resource_id,business_key) SELECT c.user_id,?,?, 'customer-orders',?,? FROM customers c WHERE c.id=? ON DUPLICATE KEY UPDATE id=notifications.id",
            [`Đơn hàng ${orders[0].code}: đã phê duyệt`, `Kế hoạch sản xuất ${plan.code} đã được duyệt.`,
              plan.customer_order_id, `order-${plan.customer_order_id}-review-APPROVED`, orders[0].customer_id],
          );
        }
        await connection.execute(
          "INSERT INTO notifications (user_id,subject,body,resource_type,resource_id,business_key) SELECT wu.user_id,?,?, 'production-plans',?,? FROM workshop_users wu JOIN user_roles ur ON ur.user_id=wu.user_id JOIN roles r ON r.id=ur.role_id WHERE wu.workshop_id=? AND r.code='WORKSHOP_OWNER' ON DUPLICATE KEY UPDATE id=notifications.id",
          [
            `KHSX ${plan.code} đã duyệt`,
            `Kiểm tra nguyên vật liệu cho KHSX ${plan.code}.`,
            id,
            `plan-${id}-approved`,
            plan.workshop_id,
          ],
        );
      } else {
        // Chỉ từ chối kế hoạch này; đơn hàng và các kế hoạch khác của đơn giữ nguyên.
        await connection.execute(
          "UPDATE production_plans SET status='REJECTED',rejection_reason=?,version=version+1 WHERE id=?",
          [body.reason, id],
        );
      }
      await connection.execute(
        "INSERT INTO notifications (user_id,subject,body,resource_type,resource_id,business_key) VALUES (?,?,?,'production-plans',?,?) ON DUPLICATE KEY UPDATE id=notifications.id",
        [plan.created_by, `KHSX ${plan.code}: ${body.decision === 'APPROVE' ? 'đã duyệt' : 'bị từ chối'}`,
          body.reason || 'Kế hoạch đã được phê duyệt.', id, `plan-${id}-review-${plan.version}-${body.decision}`],
      );
      await connection.execute(
        "INSERT INTO audit_logs (actor_id,resource_type,resource_id,action,before_data,after_data,request_id) VALUES (?,'production-plans',?,'REVIEW',?,?,?)",
        [
          user.id,
          id,
          JSON.stringify({ status: plan.status }),
          JSON.stringify({
            decision: body.decision,
            confirm_plan_overage: body.confirm_plan_overage===true,
            reason: body.reason || null,
          }),
          requestId,
        ],
      );
      const result = await this.get(user, id, connection);
      await connection.execute(
        "UPDATE idempotency_records SET response_status=200,response_body=? WHERE id=?",
        [JSON.stringify(result), record.id],
      );
      await connection.commit();
      return result;
    } catch (error) {
      await connection.rollback();
      throw error;
    } finally {
      connection.release();
    }
  }
}

module.exports = ProductionPlanService;
