<?php
/**
 * Home fidelity asset helpers.
 *
 * @package Soul
 */

declare(strict_types=1);

function soul_img(string $rel): string {
	return esc_url(SOUL_URI . '/assets/images/' . ltrim($rel, '/'));
}

function soul_home_shop_url(): string {
	return esc_url(get_post_type_archive_link('soul_product') ?: home_url('/products/'));
}

function soul_home_term_url(string $slug): string {
	$t = get_term_by('slug', $slug, 'soul_collection');
	if ($t instanceof WP_Term) {
		if (function_exists('pll_get_term') && function_exists('pll_current_language')) {
			$lang = pll_current_language('slug');
			if (is_string($lang) && $lang !== '') {
				$tr = pll_get_term((int) $t->term_id, $lang);
				if ($tr) {
					$translated = get_term((int) $tr, 'soul_collection');
					if ($translated instanceof WP_Term) {
						$t = $translated;
					}
				}
			}
		}
		$link = get_term_link($t);
		if (! is_wp_error($link)) {
			return esc_url($link);
		}
	}
	return soul_home_shop_url();
}
