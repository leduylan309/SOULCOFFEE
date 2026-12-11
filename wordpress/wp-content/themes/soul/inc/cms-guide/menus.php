<?php
/**
 * Chương: Menu
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Menu điều hướng', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'Primary nav dùng Appearance → Menus với object links (Page, Products archive, Spaces, Collections). Nest dưới Sản phẩm cho dropdown / mega.', 'soul' ); ?></p>
<?php
soul_guide_toc(
	[
		[ 'id' => 'menu-open', 'label' => '1. Mở Menus' ],
		[ 'id' => 'menu-edit', 'label' => '2. Thêm / sắp xếp mục' ],
		[ 'id' => 'menu-nest', 'label' => '3. Nest dropdown Sản phẩm' ],
	]
);
soul_guide_open( admin_url( 'nav-menus.php' ) );

soul_guide_step(
	'menu-open',
	'1. Mở Menus',
	'',
	[
		'Menu trái → <strong>Giao diện</strong> → <strong>Menu</strong>.',
		'Chọn menu Primary (hoặc menu theo ngôn ngữ Polylang).',
	],
	'Màn chỉnh menu đã mở.',
	'',
	'menus-01-open.png',
	[]
);

soul_guide_step(
	'menu-edit',
	'2. Thêm / sắp xếp mục',
	'',
	[
		'Thêm Page / CPT archive / Collection từ cột trái — ưu tiên object link, hạn chế Custom Link trừ hash (#shipping…).',
		'Kéo thả thứ tự.',
		'Gán vị trí theme (Primary) rồi Lưu menu.',
	],
	'Menu front cập nhật đúng liên kết.',
	'',
	'menus-02-edit.png',
	[]
);

soul_guide_step(
	'menu-nest',
	'3. Nest dropdown Sản phẩm',
	'',
	[
		'Kéo Cà phê rang / Nhân xanh / Tất cả sản phẩm… thành mục con dưới <strong>Sản phẩm</strong>.',
		'Lưu menu.',
		'Kiểm tra front: desktop mega / dropdown theo children.',
	],
	'UI nav đi theo cấu trúc Menu đã nest.',
	'',
	'menus-03-nest.png',
	[]
);
