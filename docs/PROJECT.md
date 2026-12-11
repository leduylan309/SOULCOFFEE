# SOUL Fine Robusta — Project index

| Tài liệu | Vai trò |
|---|---|
| **[`BRD.md`](BRD.md)** | **Nguồn yêu cầu** — sitemap, features, data, DoD |
| **[`ROADMAP.md`](ROADMAP.md)** | Plan thực thi theo phase (bám BRD) |
| [`../PATTERN-SYSTEM/`](../PATTERN-SYSTEM/) | Catalog patterns / gaps kỹ thuật theme |
| `html/` (local, gitignore) | Prototype UI — không commit |

---

## Stack (tóm tắt)

| | |
|---|---|
| Chạy & build | `wordpress/` · theme `soul` |
| Commerce | CPT product + order · **không Woo** · **không payment gateway** · Product **Commerce** metabox cột chính (normal): form variants add/xóa (không JSON thô); meta `soul_variants` shape cũ |
| UI reference | `html/` local only |
| Rules | `wordpress-pattern-first` |

## Docker

```bash
docker compose up -d
```

WP http://localhost:8082 · PMA :8083 · Mailpit :8125 · MySQL :3307  
Admin: `admin` / `souladmin`  
SOUL Settings (admin hub): **Contact** · **Commerce** · **Security**  
Nav: Appearance → Menus — object links (Page / Products archive / Spaces archive / Collections); nest under **Sản phẩm** for dropdown (mega on desktop). Hash anchors (`#shipping`…) may stay Custom Link.

### i18n — Polylang

Plugin **Polylang Free**: default `vi` (no prefix) · English `/en/`.  
Header VI|EN = `pll_the_languages` (không cookie `soul_lang`).  
Dịch: pages / posts / `soul_product` / `soul_space` / `soul_collection` / menus. **Không** dịch `soul_order`.  
Theme UI: `soul_t()` + `SoulTheme.i18n` theo `pll_current_language()`.

### Orders (Đơn hàng) — vận hành

Admin list/detail cho CPT `soul_order` (không Woo). Phí ship ops tự báo — không carrier API / không chỉnh phí ship trên đơn trong scope này.

| Field | Values |
|---|---|
| `soul_status` | `new` → `confirmed` → `shipping` → `done` \| `cancelled` (legacy `processing` = `confirmed`) |
| `soul_payment_status` | `unpaid` \| `paid` (tách khỏi fulfillment) |
| `soul_cod_status` | `na` \| `pending` \| `collected` \| `failed` (chỉ COD; non-COD = `na`) |
| `soul_assign_store` | pickup store id (Commerce / Spaces) |
| `soul_assign_user` | WP user ID (admin/editor/shop_manager) |
| `soul_verified` | `0` \| `1` — đã xác thực liên hệ |
| Ops meta | `soul_tracking`, `soul_admin_notes`, `soul_paperwork` (attachment IDs — admin only) |

List: filter status/PTTT/thu tiền/COD/cửa hàng/người xử lý/ngày; views + khối thống kê **stack full-width** (Cần xử lý 5 tile → KPI 3 cột → chart 30 ngày cao ~260px); bulk status/pay/COD/assign; CSV theo filter.  
Detail: khách (+ sidebar CRM mới/cũ · LTV), phân công store+user, shipping, VAT, lines + totals, tracking, notes, paperwork.  
Email: tạo đơn → mail **admin** + mail **xác nhận khách** (toggle `email_customer_on_order`, mặc định bật). Đổi status → mail admin nếu bật `email_on_status_change`. **SOUL Settings → Commerce**.

### WP Admin Dashboard

Ba widget (`inc/admin-dashboard.php`): **Cần xử lý** (link filter ops) · **Doanh thu** (hôm nay / 7d / 30d) · **Đơn gần đây** (8 đơn + link CRM). Không chart trên Dashboard — chart giữ trên list Đơn.

### CRM khách hàng (đơn giản)

Menu **Đơn hàng → Khách hàng** (`soul-customers`): aggregate theo email từ meta đơn (không CPT riêng / không tag tay).

**Phân loại auto** (từ đơn):  
- Hạng LTV: Bronze / Silver / Gold (ngưỡng **SOUL Settings → Commerce**)  
- Vòng đời: new · returning · at_risk · dormant (ngày không mua, cấu hình Commerce)  
- Tags: debt · cod · bank · pickup · intl · cancel_heavy  

List: summary strip (click filter) · filter hạng/vòng đời/tag/tỉnh/nợ · cột AOV/địa bàn · **Xuất CSV**.  
Detail: hồ sơ phân loại + lịch sử đơn (PTTT/giao). Sidebar chi tiết đơn hiện tier/lifecycle/tags/AOV.

### Hướng dẫn Soul (CMS Guide)

Menu admin **Hướng dẫn Soul** (`admin.php?page=soul-guide…`) — vi-only. Chapters: Tổng quan · Bài viết · Trang & Patterns · Sản phẩm · Spaces · Đơn hàng & CRM · Menu · Ngôn ngữ · SOUL Settings (`manage_options`).

| Path | Vai trò |
|------|---------|
| `inc/cms-guide.php` + `inc/cms-guide/*.php` | Menu, helpers step/shot/toc/open, copy VI |
| `assets/cms-guide/guide.css` | UI guide |
| `assets/cms-guide/shots/` · `raw/` | PNG bake số · capture thô |
| `assets/cms-guide/legends.json` · `hotspots.json` | Chú thích; `[]` khi số đã bake vào PNG |
| `bin/capture-cms-guide-shots.py` | Playwright 1440×900 + PIL bake |

Re-capture (Docker WP chạy):

```bash
export SOUL_WP_URL=http://localhost:8082 SOUL_WP_USER=admin SOUL_WP_PASS=souladmin
python3 bin/capture-cms-guide-shots.py
```

## Hiện trạng vs BRD

Xem BRD §10 và Roadmap Phase 0.  
**Thực thi tiếp theo = Phase 1** trong [`ROADMAP.md`](ROADMAP.md) — chỉ sau khi BRD được duyệt.
