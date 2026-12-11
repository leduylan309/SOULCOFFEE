<?php
/**
 * Chương: Tổng quan
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Tổng quan', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'Hướng dẫn Soul giúp Editor / Admin chỉnh nội dung website mà không cần đụng code. Các bước viết bằng tiếng Việt; ảnh chụp màn hình theo locale WordPress local.', 'soul' ); ?></p>

<div class="soul-guide__note">
	<?php esc_html_e( 'Website Soul dùng Gutenberg + Patterns (không WooCommerce). Đơn hàng là CPT riêng trong admin. Ngôn ngữ: Polylang VI (mặc định) / EN (/en/).', 'soul' ); ?>
</div>

<ul class="soul-guide__safety">
	<li><?php esc_html_e( 'Luôn lưu Nháp → Xem trước → mới Xuất bản.', 'soul' ); ?></li>
	<li><?php esc_html_e( 'Đổi ảnh bằng nút Replace / Thay thế — không dán HTML tùy chỉnh.', 'soul' ); ?></li>
	<li><?php esc_html_e( 'Không sửa Custom HTML cho copy marketing; dùng block lõi (heading, paragraph, image, buttons…).', 'soul' ); ?></li>
	<li><?php esc_html_e( 'Đơn hàng không dịch qua Polylang — chỉ quản lý trong Đơn hàng / CRM.', 'soul' ); ?></li>
</ul>

<?php
soul_guide_toc(
	[
		[ 'id' => 'ov-who', 'label' => '1. Ai dùng hướng dẫn này' ],
		[ 'id' => 'ov-nav', 'label' => '2. Điều hướng các chương' ],
		[ 'id' => 'ov-safety', 'label' => '3. Quy trình an toàn khi xuất bản' ],
	]
);
soul_guide_open( admin_url( 'admin.php?page=soul-guide' ), __( 'Ở lại Tổng quan', 'soul' ) );

soul_guide_step(
	'ov-who',
	'1. Ai dùng hướng dẫn này',
	'',
	[
		'Editor: bài viết, trang, sản phẩm, spaces, xem đơn / CRM.',
		'Admin: thêm SOUL Settings (Contact, Commerce, Security) và Menu theme.',
		'Dùng menu trái <strong>Hướng dẫn Soul</strong> hoặc các viên chương phía trên.',
	],
	'Bạn biết đúng quyền và nơi mở hướng dẫn.',
	'',
	'overview-01-menu.png',
	[]
);

soul_guide_step(
	'ov-nav',
	'2. Điều hướng các chương',
	'',
	[
		'Chọn viên chương (Bài viết, Sản phẩm, Đơn hàng…) trên thanh pill.',
		'Mỗi chương có mục lục trong trang và nút <strong>Mở màn hình này</strong> tới admin thật.',
		'Ảnh có số tròn tương ứng chú thích bên dưới.',
	],
	'Bạn chuyển được giữa các chương và mở đúng màn hình thao tác.',
	'',
	'overview-02-pills.png',
	[]
);

soul_guide_step(
	'ov-safety',
	'3. Quy trình an toàn khi xuất bản',
	'',
	[
		'Sửa nội dung trên bản nháp hoặc bản đã xuất bản nhưng luôn <strong>Xem trước</strong> trước.',
		'Kiểm tra mobile/desktop nếu thay hero hoặc layout lớn.',
		'Với bản dịch EN: chỉnh bản VI trước, rồi mở bản dịch Polylang tương ứng.',
	],
	'Thay đổi đã được kiểm tra trước khi khách thấy trên front.',
	'',
	'overview-03-preview.png',
	[]
);
