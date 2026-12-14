<?php
/**
 * Chương: Đơn hàng & CRM
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Đơn hàng & CRM', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'Đơn web lưu CPT soul_order. List có Cần xử lý, KPI, COD, phân công cửa hàng / người xử lý. CRM khách gom theo email (tự phân hạng LTV / tag).', 'soul' ); ?></p>

<?php
soul_guide_toc(
	[
		[ 'id' => 'ord-list', 'label' => '1. Mở danh sách đơn' ],
		[ 'id' => 'ord-ops', 'label' => '2. Dùng Cần xử lý & bộ lọc' ],
		[ 'id' => 'ord-detail', 'label' => '3. Chi tiết đơn & phân công' ],
		[ 'id' => 'ord-crm', 'label' => '4. CRM khách hàng' ],
	]
);
soul_guide_open( admin_url( 'edit.php?post_type=soul_order' ) );

soul_guide_step(
	'ord-list',
	'1. Mở danh sách đơn',
	'',
	[
		'Menu trái → <strong>Đơn hàng</strong>.',
		'Xem cột mã đơn, khách, PTTT, trạng thái, thu tiền, COD, xử lý.',
	],
	'Danh sách đơn đã mở với thống kê phía trên.',
	'',
	'orders-01-list.png',
	[]
);

soul_guide_step(
	'ord-ops',
	'2. Dùng Cần xử lý & bộ lọc',
	'',
	[
		'Click ô <strong>Cần xử lý</strong> (Chưa TT, Chưa giao, COD chưa thu…).',
		'Hoặc dùng dropdown filter trạng thái / PTTT / cửa hàng / người xử lý.',
		'Xuất CSV nếu cần báo cáo theo filter hiện tại.',
	],
	'Danh sách thu hẹp đúng hàng đợi cần làm.',
	'',
	'orders-02-ops.png',
	[]
);

soul_guide_step(
	'ord-detail',
	'3. Chi tiết đơn & phân công',
	'',
	[
		'Mở một mã đơn.',
		'Đổi trạng thái đơn / thu tiền / COD; tick Đã xác thực liên hệ nếu đã gọi.',
		'Chọn <strong>Cửa hàng xử lý</strong> và <strong>Người xử lý</strong>; thêm ghi chú nội bộ / paperwork nếu cần.',
		'Xem sidebar CRM (hạng LTV, vòng đời, tags) → link sang hồ sơ khách.',
	],
	'Đơn đã cập nhật trạng thái và phân công.',
	'',
	'orders-03-detail.png',
	[]
);

soul_guide_step(
	'ord-crm',
	'4. CRM khách hàng',
	'',
	[
		'Đơn hàng → submenu <strong>Khách hàng</strong>. Lọc hạng LTV / vòng đời / tag / tỉnh / đang nợ; xuất CSV.',
		'Chi tiết khách: <strong>sửa liên hệ</strong>, <strong>tags thủ công</strong> (thêm/bỏ tick), <strong>ghi chú nội bộ</strong>.',
		'<strong>Tài khoản khách (CRM)</strong>: tạo / đặt mật khẩu / gửi recover / vô hiệu — <em>không</em> dùng Users WordPress (`wp_users`).',
		'Signals (Đang nợ, COD…) vẫn tự động từ đơn. Settings → Security → reCAPTCHA: bật từng method auth_* khi production.',
	],
	'CRM đủ sửa hồ sơ + quản lý đăng nhập khách tách khỏi WP Users.',
	'',
	'orders-04-crm.png',
	[]
);


soul_guide_step(
	'ord-faq-11dec',
	'5. FAQ — thanh toán, ship, demo đơn',
	'',
	[
		'Khách đặt trên web → đơn mới với <strong>Chưa thanh toán</strong>. Không có cổng VNPay/MoMo thật; ví chỉ là lựa chọn hiển thị.',
		'Admin xác nhận chuyển khoản thủ công → đổi Payment status sang Đã thanh toán; cập nhật trạng thái giao / COD nếu thu hộ (COD là thao tác nội bộ, không hiện cho khách chọn trên checkout).',
		'Phân hạng Bronze/Silver/Gold = CRM theo LTV đơn hàng (ngưỡng trong Commerce). Hệ thống tự gắn khi có đơn; không phải membership điểm thưởng front.',
		'Demo Sale: tạo đơn test trên front → mở Đơn hàng → đánh dấu đã TT → đổi trạng thái xử lý / giao → xem CRM khách.',
	],
	'Sale hiểu flow đặt → xác nhận TT → giao.',
	'',
	'',
	[]
);
