<?php
/**
 * Chương: SOUL Settings (Admin)
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'SOUL Settings', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'Chỉ Admin (manage_options). Hub Contact · Commerce · Security — hotline, ngân hàng, phí ship tham chiếu, email xác nhận đơn, ngưỡng CRM, reCAPTCHA.', 'soul' ); ?></p>

<?php
soul_guide_toc(
	[
		[ 'id' => 'set-open', 'label' => '1. Mở SOUL Settings' ],
		[ 'id' => 'set-contact', 'label' => '2. Contact' ],
		[ 'id' => 'set-commerce', 'label' => '3. Commerce' ],
		[ 'id' => 'set-security', 'label' => '4. Security' ],
	]
);
soul_guide_open( admin_url( 'admin.php?page=soul-settings' ) );

soul_guide_step(
	'set-open',
	'1. Mở SOUL Settings',
	'',
	[
		'Menu trái → <strong>SOUL Settings</strong>.',
		'Dùng tab Contact / Commerce / Security phía trên.',
	],
	'Hub cài đặt đã mở.',
	'',
	'settings-01-hub.png',
	[]
);

soul_guide_step(
	'set-contact',
	'2. Contact',
	'',
	[
		'Sửa hotline, email liên hệ dùng cho checkout / footer.',
		'Lưu cài đặt.',
	],
	'Thông tin liên hệ front đã cập nhật.',
	'',
	'settings-02-contact.png',
	[]
);

soul_guide_step(
	'set-commerce',
	'3. Commerce',
	'',
	[
		'Bật/tắt method giao hàng & thanh toán hiển thị checkout.',
		'Điền ngân hàng, phí ship tham chiếu, mã giảm giá.',
		'Toggle email xác nhận khách / email khi đổi trạng thái đơn.',
		'Chỉnh ngưỡng CRM LTV (Silver/Gold) và ngày at_risk / dormant.',
		'Lưu.',
	],
	'Checkout và phân loại CRM dùng cấu hình mới.',
	'',
	'settings-03-commerce.png',
	[]
);

soul_guide_step(
	'set-security',
	'4. Security',
	'',
	[
		'Mở tab Security.',
		'Cấu hình reCAPTCHA nếu dùng form (site/secret key).',
		'Lưu; thử gửi form trên front.',
	],
	'Form được bảo vệ theo cấu hình.',
	'',
	'settings-04-security.png',
	[]
);


soul_guide_step(
	'set-mkt',
	'5. Marketing popup',
	'',
	[
		'Tab <strong>Marketing</strong>: bật popup, dán ID/URL ảnh, link đích, lịch bắt đầu–kết thúc, tần suất (session / N ngày / always).',
		'Front hiện modal theo rule; đóng sẽ nhớ dismiss theo tần suất.',
	],
	'Marketing tự chạy popup không cần dev.',
	'',
	'',
	[]
);

soul_guide_step(
	'set-faq-11dec',
	'6. FAQ — mã giảm giá, ship, liên hệ checkout',
	'',
	[
		'Mã giảm giá: Commerce → ô promo dạng <code>SOUL10:0.1</code> (mã:tỷ lệ). Khách nhập ở bước checkout (Tóm tắt đơn).',
		'Phương thức giao hàng: bật <strong>shipping methods</strong> trong Commerce → checkout hiện Tiêu chuẩn / Nhanh / Pickup / International (Discussion & Confirm by email). 3 phương án đầu ghi rõ áp dụng trong lãnh thổ VN. Không COD trên front.',
		'Hotline/email checkout: tab Contact (và có thể override trong Commerce). Đồng bộ footer/form khi dùng cùng settings.',
		'Hóa đơn VAT: checkout đã có Địa chỉ công ty, Tên người mua (optional), Email HĐ, Ghi chú HĐ + note 48H.',
	],
	'Ops biết chỗ cấu hình mà không rebuild.',
	'',
	'',
	[]
);
