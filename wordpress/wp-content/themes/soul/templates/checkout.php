<?php
/**
 * Template Name: Checkout
 * SoT: html/Checkout.dc.html — cart / checkout / thank-you (hash steps).
 *
 * @package Soul
 */
get_header();

$shop     = get_post_type_archive_link('soul_product') ?: home_url('/products/');
$soulful  = get_term_by('slug', 'soulful-flavours', 'soul_collection');
$soulful_u = ($soulful && ! is_wp_error(get_term_link($soulful))) ? get_term_link($soulful) : $shop;
$help     = home_url('/help/');
$account  = home_url('/account/');
$elephant = soul_logo_uri('soul-elephant-ink.svg');
$ck       = function_exists('soul_checkout_settings') ? soul_checkout_settings() : [
	'shipping_methods' => false,
	'payment_methods'  => false,
	'hotline'          => function_exists('soul_contact') ? soul_contact('hotline_checkout') : '0969 648 148',
	'email'            => function_exists('soul_contact') ? soul_contact('email_contact') : 'contact@soulcoffee.vn',
	'pickup_stores'    => function_exists('soul_checkout_default_pickup_stores') ? soul_checkout_default_pickup_stores() : [],
];
$ship_on  = ! empty($ck['shipping_methods']);
$pay_on   = ! empty($ck['payment_methods']);
$hotline  = (string) ($ck['hotline'] ?? '0969 648 148');
$ck_email = (string) ($ck['email'] ?? 'contact@soulcoffee.vn');
$pickup   = is_array($ck['pickup_stores'] ?? null) ? $ck['pickup_stores'] : [];
?>
<div class="s-ck" data-page="checkout" data-ck-root
	data-ship-methods="<?php echo $ship_on ? '1' : '0'; ?>"
	data-pay-methods="<?php echo $pay_on ? '1' : '0'; ?>"
	data-hotline="<?php echo esc_attr($hotline); ?>"
	data-ck-email="<?php echo esc_attr($ck_email); ?>">
	<section class="s-ck-hero" id="top" aria-labelledby="ck-h" data-screen-label="01 Giỏ hàng · Tiêu đề">
		<nav class="s-ck-crumb" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Breadcrumb','en'=>'Breadcrumb'])); ?>">
			<a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(soul_t(['vi'=>'Trang chủ','en'=>'Home'])); ?></a>
			<span class="s-ck-crumb__sep" aria-hidden="true">/</span>
			<a href="<?php echo esc_url($shop); ?>"><?php echo esc_html(soul_t(['vi'=>'Sản phẩm','en'=>'Shop'])); ?></a>
			<span class="s-ck-crumb__sep" aria-hidden="true">/</span>
			<span class="s-ck-crumb__cur" data-ck-crumb><?php echo esc_html(soul_t(['vi'=>'Giỏ hàng','en'=>'Cart'])); ?></span>
		</nav>
		<div class="s-ck-hero__row">
			<h1 class="s-ck-hero__title" id="ck-h" data-ck-title><?php echo esc_html(soul_t(['vi'=>'Giỏ hàng','en'=>'Cart'])); ?></h1>
			<ol class="s-ck-steps" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Tiến trình đặt hàng','en'=>'Order progress'])); ?>" data-ck-steps>
				<li class="s-ck-steps__item is-current" data-step="0" aria-current="step">
					<span class="s-ck-steps__n" data-step-n>1</span><?php echo esc_html(soul_t(['vi'=>'Giỏ hàng','en'=>'Cart'])); ?>
				</li>
				<li class="s-ck-steps__item" data-step="1">
					<span class="s-ck-steps__n" data-step-n>2</span><?php echo esc_html(soul_t(['vi'=>'Thanh toán','en'=>'Checkout'])); ?>
				</li>
				<li class="s-ck-steps__item" data-step="2">
					<span class="s-ck-steps__n" data-step-n>3</span><?php echo esc_html(soul_t(['vi'=>'Hoàn tất','en'=>'Done'])); ?>
				</li>
			</ol>
		</div>
	</section>

	<!-- CART -->
	<section class="s-ck-empty" data-ck-view="cart-empty" data-screen-label="02 Giỏ hàng · Trống" hidden>
		<div class="s-ck-empty__box">
			<img src="<?php echo esc_url($elephant); ?>" alt="" width="56" height="56">
			<p class="s-ck-empty__title"><?php echo esc_html(soul_t(['vi'=>'Giỏ hàng của bạn đang trống','en'=>'Your cart is empty'])); ?></p>
			<p class="s-ck-empty__body"><?php echo esc_html(soul_t(['vi'=>'Bắt đầu với bộ sưu tập Soulful 2026 hoặc những dòng Fine Robusta quen thuộc.','en'=>'Start with Soulful 2026 or familiar Fine Robusta lines.'])); ?></p>
			<div class="s-ck-empty__actions">
				<a class="s-ck-btn s-ck-btn--primary" href="<?php echo esc_url($shop); ?>"><?php echo esc_html(soul_t(['vi'=>'Khám phá sản phẩm','en'=>'Explore products'])); ?> ↗</a>
				<a class="s-ck-btn s-ck-btn--outline" href="<?php echo esc_url($soulful_u); ?>">Soulful 2026</a>
			</div>
		</div>
	</section>

	<section class="s-ck-cart" data-ck-view="cart" data-screen-label="02 Giỏ hàng · Sản phẩm" hidden>
		<div class="s-ck-cart__main">
			<div class="s-ck-cart__bar">
				<span data-ck-count-label>0 <?php echo esc_html(soul_t(['vi'=>'sản phẩm','en'=>'products'])); ?></span>
				<button type="button" class="s-ck-link" data-ck-clear><?php echo esc_html(soul_t(['vi'=>'Xóa giỏ hàng','en'=>'Clear cart'])); ?></button>
			</div>
			<ul class="s-ck-lines" data-ck-lines></ul>
			<a class="s-ck-back" href="<?php echo esc_url($shop); ?>">← <?php echo esc_html(soul_t(['vi'=>'Tiếp tục mua sắm','en'=>'Continue shopping'])); ?></a>
		</div>
		<aside class="s-ck-aside" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Tóm tắt đơn hàng','en'=>'Order summary'])); ?>">
			<div class="s-ck-aside__eye"><?php echo esc_html(soul_t(['vi'=>'Tóm tắt đơn hàng','en'=>'Order summary'])); ?></div>
			<div class="s-ck-aside__free">
				<div class="s-ck-aside__free-msg" data-ck-free-msg></div>
				<div class="s-ck-aside__free-track" aria-hidden="true"><div class="s-ck-aside__free-bar" data-ck-free-bar></div></div>
			</div>
			<dl class="s-ck-aside__dl">
				<div><dt><?php echo esc_html(soul_t(['vi'=>'Tạm tính','en'=>'Subtotal'])); ?></dt><dd data-ck-subtotal>0₫</dd></div>
				<div><dt><?php echo esc_html(soul_t(['vi'=>'Giao hàng','en'=>'Shipping'])); ?></dt><dd data-ck-cart-ship><?php echo $ship_on ? esc_html(soul_t(['vi'=>'Tính ở bước sau','en'=>'Calculated next step'])) : esc_html(soul_t(['vi'=>'Soul liên hệ xác nhận','en'=>'Soul will confirm'])); ?></dd></div>
			</dl>
			<div class="s-ck-aside__total">
				<span><?php echo esc_html(soul_t(['vi'=>'Tổng tạm tính','en'=>'Subtotal total'])); ?></span>
				<strong data-ck-est>0₫</strong>
			</div>
			<a class="s-ck-btn s-ck-btn--primary s-ck-btn--block" href="#checkout" data-ck-go-checkout><?php echo esc_html(soul_t(['vi'=>'Tiến hành thanh toán','en'=>'Proceed to checkout'])); ?> →</a>
			<ul class="s-ck-assure">
				<li><span aria-hidden="true">—</span><?php echo esc_html(soul_t(['vi'=>'Rang mới mỗi tuần tại Buôn Ma Thuột','en'=>'Freshly roasted weekly in Buon Ma Thuot'])); ?></li>
				<li><span aria-hidden="true">—</span><?php echo esc_html(soul_t(['vi'=>'Đổi trả trong 7 ngày nếu sản phẩm lỗi','en'=>'Returns within 7 days for defective products'])); ?></li>
				<li><span aria-hidden="true">—</span><?php
					echo esc_html(
						sprintf(
							/* translators: 1: hotline, 2: email */
							soul_t(['vi'=>'Hỗ trợ: %1$s · %2$s','en'=>'Hỗ trợ: %1$s · %2$s']),
							$hotline,
							$ck_email
						)
					);
				?></li>
			</ul>
		</aside>
	</section>

	<!-- CHECKOUT FORM -->
	<section class="s-ck-pay" data-ck-view="checkout" data-screen-label="02 Thanh toán · Biểu mẫu" hidden>
		<form id="soul-checkout-form" class="s-ck-form" novalidate>
			<div class="s-ck-banner">
				<span><?php echo esc_html(soul_t(['vi'=>'Đã có tài khoản? Đăng nhập để điền nhanh thông tin và theo dõi đơn hàng.','en'=>'Have an account? Sign in to autofill and track orders.'])); ?></span>
				<a href="<?php echo esc_url($account); ?>#login"><?php echo esc_html(soul_t(['vi'=>'Đăng nhập','en'=>'Sign in'])); ?> ↗</a>
			</div>

			<fieldset class="s-ck-fs">
				<legend class="s-ck-fs__leg"><span>01</span><?php echo esc_html(soul_t(['vi'=>'Thông tin liên hệ','en'=>'Contact details'])); ?></legend>
				<div class="s-ck-row">
					<div class="s-ck-field">
						<label for="ck-email"><?php echo esc_html(soul_t(['vi'=>'Email','en'=>'Email'])); ?></label>
						<input id="ck-email" name="email" type="email" autocomplete="email" placeholder="ban@email.com" required>
						<span class="s-ck-field__err" data-err-for="email" hidden></span>
					</div>
					<div class="s-ck-field">
						<label for="ck-phone"><?php echo esc_html(soul_t(['vi'=>'Số điện thoại','en'=>'Phone'])); ?></label>
						<input id="ck-phone" name="phone" type="tel" autocomplete="tel" placeholder="09xx xxx xxx" required>
						<span class="s-ck-field__err" data-err-for="phone" hidden></span>
					</div>
				</div>
				<div class="s-ck-row">
					<div class="s-ck-field">
						<label for="ck-name"><?php echo esc_html(soul_t(['vi'=>'Họ và tên','en'=>'Full name'])); ?></label>
						<input id="ck-name" name="name" type="text" autocomplete="name" required>
						<span class="s-ck-field__err" data-err-for="name" hidden></span>
					</div>
				</div>
			</fieldset>

			<fieldset class="s-ck-fs">
				<legend class="s-ck-fs__leg"><span>02</span><?php echo esc_html(soul_t(['vi'=>'Giao hàng','en'=>'Shipping'])); ?></legend>

				<div class="s-ck-mode-note" data-ck-ship-notice <?php echo $ship_on ? 'hidden' : ''; ?>>
					<p class="s-ck-mode-note__title"><?php echo esc_html(soul_t(['vi'=>'Soul sẽ liên hệ để sắp xếp giao hàng','en'=>'Soul will contact you to arrange delivery'])); ?></p>
					<p class="s-ck-mode-note__body">
						<?php
						printf(
							/* translators: 1: hotline 2: email */
							esc_html(soul_t(['vi'=>'Sau khi nhận đơn, admin sẽ gọi/email xác nhận địa chỉ và phí vận chuyển. Hotline %1$s · %2$s','en'=>'After receiving your order, we will call/email to confirm address and shipping. Hotline %1$s · %2$s'])),
							esc_html($hotline),
							esc_html($ck_email)
						);
						?>
					</p>
				</div>

				<div data-ck-ship-methods <?php echo $ship_on ? '' : 'hidden'; ?>>
					<div class="s-ck-radios" data-ck-ships role="radiogroup" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Giao hàng','en'=>'Shipping'])); ?>">
						<button type="button" class="s-ck-radio is-on" role="radio" aria-checked="true" data-ship="std">
							<span class="s-ck-radio__dot" aria-hidden="true"></span>
							<span class="s-ck-radio__copy"><span class="s-ck-radio__label"><?php echo esc_html(soul_t(['vi'=>'Giao hàng tiêu chuẩn','en'=>'Standard delivery'])); ?></span><span class="s-ck-radio__sub" data-ck-std-sub><?php echo esc_html(soul_t(['vi'=>'(Áp dụng trong lãnh thổ VN) · 2–4 ngày làm việc · miễn phí từ 500.000₫','en'=>'(Within Vietnam) · 2–4 business days · free from 500,000₫'])); ?></span></span>
							<span class="s-ck-radio__fee" data-ck-std-fee><?php echo esc_html(soul_t(['vi'=>'Miễn phí','en'=>'Free'])); ?></span>
						</button>
						<button type="button" class="s-ck-radio" role="radio" aria-checked="false" data-ship="exp">
							<span class="s-ck-radio__dot" aria-hidden="true"></span>
							<span class="s-ck-radio__copy"><span class="s-ck-radio__label"><?php echo esc_html(soul_t(['vi'=>'Giao hàng nhanh','en'=>'Express delivery'])); ?></span><span class="s-ck-radio__sub"><?php echo esc_html(soul_t(['vi'=>'(Áp dụng trong lãnh thổ VN) · 1–2 ngày · nội thành TP.HCM, Hà Nội, Đà Nẵng','en'=>'(Within Vietnam) · 1–2 days · HCMC, Hanoi, Da Nang urban'])); ?></span></span>
							<span class="s-ck-radio__fee">50.000₫</span>
						</button>
						<button type="button" class="s-ck-radio" role="radio" aria-checked="false" data-ship="pickup">
							<span class="s-ck-radio__dot" aria-hidden="true"></span>
							<span class="s-ck-radio__copy"><span class="s-ck-radio__label"><?php echo esc_html(soul_t(['vi'=>'Nhận tại cửa hàng','en'=>'Store pickup'])); ?></span><span class="s-ck-radio__sub"><?php echo esc_html(soul_t(['vi'=>'(Áp dụng trong lãnh thổ VN) · Sẵn sàng sau 2 giờ trong giờ mở cửa','en'=>'(Within Vietnam) · Ready in 2 hours during open hours'])); ?></span></span>
							<span class="s-ck-radio__fee"><?php echo esc_html(soul_t(['vi'=>'Miễn phí','en'=>'Free'])); ?></span>
						</button>
						<button type="button" class="s-ck-radio" role="radio" aria-checked="false" data-ship="intl">
							<span class="s-ck-radio__dot" aria-hidden="true"></span>
							<span class="s-ck-radio__copy"><span class="s-ck-radio__label"><?php echo esc_html(soul_t(['vi'=>'International Delivery','en'=>'International Delivery'])); ?></span><span class="s-ck-radio__sub"><?php echo esc_html(soul_t(['vi'=>'Discussion & Confirm by email','en'=>'Discussion & Confirm by email'])); ?></span></span>
							<span class="s-ck-radio__fee"><?php echo esc_html(soul_t(['vi'=>'Báo phí qua email','en'=>'Quote by email'])); ?></span>
						</button>
					</div>
					<p class="s-ck-hint"><?php echo esc_html(soul_t(['vi'=>'Ba phương án giao hàng tiêu chuẩn, giao nhanh và nhận tại cửa hàng áp dụng trong lãnh thổ Việt Nam. Không hỗ trợ COD.','en'=>'Standard, express and pickup apply within Vietnam. No COD.'])); ?></p>
				</div>
				<input type="hidden" name="shipping" value="<?php echo esc_attr($ship_on ? 'std' : 'arrange'); ?>" data-ck-ship-input>

				<div class="s-ck-stores" data-ck-stores hidden>
					<?php
					$i = 0;
					$first_store = '';
					foreach ($pickup as $sid => $st) :
						if ($i === 0) {
							$first_store = (string) $sid;
						}
						?>
						<button type="button" class="s-ck-store<?php echo $i === 0 ? ' is-on' : ''; ?>" role="radio" aria-checked="<?php echo $i === 0 ? 'true' : 'false'; ?>" data-store="<?php echo esc_attr((string) $sid); ?>">
							<span class="s-ck-store__name"><?php echo esc_html((string) ($st['name'] ?? '')); ?></span>
							<span class="s-ck-store__addr"><?php echo esc_html((string) ($st['addr'] ?? '')); ?></span>
						</button>
						<?php
						++$i;
					endforeach;
					?>
					<input type="hidden" name="store" value="<?php echo esc_attr($first_store); ?>" data-ck-store-input>
				</div>

				<div class="s-ck-addr" data-ck-addr>
					<div class="s-ck-row">
						<div class="s-ck-field">
							<label for="ck-address"><?php echo esc_html(soul_t(['vi'=>'Địa chỉ (số nhà, đường)','en'=>'Address (street, number)'])); ?></label>
							<input id="ck-address" name="address" type="text" autocomplete="street-address">
							<span class="s-ck-field__err" data-err-for="address" hidden></span>
						</div>
					</div>
					<div class="s-ck-row" data-ck-vn-addr>
						<div class="s-ck-field">
							<label for="ck-province"><?php echo esc_html(soul_t(['vi'=>'Tỉnh / Thành phố','en'=>'Province / City'])); ?></label>
							<select id="ck-province" name="province" data-ck-province>
								<option value=""><?php echo esc_html(soul_t(['vi'=>'Chọn tỉnh / thành','en'=>'Select province / city'])); ?></option>
							</select>
							<span class="s-ck-field__err" data-err-for="province" hidden></span>
						</div>
						<div class="s-ck-field">
							<label for="ck-ward"><?php echo esc_html(soul_t(['vi'=>'Phường / Xã','en'=>'Ward'])); ?></label>
							<input id="ck-ward" name="ward" type="text">
							<span class="s-ck-field__err" data-err-for="ward" hidden></span>
						</div>
					</div>
					<div class="s-ck-row" data-ck-intl-addr hidden>
						<div class="s-ck-field">
							<label for="ck-city"><?php echo esc_html(soul_t(['vi'=>'Thành phố / Bang','en'=>'City / State'])); ?></label>
							<input id="ck-city" name="city" type="text" autocomplete="address-level2">
							<span class="s-ck-field__err" data-err-for="city" hidden></span>
						</div>
						<div class="s-ck-field">
							<label for="ck-country"><?php echo esc_html(soul_t(['vi'=>'Quốc gia','en'=>'Country'])); ?></label>
							<input id="ck-country" name="country" type="text" autocomplete="country-name">
							<span class="s-ck-field__err" data-err-for="country" hidden></span>
						</div>
					</div>
				</div>

				<div class="s-ck-field s-ck-field--note">
					<label for="ck-note"><?php echo esc_html(soul_t(['vi'=>'Ghi chú đơn hàng (không bắt buộc)','en'=>'Order note (optional)'])); ?></label>
					<textarea id="ck-note" name="note" rows="3" placeholder="<?php echo esc_attr(soul_t(['vi'=>'Ví dụ: xay cho phin, giao giờ hành chính…','en'=>'Ví dụ: xay cho phin, giao giờ hành chính…'])); ?>"></textarea>
				</div>
			</fieldset>

			<fieldset class="s-ck-fs">
				<legend class="s-ck-fs__leg"><span>03</span><?php echo esc_html(soul_t(['vi'=>'Thanh toán','en'=>'Checkout'])); ?></legend>

				<div class="s-ck-mode-note" data-ck-pay-notice <?php echo $pay_on ? 'hidden' : ''; ?>>
					<p class="s-ck-mode-note__title"><?php echo esc_html(soul_t(['vi'=>'Chưa mở thanh toán trực tuyến','en'=>'Online payment not enabled yet'])); ?></p>
					<p class="s-ck-mode-note__body">
						<?php
						printf(
							/* translators: 1: hotline 2: email */
							esc_html(soul_t(['vi'=>'Hiện chưa có phương thức thanh toán trên website. Sau khi đặt hàng, admin sẽ liên hệ hướng dẫn thanh toán. Hotline %1$s · %2$s','en'=>'No online payment methods yet. After ordering, we will contact you with payment instructions. Hotline %1$s · %2$s'])),
							esc_html($hotline),
							esc_html($ck_email)
						);
						?>
					</p>
				</div>

				<div data-ck-pay-methods <?php echo $pay_on ? '' : 'hidden'; ?>>
					<div class="s-ck-radios" data-ck-pays role="radiogroup" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Thanh toán','en'=>'Checkout'])); ?>">
						<button type="button" class="s-ck-radio is-on" role="radio" aria-checked="true" data-pay="bank">
							<span class="s-ck-radio__dot" aria-hidden="true"></span>
							<span class="s-ck-radio__copy"><span class="s-ck-radio__label"><?php echo esc_html(soul_t(['vi'=>'Chuyển khoản ngân hàng','en'=>'Bank transfer'])); ?></span><span class="s-ck-radio__sub"><?php echo esc_html(soul_t(['vi'=>'Thông tin tài khoản hiển thị sau khi đặt hàng','en'=>'Account details shown after ordering'])); ?></span></span>
						</button>
						<button type="button" class="s-ck-radio" role="radio" aria-checked="false" data-pay="wallet">
							<span class="s-ck-radio__dot" aria-hidden="true"></span>
							<span class="s-ck-radio__copy"><span class="s-ck-radio__label"><?php echo esc_html(soul_t(['vi'=>'Ví điện tử / thẻ (VNPay, MoMo)','en'=>'E-wallet / card (VNPay, MoMo)'])); ?></span><span class="s-ck-radio__sub"><?php echo esc_html(soul_t(['vi'=>'Chuyển đến cổng thanh toán an toàn','en'=>'Redirect to a secure payment gateway'])); ?></span></span>
						</button>
					</div>
				</div>
				<input type="hidden" name="payment" value="<?php echo esc_attr($pay_on ? 'bank' : 'contact'); ?>" data-ck-pay-input>

				<label class="s-ck-check">
					<input type="checkbox" name="vat_needed" id="soul-vat-needed" value="1">
					<span><?php echo esc_html(soul_t(['vi'=>'Yêu cầu xuất hóa đơn VAT','en'=>'Request VAT invoice'])); ?></span>
				</label>
				<div id="soul-vat-fields" class="s-ck-vat" hidden>
					<div class="s-ck-row">
						<div class="s-ck-field">
							<label for="ck-vat-company"><?php echo esc_html(soul_t(['vi'=>'Tên công ty','en'=>'Company name'])); ?></label>
							<input id="ck-vat-company" name="vat_company" type="text" autocomplete="organization">
							<span class="s-ck-field__err" data-err-for="vat_company" hidden></span>
						</div>
						<div class="s-ck-field">
							<label for="ck-vat-tax"><?php echo esc_html(soul_t(['vi'=>'Mã số thuế','en'=>'Tax code'])); ?></label>
							<input id="ck-vat-tax" name="vat_tax_id" type="text">
							<span class="s-ck-field__err" data-err-for="vat_tax_id" hidden></span>
						</div>
					</div>
					<div class="s-ck-row">
						<div class="s-ck-field s-ck-field--full">
							<label for="ck-vat-addr"><?php echo esc_html(soul_t(['vi'=>'Địa chỉ công ty','en'=>'Company address'])); ?></label>
							<input id="ck-vat-addr" name="vat_address" type="text">
							<span class="s-ck-field__err" data-err-for="vat_address" hidden></span>
						</div>
					</div>
					<div class="s-ck-row">
						<div class="s-ck-field">
							<label for="ck-vat-buyer"><?php echo esc_html(soul_t(['vi'=>'Tên người mua hàng (không bắt buộc)','en'=>'Buyer name (optional)'])); ?></label>
							<input id="ck-vat-buyer" name="vat_buyer" type="text">
						</div>
						<div class="s-ck-field">
							<label for="ck-vat-email"><?php echo esc_html(soul_t(['vi'=>'Email nhận hóa đơn','en'=>'Invoice email'])); ?></label>
							<input id="ck-vat-email" name="vat_email" type="email" autocomplete="email">
							<span class="s-ck-field__err" data-err-for="vat_email" hidden></span>
						</div>
					</div>
					<div class="s-ck-row">
						<div class="s-ck-field s-ck-field--full">
							<label for="ck-vat-note"><?php echo esc_html(soul_t(['vi'=>'Ghi chú hóa đơn (không bắt buộc)','en'=>'Invoice note (optional)'])); ?></label>
							<textarea id="ck-vat-note" name="vat_note" rows="2" placeholder="<?php echo esc_attr(soul_t(['vi'=>'Thông tin bổ sung trên hóa đơn…','en'=>'Thông tin bổ sung trên hóa đơn…'])); ?>"></textarea>
						</div>
					</div>
					<p class="s-ck-vat__note"><?php echo esc_html(soul_t(['vi'=>'Hóa đơn sẽ được xuất trong vòng 48H (không bao gồm T7 & CN, ngày lễ), kể từ khi thanh toán thành công.','en'=>'Invoice issued within 48H (excl. Sat/Sun & holidays) after successful payment.'])); ?></p>
				</div>
			</fieldset>

			<div class="s-ck-submit">
				<div class="s-ck-form-alert" id="soul-form-error" role="alert" hidden></div>
				<p class="soul-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
				<button type="submit" class="s-ck-btn s-ck-btn--primary s-ck-btn--block s-ck-btn--lg" id="soul-submit" data-ck-place><?php echo esc_html(soul_t(['vi'=>'Đặt hàng','en'=>'Place order'])); ?></button>
				<p class="s-ck-terms"><?php echo esc_html(soul_t(['vi'=>'Bằng việc đặt hàng, bạn đồng ý với chính sách giao hàng, đổi trả và bảo mật của Soul.','en'=>'By ordering, you agree to Soul’s shipping, returns and privacy policies.'])); ?></p>
				<a class="s-ck-back" href="#"><?php echo esc_html(soul_t(['vi'=>'← Quay lại giỏ hàng','en'=>'← Back to cart'])); ?></a>
			</div>
		</form>

		<aside class="s-ck-aside" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Tóm tắt đơn hàng','en'=>'Order summary'])); ?>">
			<div class="s-ck-aside__head">
				<span class="s-ck-aside__eye"><?php echo esc_html(soul_t(['vi'=>'Tóm tắt đơn hàng','en'=>'Order summary'])); ?></span>
				<a href="#" data-ck-go-cart><?php echo esc_html(soul_t(['vi'=>'Sửa','en'=>'Sửa'])); ?></a>
			</div>
			<ul class="s-ck-mini" data-ck-mini></ul>
			<div class="s-ck-code">
				<label for="ck-code"><?php echo esc_html(soul_t(['vi'=>'Mã giảm giá','en'=>'Mã giảm giá'])); ?></label>
				<div class="s-ck-code__row">
					<input id="ck-code" type="text" data-ck-code placeholder="<?php echo esc_attr(soul_t(['vi'=>'Nhập mã','en'=>'Nhập mã'])); ?>" autocomplete="off">
					<button type="button" class="s-ck-btn s-ck-btn--outline s-ck-btn--sm" data-ck-apply><?php echo esc_html(soul_t(['vi'=>'Áp dụng','en'=>'Áp dụng'])); ?></button>
				</div>
				<span class="s-ck-code__msg" data-ck-code-msg hidden></span>
			</div>
			<dl class="s-ck-aside__dl" data-ck-lines></dl>
			<div class="s-ck-aside__total">
				<span><?php echo esc_html(soul_t(['vi'=>'Tổng cộng','en'=>'Tổng cộng'])); ?></span>
				<strong data-ck-total>0₫</strong>
			</div>
		</aside>
	</section>

	<!-- DONE -->
	<section class="s-ck-done" data-ck-view="done" data-screen-label="02 Hoàn tất · Xác nhận" hidden>
		<div class="s-ck-done__main">
			<div class="s-ck-done__hero">
				<div class="s-ck-done__code" data-ck-order-label><?php echo esc_html(soul_t(['vi'=>'Đơn hàng','en'=>'Orders'])); ?> <span id="soul-order-code"></span></div>
				<p class="s-ck-done__thanks" data-ck-thanks></p>
				<p class="s-ck-done__body" data-ck-done-body></p>
			</div>
			<div class="s-ck-bank" data-ck-bank hidden>
				<div class="s-ck-aside__eye"><?php echo esc_html(soul_t(['vi'=>'Thông tin chuyển khoản','en'=>'Thông tin chuyển khoản'])); ?></div>
				<dl class="s-ck-bank__dl" data-ck-bank-rows></dl>
			</div>
			<div class="s-ck-mode-note" data-ck-done-contact hidden>
				<p class="s-ck-mode-note__title"><?php echo esc_html(soul_t(['vi'=>'Soul sẽ liên hệ bạn','en'=>'Soul sẽ liên hệ bạn'])); ?></p>
				<p class="s-ck-mode-note__body" data-ck-done-contact-body></p>
			</div>
			<div class="s-ck-blocks" data-ck-blocks></div>
			<ol class="s-ck-track" data-ck-track aria-label="<?php echo esc_attr(soul_t(['vi'=>'Trạng thái đơn','en'=>'Trạng thái đơn'])); ?>"></ol>
			<div class="s-ck-done__actions">
				<a class="s-ck-btn s-ck-btn--primary" href="<?php echo esc_url($account); ?>" data-ck-account-cta><?php echo esc_html(soul_t(['vi'=>'Tạo tài khoản để theo dõi','en'=>'Tạo tài khoản để theo dõi'])); ?> ↗</a>
				<a class="s-ck-btn s-ck-btn--outline" href="<?php echo esc_url($shop); ?>"><?php echo esc_html(soul_t(['vi'=>'Tiếp tục mua sắm','en'=>'Continue shopping'])); ?></a>
			</div>
		</div>
		<aside class="s-ck-aside" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Tóm tắt đơn hàng','en'=>'Order summary'])); ?>">
			<div class="s-ck-aside__eye"><?php echo esc_html(soul_t(['vi'=>'Tóm tắt đơn hàng','en'=>'Order summary'])); ?></div>
			<ul class="s-ck-mini" data-ck-done-mini></ul>
			<dl class="s-ck-aside__dl" data-ck-done-lines></dl>
			<div class="s-ck-aside__total">
				<span><?php echo esc_html(soul_t(['vi'=>'Tổng cộng','en'=>'Tổng cộng'])); ?></span>
				<strong data-ck-done-total>0₫</strong>
			</div>
		</aside>
	</section>

	<section class="s-ck-missing" data-ck-view="missing" hidden>
		<div class="s-ck-missing__box">
			<p><?php echo esc_html(soul_t(['vi'=>'Không tìm thấy đơn hàng.','en'=>'Không tìm thấy đơn hàng.'])); ?></p>
			<a class="s-ck-btn s-ck-btn--outline" href="<?php echo esc_url($shop); ?>"><?php echo esc_html(soul_t(['vi'=>'Tiếp tục mua sắm','en'=>'Continue shopping'])); ?></a>
		</div>
	</section>
</div>
<?php
get_footer();
