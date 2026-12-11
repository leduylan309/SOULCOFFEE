<?php
/**
 * @var array $attributes
 */

$label   = (string) ($attributes['label'] ?? __('Thêm vào giỏ', 'soul'));
$id      = (string) ($attributes['productId'] ?? '');
$name    = (string) ($attributes['productName'] ?? '');
$price   = (int) ($attributes['price'] ?? 0);
$img     = (string) ($attributes['imageUrl'] ?? '');
$type    = (string) ($attributes['productType'] ?? '');
$open    = ! empty($attributes['openDrawer']);
$variant = (string) ($attributes['variant'] ?? 'card');
$class   = $variant === 'soulful' ? 's-home-soulful__atc' : 's-home-card__atc';

$opts = [];
$url  = '';
$pid  = 0;

if ($id !== '' && function_exists('soul_shop_product_opts')) {
	if (ctype_digit($id)) {
		$pid = (int) $id;
	} else {
		$found = get_posts(
			[
				'post_type'      => 'soul_product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => 'soul_sku',
				'meta_value'     => $id,
			]
		);
		$pid = (int) ($found[0] ?? 0);
	}
	if ($pid > 0) {
		$opts = soul_shop_product_opts($pid);
		$url  = (string) get_permalink($pid);
		$meta = function_exists('soul_get_product_meta') ? soul_get_product_meta($pid) : [];
		if ($price <= 0 && ! empty($meta['price'])) {
			$price = (int) $meta['price'];
		}
		if ($name === '') {
			$name = get_the_title($pid);
		}
		if ($img === '' && has_post_thumbnail($pid)) {
			$img = (string) get_the_post_thumbnail_url($pid, 'medium_large');
		}
		if ($type === '' && function_exists('soul_shop_product_kind')) {
			$type = soul_shop_product_kind($pid);
		}
	}
}

$payload = wp_json_encode(
	[
		'id'    => $id !== '' ? $id : sanitize_title($name),
		'sku'   => $id !== '' ? $id : sanitize_title($name),
		'name'  => $name,
		'img'   => $img,
		'price' => $price,
		'type'  => $type,
		'opts'  => $opts,
		'url'   => $url,
	],
	JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<button
	type="button"
	class="<?php echo esc_attr($class); ?>"
	data-component="add-to-cart"
	data-open-drawer="<?php echo $open ? 'true' : 'false'; ?>"
	data-product="<?php echo esc_attr((string) $payload); ?>"
><?php echo esc_html($label); ?></button>
