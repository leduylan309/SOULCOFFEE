<?php
/**
 * Chương: Ngôn ngữ (Polylang)
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Ngôn ngữ (Polylang)', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'VI không prefix URL; EN dùng /en/. Dịch page, post, soul_product, soul_space, collection, menu. Không dịch soul_order.', 'soul' ); ?></p>

<?php
soul_guide_toc(
	[
		[ 'id' => 'lang-switch', 'label' => '1. Xem ngôn ngữ trong admin' ],
		[ 'id' => 'lang-translate', 'label' => '2. Tạo / sửa bản dịch' ],
		[ 'id' => 'lang-front', 'label' => '3. Kiểm tra switcher front' ],
	]
);
soul_guide_open( admin_url( 'edit.php?post_type=page' ) );

soul_guide_step(
	'lang-switch',
	'1. Xem ngôn ngữ trong admin',
	'',
	[
		'Mở list Pages / Products — cột ngôn ngữ Polylang (cờ / mã VI·EN).',
		'Hoặc mở Languages trong menu Polylang nếu cần cấu hình (Admin).',
	],
	'Bạn nhận ra bản VI và EN của cùng nội dung.',
	'',
	'languages-01-flags.png',
	[]
);

soul_guide_step(
	'lang-translate',
	'2. Tạo / sửa bản dịch',
	'',
	[
		'Mở bản VI → trong metabox ngôn ngữ bấm dấu + / bút cạnh EN.',
		'Dịch tiêu đề và nội dung pattern; giữ cấu trúc block tương đương.',
		'Với sản phẩm: dịch story + kiểm tra Commerce meta trên từng bản nếu cần.',
		'Không cố gắng dịch Đơn hàng.',
	],
	'Bản EN liên kết đúng với bản VI.',
	'',
	'languages-02-translate.png',
	[]
);

soul_guide_step(
	'lang-front',
	'3. Kiểm tra switcher front',
	'',
	[
		'Mở trang front VI → bấm VI|EN trên header.',
		'URL EN phải có /en/ (trừ khi cấu hình khác).',
		'Xác nhận hreflang / nội dung đúng ngôn ngữ.',
	],
	'Khách đổi ngôn ngữ mượt, nội dung khớp.',
	'',
	'languages-03-front.png',
	[]
);


soul_guide_step(
	'lang-faq-11dec',
	'4. FAQ feedback — sửa EN riêng',
	'',
	[
		'Có: mỗi page/product/space/collection có bản VI và EN riêng. Mở bản EN (cờ Polylang) để sửa chữ/ảnh độc lập.',
		'Hub Spaces: sửa Page hub (Title + Excerpt + meta Eyebrow) — bản EN qua Polylang + trên page đó.',
		'Hub Blog: sửa Page được gán <strong>Posts page</strong> (VI) và bản EN tương ứng — Title/Excerpt/Eyebrow hiển thị trên listing.',
		'Chuỗi chrome / Shop nav: một phần lấy từ theme (soul_t); có thể tinh chỉnh thêm trong Polylang String translations.',
		'Bấm + thêm ngôn ngữ sẽ copy nội dung nguồn vào Auto Draft (theme prefill) — không còn trang trắng.',
	],
	'Team tự sửa EN trong admin không cần dev.',
	'',
	'',
	[]
);
