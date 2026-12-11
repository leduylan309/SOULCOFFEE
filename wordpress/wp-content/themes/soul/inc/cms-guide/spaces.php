<?php
/**
 * Chương: Spaces
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Spaces (Cửa hàng)', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'Mỗi không gian / cửa hàng là một soul_space. Nội dung hub và trang chi nhánh dùng pattern spaces-*.', 'soul' ); ?></p>

<?php
soul_guide_toc(
	[
		[ 'id' => 'space-list', 'label' => '1. Mở Spaces' ],
		[ 'id' => 'space-edit', 'label' => '2. Sửa thông tin & nội dung' ],
		[ 'id' => 'space-publish', 'label' => '3. Xuất bản' ],
	]
);
soul_guide_open( admin_url( 'edit.php?post_type=soul_space' ) );

soul_guide_step(
	'space-list',
	'1. Mở Spaces',
	'',
	[
		'Menu trái → CPT Spaces / Cửa hàng.',
		'Chọn chi nhánh cần sửa.',
	],
	'Danh sách spaces đã mở.',
	'',
	'spaces-01-list.png',
	[]
);

soul_guide_step(
	'space-edit',
	'2. Sửa thông tin & nội dung',
	'',
	[
		'Cập nhật tiêu đề và meta địa chỉ (nếu có field trong editor).',
		'Dùng pattern spaces-br-* / spaces-hub-* cho layout.',
		'Thay ảnh gallery bằng Replace.',
	],
	'Nội dung chi nhánh khớp brand.',
	'',
	'spaces-02-edit.png',
	[]
);

soul_guide_step(
	'space-publish',
	'3. Xuất bản',
	'',
	[
		'Xem trước trang space trên front.',
		'Cập nhật / Xuất bản.',
		'Kiểm tra trang hub Spaces còn liệt kê đúng.',
	],
	'Space đã live trên front.',
	'',
	'spaces-03-publish.png',
	[]
);


soul_guide_step(
	'space-hub-11dec',
	'4. Hub danh sách Spaces (tiêu đề / intro EN)',
	'',
	[
		'Chi nhánh: sửa từng soul_space như bước trên.',
		'Hub listing: mở Page hub Spaces (Title + Excerpt). Bản EN: mở bản dịch Polylang của page đó.',
		'Sidebar <strong>Soul hub labels</strong>: sửa Eyebrow (nhãn nhỏ).',
		'Archive Spaces đọc Title/Excerpt/Eyebrow theo ngôn ngữ hiện tại.',
	],
	'Sửa được tiêu đề/intro hub VI+EN.',
	'',
	'',
	[]
);
