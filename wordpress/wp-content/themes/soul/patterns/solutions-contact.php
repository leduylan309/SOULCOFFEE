<?php
/**
 * Title: Solutions — 05 Contact
 * Slug: soul/solutions-contact
 * Categories: soul-connect
 */
$contacts = [
	[soul_t(['vi' => 'Hotline Soul Specialty Coffee', 'en' => 'Hotline Soul Specialty Coffee']), '0987 592 220', 'tel:0987592220'],
	[soul_t(['vi' => 'Soul Fine Robusta', 'en' => 'Soul Fine Robusta']), '0908 267 710', 'tel:0908267710'],
	[soul_t(['vi' => 'Email', 'en' => 'Email']), 'contact@soulcoffee.vn', 'mailto:contact@soulcoffee.vn'],
	[soul_t(['vi' => 'Zalo', 'en' => 'Zalo']), 'soulspecialtycoffee', 'https://zalo.me/soulspecialtycoffee'],
];
$eye     = soul_t(['vi' => 'Liên hệ hợp tác', 'en' => 'Partner with us']);
$title   = soul_t(['vi' => 'Bắt đầu cùng Soul', 'en' => 'Start with Soul']);
$body    = soul_t([
	'vi' => 'Cho chúng tôi biết bạn đang tìm kiếm điều gì. Đội ngũ Soul sẽ liên hệ lại để tư vấn và gửi mẫu phù hợp.',
	'en' => 'Tell us what you are looking for. The Soul team will follow up with advice and suitable samples.',
]);
$submit  = soul_t(['vi' => 'Gửi thông tin', 'en' => 'Send details']);
$form_t  = soul_t(['vi' => 'Form liên hệ', 'en' => 'Contact form']);
?>
<!-- wp:group {"align":"full","className":"s-sol-ct is-style-surface-paper","anchor":"contact","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull s-sol-ct is-style-surface-paper" id="contact"><!-- wp:columns {"className":"s-sol-ct__grid"} -->
<div class="wp-block-columns s-sol-ct__grid"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"s-sol-ct__copy","layout":{"type":"default"}} -->
<div class="wp-block-group s-sol-ct__copy"><!-- wp:paragraph {"className":"s-sol-eye s-sol-eye--bar"} -->
<p class="s-sol-eye s-sol-eye--bar"><?php echo esc_html($eye); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"s-sol-ct__title"} -->
<h2 class="wp-block-heading s-sol-ct__title"><?php echo esc_html($title); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"s-sol-ct__body"} -->
<p class="s-sol-ct__body"><?php echo esc_html($body); ?></p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"s-sol-ct__contacts","layout":{"type":"default"}} -->
<div class="wp-block-group s-sol-ct__contacts">
<?php foreach ($contacts as $c) : ?>
<!-- wp:paragraph {"className":"s-sol-ct__row"} -->
<p class="s-sol-ct__row"><a href="<?php echo esc_url($c[2]); ?>"><span><span class="s-sol-ct__k"><?php echo esc_html($c[0]); ?></span><span class="s-sol-ct__v"><?php echo esc_html($c[1]); ?></span></span><span class="s-sol-arrow" aria-hidden="true">↗</span></a></p>
<!-- /wp:paragraph -->
<?php endforeach; ?>
</div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"s-sol-ct__form-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group s-sol-ct__form-wrap"><!-- wp:soul/lead-form {"kind":"contact","title":<?php echo wp_json_encode($form_t, JSON_UNESCAPED_UNICODE); ?>,"source":"solutions","submitLabel":<?php echo wp_json_encode($submit, JSON_UNESCAPED_UNICODE); ?>} /--></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
