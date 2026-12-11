<?php
/**
 * Chương: Trang & Patterns
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Trang & Patterns', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'Các trang marketing (Home, Our Story, New Crop…) được dựng bằng pattern Gutenberg. Admin chỉ sửa copy/ảnh trong block — không mở Custom HTML.', 'soul' ); ?></p>
<?php
soul_guide_toc(
	[
		[ 'id' => 'pages-list', 'label' => '1. Mở Pages' ],
		[ 'id' => 'pages-edit', 'label' => '2. Sửa một trang' ],
		[ 'id' => 'pages-pattern', 'label' => '3. Thêm / thay pattern' ],
		[ 'id' => 'pages-image', 'label' => '4. Thay ảnh trong block' ],
	]
);
soul_guide_open( admin_url( 'edit.php?post_type=page' ) );

soul_guide_step(
	'pages-list',
	'1. Mở Pages',
	'',
	[
		'Menu trái → <strong>Trang</strong>.',
		'Tìm trang cần sửa (Home, Our Story, Coffee Solutions…).',
	],
	'Danh sách trang đã mở.',
	'',
	'pages-01-list.png',
	[]
);

soul_guide_step(
	'pages-edit',
	'2. Sửa một trang',
	'',
	[
		'Bấm tên trang hoặc <strong>Sửa</strong>.',
		'Cuộn qua các section pattern đã gắn sẵn.',
		'Sửa heading / đoạn văn trực tiếp trên block.',
	],
	'Editor trang mở, nội dung pattern hiện đủ.',
	'',
	'pages-02-edit.png',
	[]
);

soul_guide_step(
	'pages-pattern',
	'3. Thêm / thay pattern',
	'',
	[
		'Mở Inserter <strong>+</strong> → tab <strong>Patterns</strong>.',
		'Chọn pattern Soul đúng trang (home-*, story-*, newcrop-*, spaces-*, help-*).',
		'Chèn vào vị trí cần; tránh xóa cả group bọc layout trừ khi chắc chắn.',
	],
	'Section mới đã vào đúng cấu trúc trang.',
	'',
	'pages-03-patterns.png',
	[]
);

soul_guide_step(
	'pages-image',
	'4. Thay ảnh trong block',
	'',
	[
		'Chọn block Image.',
		'Bấm <strong>Replace</strong> / Thay thế → chọn từ Media Library hoặc tải lên.',
		'Giữ tỷ lệ gần SoT; không kéo mép làm méo layout.',
	],
	'Ảnh mới khớp khung, layout không vỡ.',
	'',
	'pages-04-replace.png',
	[]
);
