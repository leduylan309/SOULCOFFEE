<?php
/**
 * @var array $attributes
 */

$kind  = (string) ($attributes['kind'] ?? 'newsletter');
$title = (string) ($attributes['title'] ?? '');
$source = (string) ($attributes['source'] ?? 'home-b2b');
$submit = (string) ($attributes['submitLabel'] ?? '');
$ph = (string) ($attributes['emailPlaceholder'] ?? '');

if ($ph === '') {
	$ph = soul_t(['vi' => 'Email của bạn', 'en' => 'Your email']);
}
if ($title === '') {
	$title = soul_t(['vi' => 'Form liên hệ', 'en' => 'Contact form']);
}

if ($kind === 'newsletter') {
	$submit = $submit !== '' ? $submit : soul_t(['vi' => 'Đăng ký ↗', 'en' => 'Subscribe ↗']);
	$wrap = get_block_wrapper_attributes(['class' => 'soul-lead-form s-home-nl__form']);
	?>
	<form <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-soul-form="newsletter">
		<label class="screen-reader-text" for="nl-email"><?php echo esc_html($ph); ?></label>
		<input id="nl-email" type="email" name="email" required placeholder="<?php echo esc_attr($ph); ?>">
		<p class="soul-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<button type="submit"><?php echo esc_html($submit); ?></button>
		<p class="soul-form-msg" hidden></p>
	</form>
	<?php
	return;
}

if ($kind === 'help' || $source === 'help') {
	$submit = $submit !== '' ? $submit : soul_t(['vi' => 'Gửi lời nhắn', 'en' => 'Send message']);
	$default_help_title = soul_t(['vi' => 'Để lại lời nhắn', 'en' => 'Leave a message']);
	$generic_title      = soul_t(['vi' => 'Form liên hệ', 'en' => 'Contact form']);
	$title  = ($title !== '' && $title !== $generic_title) ? $title : $default_help_title;
	$wrap   = get_block_wrapper_attributes(['class' => 's-help-form soul-lead-form']);
	$topics = [
		'order'   => soul_t(['vi' => 'Đơn hàng & giao hàng', 'en' => 'Orders & delivery']),
		'product' => soul_t(['vi' => 'Sản phẩm & cách pha', 'en' => 'Products & brewing']),
		'b2b'     => soul_t(['vi' => 'Hợp tác / mua sỉ', 'en' => 'Partnership / wholesale']),
		'other'   => soul_t(['vi' => 'Khác', 'en' => 'Other']),
	];
	?>
	<form <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-soul-form="contact" data-source="help" novalidate>
		<h2><?php echo esc_html($title); ?></h2>
		<label>
			<span><?php echo esc_html(soul_t(['vi' => 'Chủ đề', 'en' => 'Topic'])); ?></span>
			<select name="topic">
				<?php foreach ($topics as $val => $label) : ?>
					<option value="<?php echo esc_attr((string) $val); ?>"><?php echo esc_html($label); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label>
			<span><?php echo esc_html(soul_t(['vi' => 'Họ và tên', 'en' => 'Full name'])); ?> <span class="req">*</span></span>
			<input type="text" name="name" required autocomplete="name">
		</label>
		<label>
			<span><?php echo esc_html(soul_t(['vi' => 'Email hoặc số điện thoại', 'en' => 'Email or phone'])); ?> <span class="req">*</span></span>
			<input type="text" name="email" required autocomplete="email">
		</label>
		<label>
			<span><?php echo esc_html(soul_t(['vi' => 'Mã đơn hàng (nếu có)', 'en' => 'Order code (optional)'])); ?></span>
			<input type="text" name="order" autocomplete="off">
		</label>
		<label>
			<span><?php echo esc_html(soul_t(['vi' => 'Nội dung', 'en' => 'Message'])); ?> <span class="req">*</span></span>
			<textarea name="message" rows="5" required></textarea>
		</label>
		<p class="soul-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<button type="submit"><?php echo esc_html($submit); ?></button>
		<p class="s-help-form__note"><?php echo esc_html(soul_t(['vi' => 'Soul phản hồi trong 1 ngày làm việc (T2–T7).', 'en' => 'Soul replies within 1 business day (Mon–Sat).'])); ?></p>
		<p class="soul-form-msg" hidden></p>
	</form>
	<?php
	return;
}

$submit = $submit !== '' ? $submit : soul_t(['vi' => 'Gửi thông tin', 'en' => 'Send details']);
$interests = $source === 'solutions'
	? [
		soul_t(['vi' => 'Nhân xanh', 'en' => 'Green beans']),
		soul_t(['vi' => 'Cà phê rang', 'en' => 'Roasted coffee']),
		soul_t(['vi' => 'Đào tạo', 'en' => 'Training']),
		soul_t(['vi' => 'Workshop & sự kiện', 'en' => 'Workshops & events']),
		soul_t(['vi' => 'Quà tặng doanh nghiệp', 'en' => 'Corporate gifts']),
	]
	: [
		soul_t(['vi' => 'Nhân xanh', 'en' => 'Green beans']),
		soul_t(['vi' => 'Cà phê rang', 'en' => 'Roasted coffee']),
		soul_t(['vi' => 'Đào tạo', 'en' => 'Training']),
		soul_t(['vi' => 'Phát triển menu & quầy bar', 'en' => 'Menu & bar development']),
	];
$wrap = get_block_wrapper_attributes(['class' => 's-home-form']);
// Avoid duplicate id=contact when section already anchors #contact (Coffee Solutions).
$form_wrap_id = $source === 'solutions' ? 'solutions-form' : 'contact';
?>
<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> id="<?php echo esc_attr($form_wrap_id); ?>">
	<h3><?php echo esc_html($title); ?></h3>
	<form class="soul-lead-form s-home-form__grid" data-soul-form="contact" data-source="<?php echo esc_attr($source); ?>" novalidate>
		<label><span><?php echo esc_html(soul_t(['vi' => 'Họ tên', 'en' => 'Full name'])); ?> <span class="req">*</span></span><input type="text" name="name" required autocomplete="name"></label>
		<label><span><?php echo esc_html(soul_t(['vi' => 'Tên doanh nghiệp', 'en' => 'Company'])); ?></span><input type="text" name="business" autocomplete="organization"></label>
		<label><span><?php echo esc_html(soul_t(['vi' => 'Email', 'en' => 'Email'])); ?> <span class="req">*</span></span><input type="email" name="email" required autocomplete="email"></label>
		<label><span><?php echo esc_html(soul_t(['vi' => 'Số điện thoại', 'en' => 'Phone'])); ?></span><input type="tel" name="phone" autocomplete="tel"></label>
		<fieldset class="s-home-form__full" style="margin:0;padding:0;border:0">
			<legend class="s-home-form__legend"><?php echo esc_html(soul_t(['vi' => 'Quan tâm đến', 'en' => 'Interested in'])); ?></legend>
			<div class="s-home-form__chips" data-component="chip-group" data-mode="multi" data-name="topic">
				<?php foreach ($interests as $it) : ?>
				<button type="button" data-value="<?php echo esc_attr($it); ?>" aria-pressed="false"><?php echo esc_html($it); ?></button>
				<?php endforeach; ?>
				<input type="hidden" name="topic" value="">
			</div>
		</fieldset>
		<label class="s-home-form__full"><span><?php echo esc_html(soul_t(['vi' => 'Nội dung cần trao đổi', 'en' => 'What would you like to discuss'])); ?></span><textarea name="message" rows="4"></textarea></label>
		<p class="soul-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<div class="s-home-form__actions">
			<button type="submit" class="s-home-form__submit"><?php echo esc_html($submit); ?></button>
			<p class="soul-form-msg" hidden></p>
		</div>
	</form>
</div>
