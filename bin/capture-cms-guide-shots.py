#!/usr/bin/env python3
"""
Capture + bake screenshots for Hướng dẫn Soul (CMS Guide).

Usage:
  export SOUL_WP_URL=http://localhost:8082
  export SOUL_WP_USER=admin
  export SOUL_WP_PASS=souladmin
  python3 bin/capture-cms-guide-shots.py

Requires: playwright, pillow (uses system Google Chrome via channel=chrome)
  pip install playwright pillow
"""

from __future__ import annotations

import json
import os
import sys
from pathlib import Path

try:
    from playwright.sync_api import sync_playwright
except ImportError:
    print("Install: pip install playwright && playwright install chromium", file=sys.stderr)
    sys.exit(1)

try:
    from PIL import Image, ImageDraw, ImageFont
except ImportError:
    print("Install: pip install pillow", file=sys.stderr)
    sys.exit(1)

ROOT = Path(__file__).resolve().parents[1]
THEME = ROOT / "wordpress/wp-content/themes/soul"
RAW = THEME / "assets/cms-guide/raw"
SHOTS = THEME / "assets/cms-guide/shots"
LEGENDS = THEME / "assets/cms-guide/legends.json"
HOTSPOTS = THEME / "assets/cms-guide/hotspots.json"

BASE = os.environ.get("SOUL_WP_URL", "http://localhost:8082").rstrip("/")
USER = os.environ.get("SOUL_WP_USER", "admin")
PASS = os.environ.get("SOUL_WP_PASS", "souladmin")
VIEWPORT = {"width": 1440, "height": 900}

# filename -> list of {n, label, selector?} for bake at element center
SHOTS_SPEC: list[dict] = [
    {
        "file": "overview-01-menu.png",
        "url": "/wp-admin/admin.php?page=soul-guide",
        "markers": [
            {"n": 1, "label": "Menu Hướng dẫn Soul", "sel": "#adminmenu a[href*='page=soul-guide']"},
            {"n": 2, "label": "Chương Tổng quan", "sel": ".soul-guide__pill.is-current, .soul-guide__pill"},
        ],
    },
    {
        "file": "overview-02-pills.png",
        "url": "/wp-admin/admin.php?page=soul-guide",
        "markers": [
            {"n": 1, "label": "Thanh chương (pills)", "sel": ".soul-guide__nav"},
            {"n": 2, "label": "Nội dung hướng dẫn", "sel": ".soul-guide__body"},
        ],
    },
    {
        "file": "overview-03-preview.png",
        "url": "/wp-admin/admin.php?page=soul-guide",
        "markers": [
            {"n": 1, "label": "Bước an toàn xuất bản", "sel": "#ov-safety"},
        ],
    },
    {
        "file": "blog-01-list.png",
        "url": "/wp-admin/edit.php",
        "markers": [
            {"n": 1, "label": "Menu Bài viết", "sel": "#menu-posts"},
            {"n": 2, "label": "Thêm mới", "sel": ".page-title-action"},
        ],
    },
    {
        "file": "blog-02-add-new.png",
        "url": "/wp-admin/post-new.php",
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Tiêu đề bài", "sel": "h1.editor-post-title, .editor-post-title__input, textarea.editor-post-title__input"},
            {"n": 2, "label": "Inserter +", "sel": "button.editor-document-tools__inserter-toggle, .edit-post-header-toolbar__inserter-toggle"},
        ],
    },
    {
        "file": "blog-03-patterns.png",
        "url": "/wp-admin/post-new.php",
        "dismiss_editor": True,
        "open_inserter_patterns": True,
        "markers": [
            {"n": 1, "label": "Tab Patterns", "sel": "button[id*='patterns'], .block-editor-tabbed-sidebar__tab, .components-tab-panel__tabs-item"},
            {"n": 2, "label": "Danh sách pattern", "sel": ".block-editor-inserter__panel-content, .block-editor-block-patterns-list"},
        ],
    },
    {
        "file": "blog-04-publish.png",
        "url": "/wp-admin/post-new.php",
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Xuất bản / Publish", "sel": ".editor-post-publish-button__button, .editor-post-publish-panel__toggle, button.editor-post-publish-button"},
        ],
    },
    {
        "file": "pages-01-list.png",
        "url": "/wp-admin/edit.php?post_type=page",
        "markers": [
            {"n": 1, "label": "Menu Trang", "sel": "#menu-pages"},
            {"n": 2, "label": "Danh sách trang", "sel": "#the-list, .wp-list-table"},
        ],
    },
    {
        "file": "pages-02-edit.png",
        "url": "/wp-admin/edit.php?post_type=page",
        "click_first_row": True,
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Canvas trang", "sel": ".edit-post-visual-editor, .editor-styles-wrapper, iframe[name='editor-canvas']"},
        ],
    },
    {
        "file": "pages-03-patterns.png",
        "url": "/wp-admin/post-new.php?post_type=page",
        "dismiss_editor": True,
        "open_inserter_patterns": True,
        "markers": [
            {"n": 1, "label": "Patterns", "sel": ".block-editor-inserter__menu, .block-editor-tabbed-sidebar"},
        ],
    },
    {
        "file": "pages-04-replace.png",
        "url": "/wp-admin/edit.php?post_type=page",
        "click_first_row": True,
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Editor trang", "sel": ".interface-interface-skeleton__content, .edit-post-layout"},
        ],
    },
    {
        "file": "products-01-list.png",
        "url": "/wp-admin/edit.php?post_type=soul_product",
        "markers": [
            {"n": 1, "label": "Menu Products", "sel": "#menu-posts-soul_product, a[href*='post_type=soul_product']"},
            {"n": 2, "label": "Danh sách sản phẩm", "sel": "#the-list, .wp-list-table"},
        ],
    },
    {
        "file": "products-02-editor.png",
        "url": "/wp-admin/edit.php?post_type=soul_product",
        "click_first_row": True,
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Tiêu đề sản phẩm", "sel": "h1.editor-post-title, .editor-post-title__input, textarea.editor-post-title__input"},
            {"n": 2, "label": "Story editor", "sel": ".edit-post-visual-editor, iframe[name='editor-canvas']"},
        ],
    },
    {
        "file": "products-03-commerce.png",
        "url": "/wp-admin/edit.php?post_type=soul_product",
        "click_first_row": True,
        "dismiss_editor": True,
        "scroll_sel": "#soul_product_commerce, .soul-product-commerce, #soul-variants-editor",
        "markers": [
            {"n": 1, "label": "Metabox Commerce", "sel": "#soul_product_commerce, .soul-product-commerce"},
            {"n": 2, "label": "Biến thể", "sel": "#soul-variants-editor, .soul-variants"},
            {"n": 3, "label": "Thêm nhóm biến thể", "sel": "[data-soul-add-group], #soul-add-variant-group"},
        ],
    },
    {
        "file": "products-04-collection.png",
        "url": "/wp-admin/edit.php?post_type=soul_product",
        "click_first_row": True,
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Sidebar tài liệu", "sel": ".interface-complementary-area, .edit-post-sidebar"},
        ],
    },
    {
        "file": "spaces-01-list.png",
        "url": "/wp-admin/edit.php?post_type=soul_space",
        "markers": [
            {"n": 1, "label": "Menu Spaces", "sel": "#menu-posts-soul_space, a[href*='post_type=soul_space']"},
            {"n": 2, "label": "Danh sách", "sel": "#the-list, .wp-list-table"},
        ],
    },
    {
        "file": "spaces-02-edit.png",
        "url": "/wp-admin/edit.php?post_type=soul_space",
        "click_first_row": True,
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Editor Space", "sel": ".edit-post-visual-editor, .editor-styles-wrapper"},
        ],
    },
    {
        "file": "spaces-03-publish.png",
        "url": "/wp-admin/edit.php?post_type=soul_space",
        "click_first_row": True,
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Nút xuất bản", "sel": ".editor-post-publish-button__button, .editor-post-publish-panel__toggle, button.editor-post-publish-button"},
        ],
    },
    {
        "file": "orders-01-list.png",
        "url": "/wp-admin/edit.php?post_type=soul_order",
        "markers": [
            {"n": 1, "label": "Menu Đơn hàng", "sel": "#menu-posts-soul_order, a[href*='post_type=soul_order']"},
            {"n": 2, "label": "Cần xử lý / KPI", "sel": ".soul-order-ops-banner, .soul-order-need"},
        ],
    },
    {
        "file": "orders-02-ops.png",
        "url": "/wp-admin/edit.php?post_type=soul_order",
        "markers": [
            {"n": 1, "label": "Ô Cần xử lý", "sel": ".soul-order-need__grid, .soul-order-need"},
            {"n": 2, "label": "Bộ lọc", "sel": ".tablenav.top .alignleft.actions"},
        ],
    },
    {
        "file": "orders-03-detail.png",
        "url": "/wp-admin/edit.php?post_type=soul_order",
        "click_first_row": True,
        "markers": [
            {"n": 1, "label": "Chi tiết đơn", "sel": ".soul-order-admin, #soul_order_detail"},
            {"n": 2, "label": "Phân công", "sel": "select[name='soul_assign_store'], .soul-order-admin"},
        ],
    },
    {
        "file": "orders-04-crm.png",
        "url": "/wp-admin/edit.php?post_type=soul_order&page=soul-customers",
        "markers": [
            {"n": 1, "label": "Summary CRM", "sel": ".soul-crm-summary"},
            {"n": 2, "label": "Bảng khách", "sel": ".soul-crm-table, table.widefat"},
        ],
    },
    {
        "file": "menus-01-open.png",
        "url": "/wp-admin/nav-menus.php",
        "markers": [
            {"n": 1, "label": "Cấu trúc menu", "sel": "#menu-to-edit, .menu-edit"},
        ],
    },
    {
        "file": "menus-02-edit.png",
        "url": "/wp-admin/nav-menus.php",
        "markers": [
            {"n": 1, "label": "Thêm mục menu", "sel": "#nav-menu-meta, .postbox"},
            {"n": 2, "label": "Cây menu", "sel": "#menu-to-edit"},
        ],
    },
    {
        "file": "menus-03-nest.png",
        "url": "/wp-admin/nav-menus.php",
        "markers": [
            {"n": 1, "label": "Kéo thả mục con", "sel": "#menu-to-edit .menu-item"},
        ],
    },
    {
        "file": "languages-01-flags.png",
        "url": "/wp-admin/edit.php?post_type=page",
        "markers": [
            {"n": 1, "label": "Cột ngôn ngữ", "sel": ".column-language, th#language, .wp-list-table"},
        ],
    },
    {
        "file": "languages-02-translate.png",
        "url": "/wp-admin/edit.php?post_type=page",
        "click_first_row": True,
        "dismiss_editor": True,
        "markers": [
            {"n": 1, "label": "Metabox ngôn ngữ", "sel": "#ml_box, .pll-translation, #postbox-container-1"},
        ],
    },
    {
        "file": "languages-03-front.png",
        "url": "/",
        "front": True,
        "markers": [
            {"n": 1, "label": "Switcher VI|EN", "sel": ".l-lang, .lang-switch, a[hreflang], .pll-parent-menu-item"},
        ],
    },
    {
        "file": "settings-01-hub.png",
        "url": "/wp-admin/admin.php?page=soul-settings",
        "markers": [
            {"n": 1, "label": "SOUL Settings", "sel": "#adminmenu a[href*='soul-settings']"},
            {"n": 2, "label": "Tabs Contact/Commerce", "sel": ".nav-tab-wrapper, .soul-settings-tabs, h1"},
        ],
    },
    {
        "file": "settings-02-contact.png",
        "url": "/wp-admin/admin.php?page=soul-settings",
        "markers": [
            {"n": 1, "label": "Form Contact", "sel": "form, .form-table"},
        ],
    },
    {
        "file": "settings-03-commerce.png",
        "url": "/wp-admin/admin.php?page=soul-settings-commerce",
        "markers": [
            {"n": 1, "label": "Commerce settings", "sel": ".form-table, form"},
        ],
    },
    {
        "file": "settings-04-security.png",
        "url": "/wp-admin/admin.php?page=soul-settings-security",
        "markers": [
            {"n": 1, "label": "Security / reCAPTCHA", "sel": ".form-table, form"},
        ],
    },
]


def login(page) -> None:
    page.goto(f"{BASE}/wp-login.php", wait_until="domcontentloaded")
    page.fill("#user_login", USER)
    page.fill("#user_pass", PASS)
    page.click("#wp-submit")
    page.wait_for_load_state("networkidle")


def dismiss_editor(page) -> None:
    page.wait_for_timeout(800)
    for _ in range(3):
        page.keyboard.press("Escape")
        page.wait_for_timeout(200)
    for sel in [
        "button[aria-label='Close']",
        ".components-modal__header button",
        ".edit-post-welcome-guide button",
        "button:has-text('Close')",
        "button:has-text('Đóng')",
        "button:has-text('Skip')",
    ]:
        try:
            loc = page.locator(sel).first
            if loc.is_visible(timeout=400):
                loc.click(timeout=500)
                page.wait_for_timeout(200)
        except Exception:
            pass


def open_inserter_patterns(page) -> None:
    for sel in [
        "button.editor-document-tools__inserter-toggle",
        ".edit-post-header-toolbar__inserter-toggle",
        "button[aria-label='Block Inserter']",
        "button[aria-label='Trình chèn khối']",
    ]:
        try:
            loc = page.locator(sel).first
            if loc.is_visible(timeout=800):
                loc.click()
                page.wait_for_timeout(500)
                break
        except Exception:
            pass
    for sel in [
        "button:has-text('Patterns')",
        "button:has-text('Mẫu')",
        "[id*='tab-panel'] button >> nth=1",
    ]:
        try:
            loc = page.locator(sel).first
            if loc.is_visible(timeout=800):
                loc.click()
                page.wait_for_timeout(400)
                break
        except Exception:
            pass


def click_first_row(page) -> None:
    try:
        link = page.locator("#the-list .row-title, #the-list a.row-title").first
        if link.is_visible(timeout=2000):
            link.click()
            page.wait_for_load_state("domcontentloaded")
            page.wait_for_timeout(600)
    except Exception:
        pass


def measure(page, selector: str) -> tuple[float, float] | None:
    for part in selector.split(","):
        part = part.strip()
        try:
            loc = page.locator(part).first
            if not loc.is_visible(timeout=600):
                continue
            box = loc.bounding_box()
            if not box:
                continue
            vw = VIEWPORT["width"]
            vh = VIEWPORT["height"]
            cx = (box["x"] + box["width"] / 2) / vw * 100
            cy = (box["y"] + box["height"] / 2) / vh * 100
            return (max(2.0, min(98.0, cy)), max(2.0, min(98.0, cx)))
        except Exception:
            continue
    return None


def bake(src: Path, dst: Path, points: list[tuple[int, float, float]]) -> None:
    im = Image.open(src).convert("RGBA")
    draw = ImageDraw.Draw(im)
    w, h = im.size
    try:
        font = ImageFont.truetype("/System/Library/Fonts/Supplemental/Arial Bold.ttf", 22)
    except Exception:
        font = ImageFont.load_default()
    for n, top_pct, left_pct in points:
        x = int(w * left_pct / 100)
        y = int(h * top_pct / 100)
        r = 16
        draw.ellipse((x - r, y - r, x + r, y + r), fill=(30, 31, 34, 255), outline=(255, 255, 255, 255), width=2)
        text = str(n)
        bbox = draw.textbbox((0, 0), text, font=font)
        tw, th = bbox[2] - bbox[0], bbox[3] - bbox[1]
        draw.text((x - tw / 2, y - th / 2 - 1), text, fill=(255, 211, 91, 255), font=font)
    dst.parent.mkdir(parents=True, exist_ok=True)
    im.convert("RGB").save(dst, "PNG", optimize=True)


def main() -> None:
    RAW.mkdir(parents=True, exist_ok=True)
    SHOTS.mkdir(parents=True, exist_ok=True)
    legends: dict = {}
    hotspots: dict = {}

    with sync_playwright() as p:
        # Use system Chrome (Playwright chromium pack optional).
        browser = p.chromium.launch(channel="chrome", headless=True)
        context = browser.new_context(viewport=VIEWPORT)
        page = context.new_page()
        login(page)

        for spec in SHOTS_SPEC:
            fname = spec["file"]
            print(f"→ {fname}")
            try:
                if spec.get("front"):
                    page.goto(BASE + spec["url"], wait_until="domcontentloaded")
                else:
                    page.goto(BASE + spec["url"], wait_until="domcontentloaded")
                page.wait_for_timeout(700)
                if spec.get("click_first_row"):
                    click_first_row(page)
                if spec.get("dismiss_editor"):
                    dismiss_editor(page)
                if spec.get("open_inserter_patterns"):
                    open_inserter_patterns(page)
                if spec.get("scroll_sel"):
                    try:
                        page.locator(spec["scroll_sel"].split(",")[0].strip()).first.scroll_into_view_if_needed(timeout=1500)
                        page.wait_for_timeout(400)
                    except Exception:
                        pass

                raw_path = RAW / fname
                page.screenshot(path=str(raw_path), full_page=False)

                points: list[tuple[int, float, float]] = []
                legend_rows = []
                for m in spec.get("markers", []):
                    pos = measure(page, m["sel"])
                    if not pos:
                        # fallback staggered positions
                        pos = (15.0 + 12.0 * (m["n"] - 1), 8.0)
                    top, left = pos
                    points.append((m["n"], top, left))
                    legend_rows.append({"n": m["n"], "label": m["label"], "top": round(top, 2), "left": round(left, 2)})

                bake(raw_path, SHOTS / fname, points)
                legends[fname] = [{"n": r["n"], "label": r["label"]} for r in legend_rows]
                hotspots[fname] = []
            except Exception as e:
                print(f"  ! fail {fname}: {e}", file=sys.stderr)
                # keep pending — no file or leave previous

        browser.close()

    LEGENDS.write_text(json.dumps(legends, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    HOTSPOTS.write_text(json.dumps(hotspots, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"Done. Shots: {len(list(SHOTS.glob('*.png')))} · legends keys: {len(legends)}")


if __name__ == "__main__":
    main()
