<?php
/**
 * Template Name: Account
 * SoT: html/Account.dc.html — auth + dashboard (hash routes).
 *
 * @package Soul
 */
get_header();

$shop     = get_post_type_archive_link('soul_product') ?: home_url('/products/');
$help     = home_url('/help/');
$panel_img = SOUL_URI . '/assets/images/03-why-soul-album/SFR5.jpg';
$logo_y   = soul_logo_uri('soul-logo-full-yellow.svg');
$crm_prof = function_exists( 'soul_crm_current_profile' ) ? soul_crm_current_profile() : null;
$logged   = is_array( $crm_prof );
$user     = null; // CRM session — front fills via /auth/me; SSR only toggles views.

$provinces = [
	'TP. Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng', 'Đắk Lắk', 'Hải Phòng', 'Cần Thơ', 'Huế',
	'An Giang', 'Bắc Ninh', 'Cà Mau', 'Cao Bằng', 'Điện Biên', 'Đồng Nai', 'Đồng Tháp',
	'Gia Lai', 'Hà Tĩnh', 'Hưng Yên', 'Khánh Hòa', 'Lai Châu', 'Lạng Sơn', 'Lào Cai',
	'Lâm Đồng', 'Nghệ An', 'Ninh Bình', 'Phú Thọ', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị',
	'Sơn La', 'Tây Ninh', 'Thái Nguyên', 'Thanh Hóa', 'Tuyên Quang', 'Vĩnh Long',
];
?>
<div class="s-acc" data-page="account" data-acc-root
	data-logged="<?php echo $logged ? '1' : '0'; ?>"
	data-shop="<?php echo esc_url($shop); ?>"
	data-help="<?php echo esc_url($help); ?>"
	data-checkout="<?php echo esc_url(get_permalink((int) get_option('soul_checkout_page_id')) ?: home_url('/checkout/')); ?>">

	<!-- AUTH -->
	<section class="s-acc-auth" id="top" data-acc-view="auth" data-screen-label="01 Tài khoản · Đăng nhập / Đăng ký" aria-labelledby="au-h" <?php echo $logged ? 'hidden' : ''; ?>>
		<div class="s-acc-auth__panel">
			<img class="s-acc-auth__bg" src="<?php echo esc_url($panel_img); ?>" alt="" width="960" height="1200" loading="eager">
			<div class="s-acc-auth__copy">
				<img src="<?php echo esc_url($logo_y); ?>" alt="" width="80" height="80">
				<p class="s-acc-auth__quote" data-acc-i18n="authQuote"><?php echo esc_html(soul_t(['vi'=>'Mỗi tách cà phê là một hành trình.','en'=>'Every cup is a journey.'])); ?></p>
				<ul class="s-acc-auth__perks">
					<li><span aria-hidden="true">—</span><span data-acc-i18n="perk0"><?php echo esc_html(soul_t(['vi'=>'Theo dõi đơn hàng và mua lại nhanh','en'=>'Track orders and reorder quickly'])); ?></span></li>
					<li><span aria-hidden="true">—</span><span data-acc-i18n="perk1"><?php echo esc_html(soul_t(['vi'=>'Lưu địa chỉ giao hàng','en'=>'Save delivery addresses'])); ?></span></li>
					<li><span aria-hidden="true">—</span><span data-acc-i18n="perk2"><?php echo esc_html(soul_t(['vi'=>'Nhận tin mùa vụ mới và ưu đãi thành viên','en'=>'Get new-crop news and member offers'])); ?></span></li>
				</ul>
			</div>
		</div>
		<div class="s-acc-auth__form-wrap">
			<div class="s-acc-auth__form-inner">
				<div class="s-acc-tabs" role="tablist" data-acc-tabs>
					<a href="#login" role="tab" class="s-acc-tabs__tab is-on" data-acc-tab="login" aria-selected="true"><?php echo esc_html(soul_t(['vi'=>'Đăng nhập','en'=>'Sign in'])); ?></a>
					<a href="#register" role="tab" class="s-acc-tabs__tab" data-acc-tab="register" aria-selected="false"><?php echo esc_html(soul_t(['vi'=>'Đăng ký','en'=>'Register'])); ?></a>
				</div>
				<div class="s-acc-auth__head">
					<h1 id="au-h" data-acc-auth-title><?php echo esc_html(soul_t(['vi'=>'Chào mừng trở lại','en'=>'Welcome back'])); ?></h1>
					<p data-acc-auth-intro><?php echo esc_html(soul_t(['vi'=>'Đăng nhập để xem đơn hàng và thanh toán nhanh hơn.','en'=>'Sign in to view orders and check out faster.'])); ?></p>
				</div>
				<div class="s-acc-notice" data-acc-notice hidden role="status"></div>

				<!-- Login -->
				<form class="s-acc-form" data-acc-form="login" novalidate>
					<div class="s-acc-field">
						<label for="ac-login-email"><?php echo esc_html(soul_t(['vi'=>'Email','en'=>'Email'])); ?></label>
						<input id="ac-login-email" name="email" type="email" autocomplete="email" required>
						<span class="s-acc-field__err" data-err-for="email" hidden></span>
					</div>
					<div class="s-acc-field">
						<div class="s-acc-field__row">
							<label for="ac-login-pw"><?php echo esc_html(soul_t(['vi'=>'Mật khẩu','en'=>'Password'])); ?></label>
							<a href="#recover" data-acc-goto="recover"><?php echo esc_html(soul_t(['vi'=>'Quên mật khẩu?','en'=>'Forgot password?'])); ?></a>
						</div>
						<input id="ac-login-pw" name="password" type="password" autocomplete="current-password" required>
						<span class="s-acc-field__err" data-err-for="password" hidden></span>
					</div>
					<div class="s-acc-form__alert" data-acc-form-err hidden role="alert"></div>
					<button type="submit" class="s-acc-btn s-acc-btn--primary"><?php echo esc_html(soul_t(['vi'=>'Đăng nhập','en'=>'Sign in'])); ?></button>
				</form>

				<!-- Register -->
				<form class="s-acc-form" data-acc-form="register" novalidate hidden>
					<div class="s-acc-field">
						<label for="ac-reg-name"><?php echo esc_html(soul_t(['vi'=>'Họ và tên','en'=>'Full name'])); ?></label>
						<input id="ac-reg-name" name="name" type="text" autocomplete="name" required>
						<span class="s-acc-field__err" data-err-for="name" hidden></span>
					</div>
					<div class="s-acc-fields">
						<div class="s-acc-field">
							<label for="ac-reg-email"><?php echo esc_html(soul_t(['vi'=>'Email','en'=>'Email'])); ?></label>
							<input id="ac-reg-email" name="email" type="email" autocomplete="email" required>
							<span class="s-acc-field__err" data-err-for="email" hidden></span>
						</div>
						<div class="s-acc-field">
							<label for="ac-reg-phone"><?php echo esc_html(soul_t(['vi'=>'Số điện thoại','en'=>'Phone'])); ?></label>
							<input id="ac-reg-phone" name="phone" type="tel" autocomplete="tel" required>
							<span class="s-acc-field__err" data-err-for="phone" hidden></span>
						</div>
					</div>
					<div class="s-acc-fields">
						<div class="s-acc-field">
							<label for="ac-reg-pw"><?php echo esc_html(soul_t(['vi'=>'Mật khẩu (tối thiểu 8 ký tự)','en'=>'Password (min. 8 characters)'])); ?></label>
							<input id="ac-reg-pw" name="password" type="password" autocomplete="new-password" required>
							<span class="s-acc-field__err" data-err-for="password" hidden></span>
						</div>
						<div class="s-acc-field">
							<label for="ac-reg-pw2"><?php echo esc_html(soul_t(['vi'=>'Nhập lại mật khẩu','en'=>'Confirm password'])); ?></label>
							<input id="ac-reg-pw2" name="password2" type="password" autocomplete="new-password" required>
							<span class="s-acc-field__err" data-err-for="password2" hidden></span>
						</div>
					</div>
					<label class="s-acc-check">
						<input type="checkbox" name="marketing" checked>
						<span><?php echo esc_html(soul_t(['vi'=>'Nhận email về mùa vụ mới, sự kiện và ưu đãi từ Soul.','en'=>'Get emails about new crops, events and Soul offers.'])); ?></span>
					</label>
					<label class="s-acc-check">
						<input type="checkbox" name="agree" required>
						<span><?php echo esc_html(soul_t(['vi'=>'Tôi đồng ý với Điều khoản sử dụng và Chính sách bảo mật của Soul.','en'=>'I agree to Soul’s Terms of Use and Privacy Policy.'])); ?></span>
					</label>
					<span class="s-acc-field__err" data-err-for="agree" hidden></span>
					<div class="s-acc-form__alert" data-acc-form-err hidden role="alert"></div>
					<button type="submit" class="s-acc-btn s-acc-btn--primary"><?php echo esc_html(soul_t(['vi'=>'Tạo tài khoản','en'=>'Create account'])); ?></button>
				</form>

				<!-- Recover -->
				<form class="s-acc-form" data-acc-form="recover" novalidate hidden>
					<div class="s-acc-field">
						<label for="ac-rec-email"><?php echo esc_html(soul_t(['vi'=>'Email','en'=>'Email'])); ?></label>
						<input id="ac-rec-email" name="email" type="email" autocomplete="email" required>
						<span class="s-acc-field__err" data-err-for="email" hidden></span>
					</div>
					<div class="s-acc-form__alert" data-acc-form-err hidden role="alert"></div>
					<button type="submit" class="s-acc-btn s-acc-btn--primary"><?php echo esc_html(soul_t(['vi'=>'Gửi đường dẫn','en'=>'Send link'])); ?></button>
				</form>

				<!-- Reset (from email link ?reset=TOKEN) -->
				<form class="s-acc-form" data-acc-form="reset" novalidate hidden>
					<input type="hidden" name="token" value="">
					<div class="s-acc-field">
						<label for="ac-reset-pw"><?php echo esc_html(soul_t(['vi'=>'Mật khẩu mới','en'=>'New password'])); ?></label>
						<input id="ac-reset-pw" name="password" type="password" autocomplete="new-password" required minlength="10">
						<span class="s-acc-field__err" data-err-for="password" hidden></span>
					</div>
					<div class="s-acc-field">
						<label for="ac-reset-pw2"><?php echo esc_html(soul_t(['vi'=>'Nhập lại mật khẩu','en'=>'Confirm password'])); ?></label>
						<input id="ac-reset-pw2" name="password2" type="password" autocomplete="new-password" required minlength="10">
						<span class="s-acc-field__err" data-err-for="password2" hidden></span>
					</div>
					<div class="s-acc-form__alert" data-acc-form-err hidden role="alert"></div>
					<button type="submit" class="s-acc-btn s-acc-btn--primary"><?php echo esc_html(soul_t(['vi'=>'Đặt lại mật khẩu','en'=>'Reset password'])); ?></button>
				</form>

				<p class="s-acc-auth__alt">
					<span data-acc-alt-text><?php echo esc_html(soul_t(['vi'=>'Chưa có tài khoản?','en'=>'No account yet?'])); ?></span>
					<a href="#register" data-acc-alt-link><?php echo esc_html(soul_t(['vi'=>'Đăng ký','en'=>'Register'])); ?></a>
				</p>
			</div>
		</div>
	</section>

	<!-- DASHBOARD -->
	<div data-acc-view="dash" <?php echo $logged ? '' : 'hidden'; ?>>
		<section class="s-acc-hero" id="top" data-screen-label="01 Tài khoản · Tiêu đề">
			<nav class="s-acc-crumb" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Breadcrumb','en'=>'Breadcrumb'])); ?>">
				<a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(soul_t(['vi'=>'Trang chủ','en'=>'Home'])); ?></a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url(get_permalink() ?: home_url('/account/')); ?>"><?php echo esc_html(soul_t(['vi'=>'Tài khoản','en'=>'Account'])); ?></a>
				<span aria-hidden="true">/</span>
				<span class="s-acc-crumb__cur" data-acc-crumb><?php echo esc_html(soul_t(['vi'=>'Tổng quan','en'=>'Overview'])); ?></span>
			</nav>
			<div class="s-acc-hero__row">
				<div>
					<div class="s-acc-hero__eye"><span aria-hidden="true"></span><span><?php echo esc_html(soul_t(['vi'=>'Tài khoản','en'=>'Account'])); ?></span></div>
					<h1 class="s-acc-hero__title" data-acc-dash-title><?php
						if ( $crm_prof ) {
							$nm = trim( (string) ( $crm_prof['name'] ?? '' ) );
							$parts = $nm !== '' ? ( preg_split( '/\s+/', $nm ) ?: [] ) : [];
							$first = $parts ? end( $parts ) : (string) ( $crm_prof['email'] ?? '' );
							echo esc_html( sprintf( /* translators: %s: first name */ soul_t( [ 'vi' => 'Xin chào, %s', 'en' => 'Hello, %s' ] ), $first ) );
						} else {
							esc_html_e('Tài khoản', 'soul');
						}
					?></h1>
				</div>
				<span class="s-acc-hero__email" data-acc-email><?php echo $crm_prof ? esc_html( (string) ( $crm_prof['email'] ?? '' ) ) : ''; ?></span>
			</div>
		</section>

		<section class="s-acc-body" data-screen-label="02 Tài khoản · Nội dung">
			<aside class="s-acc-side">
				<nav class="s-acc-nav" aria-label="<?php echo esc_attr(soul_t(['vi'=>'Tài khoản','en'=>'Account'])); ?>">
					<a href="#" data-acc-nav="overview" class="is-on" aria-current="page"><span><?php echo esc_html(soul_t(['vi'=>'Tổng quan','en'=>'Overview'])); ?></span><span data-acc-nav-count="overview"></span></a>
					<a href="#orders" data-acc-nav="orders"><span><?php echo esc_html(soul_t(['vi'=>'Đơn hàng','en'=>'Orders'])); ?></span><span data-acc-nav-count="orders">0</span></a>
					<a href="#addresses" data-acc-nav="addresses"><span><?php echo esc_html(soul_t(['vi'=>'Sổ địa chỉ','en'=>'Address book'])); ?></span><span data-acc-nav-count="addresses">0</span></a>
					<a href="#profile" data-acc-nav="profile"><span><?php echo esc_html(soul_t(['vi'=>'Thông tin tài khoản','en'=>'Account details'])); ?></span><span></span></a>
					<button type="button" data-acc-logout><span><?php echo esc_html(soul_t(['vi'=>'Đăng xuất','en'=>'Sign out'])); ?></span><span></span></button>
				</nav>
			</aside>

			<div class="s-acc-main">
				<div class="s-acc-notice" data-acc-dash-notice hidden role="status"></div>

				<!-- Overview -->
				<div data-acc-panel="overview">
					<div class="s-acc-cards" data-acc-cards></div>
				</div>

				<!-- Orders list -->
				<div data-acc-panel="orders" hidden>
					<div class="s-acc-empty" data-acc-orders-empty hidden>
						<p><?php echo esc_html(soul_t(['vi'=>'Bạn chưa có đơn hàng nào.','en'=>'You have no orders yet.'])); ?></p>
						<a class="s-acc-btn s-acc-btn--primary" href="<?php echo esc_url($shop); ?>"><?php echo esc_html(soul_t(['vi'=>'Mua sắm','en'=>'Shop'])); ?> ↗</a>
					</div>
					<ul class="s-acc-orders" data-acc-orders></ul>
				</div>

				<!-- Order detail -->
				<div data-acc-panel="order" hidden>
					<div class="s-acc-order-bar">
						<a href="#orders" data-acc-goto="orders">← <?php echo esc_html(soul_t(['vi'=>'Tất cả đơn hàng','en'=>'All orders'])); ?></a>
						<div class="s-acc-order-bar__acts">
							<button type="button" class="s-acc-btn s-acc-btn--danger" data-acc-cancel hidden><?php echo esc_html(soul_t(['vi'=>'Hủy đơn','en'=>'Cancel order'])); ?></button>
							<button type="button" class="s-acc-btn s-acc-btn--primary" data-acc-reorder><?php echo esc_html(soul_t(['vi'=>'Mua lại','en'=>'Reorder'])); ?></button>
						</div>
					</div>
					<div class="s-acc-form__alert" data-acc-order-cancelled hidden><?php echo esc_html(soul_t(['vi'=>'Đơn hàng đã được hủy.','en'=>'Order cancelled.'])); ?></div>
					<ol class="s-acc-track" data-acc-track></ol>
					<div class="s-acc-blocks" data-acc-blocks></div>
					<ul class="s-acc-items" data-acc-items></ul>
					<dl class="s-acc-totals" data-acc-totals></dl>
				</div>

				<!-- Addresses -->
				<div data-acc-panel="addresses" hidden>
					<div class="s-acc-addrs" data-acc-addrs></div>
					<form class="s-acc-form s-acc-form--boxed" data-acc-addr-form hidden novalidate>
						<h2 data-acc-addr-title><?php echo esc_html(soul_t(['vi'=>'Địa chỉ mới','en'=>'New address'])); ?></h2>
						<div class="s-acc-fields">
							<div class="s-acc-field">
								<label for="ac-addr-name"><?php echo esc_html(soul_t(['vi'=>'Họ và tên','en'=>'Full name'])); ?></label>
								<input id="ac-addr-name" name="name" type="text" autocomplete="name" required>
								<span class="s-acc-field__err" data-err-for="name" hidden></span>
							</div>
							<div class="s-acc-field">
								<label for="ac-addr-phone"><?php echo esc_html(soul_t(['vi'=>'Số điện thoại','en'=>'Phone'])); ?></label>
								<input id="ac-addr-phone" name="phone" type="tel" autocomplete="tel" required>
								<span class="s-acc-field__err" data-err-for="phone" hidden></span>
							</div>
						</div>
						<div class="s-acc-field">
							<label for="ac-addr-address"><?php echo esc_html(soul_t(['vi'=>'Địa chỉ (số nhà, đường)','en'=>'Address (street, number)'])); ?></label>
							<input id="ac-addr-address" name="address" type="text" autocomplete="street-address" required>
							<span class="s-acc-field__err" data-err-for="address" hidden></span>
						</div>
						<div class="s-acc-fields">
							<div class="s-acc-field">
								<label for="ac-addr-province"><?php echo esc_html(soul_t(['vi'=>'Tỉnh / Thành phố','en'=>'Province / City'])); ?></label>
								<select id="ac-addr-province" name="province" required>
									<option value=""><?php echo esc_html(soul_t(['vi'=>'Chọn tỉnh / thành','en'=>'Select province / city'])); ?></option>
									<?php foreach ($provinces as $p) : ?>
										<option value="<?php echo esc_attr($p); ?>"><?php echo esc_html($p); ?></option>
									<?php endforeach; ?>
								</select>
								<span class="s-acc-field__err" data-err-for="province" hidden></span>
							</div>
							<div class="s-acc-field">
								<label for="ac-addr-ward"><?php echo esc_html(soul_t(['vi'=>'Phường / Xã','en'=>'Ward'])); ?></label>
								<input id="ac-addr-ward" name="ward" type="text" required>
								<span class="s-acc-field__err" data-err-for="ward" hidden></span>
							</div>
						</div>
						<label class="s-acc-check">
							<input type="checkbox" name="def">
							<span><?php echo esc_html(soul_t(['vi'=>'Đặt làm địa chỉ mặc định','en'=>'Set as default address'])); ?></span>
						</label>
						<div class="s-acc-form__acts">
							<button type="submit" class="s-acc-btn s-acc-btn--primary"><?php echo esc_html(soul_t(['vi'=>'Lưu địa chỉ','en'=>'Save address'])); ?></button>
							<button type="button" class="s-acc-btn s-acc-btn--outline" data-acc-addr-cancel><?php echo esc_html(soul_t(['vi'=>'Hủy','en'=>'Cancel'])); ?></button>
						</div>
					</form>
				</div>

				<!-- Profile -->
				<div data-acc-panel="profile" hidden>
					<form class="s-acc-form s-acc-form--boxed" data-acc-profile-form novalidate>
						<h2><?php echo esc_html(soul_t(['vi'=>'Thông tin cá nhân','en'=>'Personal details'])); ?></h2>
						<div class="s-acc-fields">
							<div class="s-acc-field">
								<label for="ac-prof-name"><?php echo esc_html(soul_t(['vi'=>'Họ và tên','en'=>'Full name'])); ?></label>
								<input id="ac-prof-name" name="name" type="text" autocomplete="name" required>
								<span class="s-acc-field__err" data-err-for="name" hidden></span>
							</div>
							<div class="s-acc-field">
								<label for="ac-prof-phone"><?php echo esc_html(soul_t(['vi'=>'Số điện thoại','en'=>'Phone'])); ?></label>
								<input id="ac-prof-phone" name="phone" type="tel" autocomplete="tel" required>
								<span class="s-acc-field__err" data-err-for="phone" hidden></span>
							</div>
						</div>
						<div class="s-acc-field">
							<label for="ac-prof-email"><?php echo esc_html(soul_t(['vi'=>'Email','en'=>'Email'])); ?></label>
							<input id="ac-prof-email" name="email" type="email" readonly class="is-readonly">
						</div>
						<label class="s-acc-check">
							<input type="checkbox" name="marketing">
							<span><?php echo esc_html(soul_t(['vi'=>'Nhận email về mùa vụ mới, sự kiện và ưu đãi từ Soul.','en'=>'Get emails about new crops, events and Soul offers.'])); ?></span>
						</label>
						<button type="submit" class="s-acc-btn s-acc-btn--primary"><?php echo esc_html(soul_t(['vi'=>'Lưu thay đổi','en'=>'Save changes'])); ?></button>
					</form>

					<form class="s-acc-form s-acc-form--boxed" data-acc-pw-form novalidate>
						<h2><?php echo esc_html(soul_t(['vi'=>'Đổi mật khẩu','en'=>'Change password'])); ?></h2>
						<div class="s-acc-field">
							<label for="ac-pw-cur"><?php echo esc_html(soul_t(['vi'=>'Mật khẩu hiện tại','en'=>'Current password'])); ?></label>
							<input id="ac-pw-cur" name="current" type="password" autocomplete="current-password" required>
							<span class="s-acc-field__err" data-err-for="current" hidden></span>
						</div>
						<div class="s-acc-fields">
							<div class="s-acc-field">
								<label for="ac-pw-npw"><?php echo esc_html(soul_t(['vi'=>'Mật khẩu (tối thiểu 8 ký tự)','en'=>'Password (min. 8 characters)'])); ?></label>
								<input id="ac-pw-npw" name="password" type="password" autocomplete="new-password" required>
								<span class="s-acc-field__err" data-err-for="password" hidden></span>
							</div>
							<div class="s-acc-field">
								<label for="ac-pw-npw2"><?php echo esc_html(soul_t(['vi'=>'Nhập lại mật khẩu','en'=>'Confirm password'])); ?></label>
								<input id="ac-pw-npw2" name="password2" type="password" autocomplete="new-password" required>
								<span class="s-acc-field__err" data-err-for="password2" hidden></span>
							</div>
						</div>
						<div class="s-acc-form__alert" data-acc-form-err hidden role="alert"></div>
						<button type="submit" class="s-acc-btn s-acc-btn--primary"><?php echo esc_html(soul_t(['vi'=>'Cập nhật mật khẩu','en'=>'Update password'])); ?></button>
					</form>
				</div>
			</div>
		</section>
	</div>
</div>
<?php
get_footer();
