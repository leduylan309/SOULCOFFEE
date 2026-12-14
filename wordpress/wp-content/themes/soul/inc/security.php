<?php
/**
 * Light harden: honeypot + REST throttle + auth-specific limits.
 *
 * @package Soul
 */

declare(strict_types=1);

/**
 * Allow form controls in post content (Home contact / newsletter patterns).
 *
 * @param array<string, array<string, bool>> $tags
 * @return array<string, array<string, bool>>
 */
add_filter('wp_kses_allowed_html', static function (array $tags, string $context): array {
	if ($context !== 'post') {
		return $tags;
	}
	$input_atts = [
		'type' => true, 'name' => true, 'id' => true, 'value' => true, 'placeholder' => true,
		'required' => true, 'autocomplete' => true, 'tabindex' => true, 'class' => true,
		'aria-hidden' => true, 'aria-label' => true, 'aria-pressed' => true, 'disabled' => true,
		'checked' => true, 'readonly' => true, 'min' => true, 'max' => true, 'step' => true,
		'rows' => true, 'cols' => true, 'maxlength' => true, 'pattern' => true, 'inputmode' => true,
	];
	$tags['input'] = array_merge($tags['input'] ?? [], $input_atts);
	$tags['form'] = array_merge($tags['form'] ?? [], [
		'action' => true, 'method' => true, 'class' => true, 'id' => true, 'novalidate' => true,
		'data-*' => true,
	]);
	$tags['textarea'] = array_merge($tags['textarea'] ?? [], [
		'name' => true, 'id' => true, 'rows' => true, 'cols' => true, 'class' => true,
		'required' => true, 'placeholder' => true, 'autocomplete' => true,
	]);
	$tags['button'] = array_merge($tags['button'] ?? [], [
		'type' => true, 'name' => true, 'value' => true, 'class' => true, 'id' => true,
		'disabled' => true, 'aria-label' => true, 'aria-pressed' => true, 'data-*' => true,
	]);
	$tags['label'] = array_merge($tags['label'] ?? [], [
		'for' => true, 'class' => true,
	]);
	$tags['fieldset'] = array_merge($tags['fieldset'] ?? [], ['class' => true, 'style' => true]);
	$tags['legend'] = array_merge($tags['legend'] ?? [], ['class' => true, 'style' => true]);
	return $tags;
}, 10, 2);

/**
 * @return true|\WP_Error
 */
function soul_rest_rate_limit(string $bucket, int $max, int $window_seconds) {
	$ip  = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR'])) : '0';
	$key = 'soul_rl_' . md5($ip . '|' . $bucket);
	$n   = (int) get_transient($key);
	if ($n >= $max) {
		return new \WP_Error('soul_rate', __('Too many requests. Try again later.', 'soul'), ['status' => 429]);
	}
	set_transient($key, $n + 1, $window_seconds);
	return true;
}

/**
 * @return true|\WP_Error
 */
function soul_rest_guard(\WP_REST_Request $request) {
	$hp = (string) ($request->get_param('website') ?? '');
	if ($hp === '') {
		$json = $request->get_json_params();
		if (is_array($json)) {
			$hp = (string) ($json['website'] ?? '');
		}
	}
	if ($hp !== '') {
		return new \WP_Error('soul_spam', __('Rejected.', 'soul'), ['status' => 400]);
	}

	if (function_exists('soul_recaptcha_verify_request')) {
		$rc = soul_recaptcha_verify_request($request);
		if (is_wp_error($rc)) {
			return $rc;
		}
	}

	$route = $request->get_route();
	$window = 15 * MINUTE_IN_SECONDS;

	// Auth-specific stricter IP limits.
	if ($route === '/soul/v1/auth/login') {
		return soul_rest_rate_limit('auth_login', 20, $window);
	}
	if (in_array($route, ['/soul/v1/auth/register', '/soul/v1/auth/recover', '/soul/v1/auth/reset'], true)) {
		return soul_rest_rate_limit('auth_' . md5($route), 5, $window);
	}

	// Default public form throttle.
	return soul_rest_rate_limit($route, 12, 10 * MINUTE_IN_SECONDS);
}

add_filter('rest_pre_dispatch', static function ($result, $server, $request) {
	if (! $request instanceof WP_REST_Request) {
		return $result;
	}
	$route = $request->get_route();
	$guarded = [
		'/soul/v1/checkout',
		'/soul/v1/newsletter',
		'/soul/v1/contact',
		'/soul/v1/order-lookup',
		'/soul/v1/auth/login',
		'/soul/v1/auth/register',
		'/soul/v1/auth/recover',
		'/soul/v1/auth/reset',
	];
	$guarded_prefix = [
		'/soul/v1/account/',
	];
	$needs_guard = in_array($route, $guarded, true);
	if (! $needs_guard) {
		foreach ($guarded_prefix as $prefix) {
			if (str_starts_with($route, $prefix)) {
				$needs_guard = true;
				break;
			}
		}
	}
	if (! $needs_guard) {
		return $result;
	}
	if ($request->get_method() !== 'POST') {
		return $result;
	}
	$check = soul_rest_guard($request);
	return is_wp_error($check) ? $check : $result;
}, 10, 3);
