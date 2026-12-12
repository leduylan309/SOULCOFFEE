<?php
/**
 * Marketing popup — Soul Settings → Marketing.
 *
 * @package Soul
 */

declare(strict_types=1);

/**
 * @return array{
 *   enabled:bool,image_id:int,image_url:string,url:string,
 *   start:string,end:string,freq:string,days:int
 * }
 */
function soul_marketing_popup_settings(): array {
	$raw = get_option( 'soul_marketing_popup', [] );
	if ( ! is_array( $raw ) ) {
		$raw = [];
	}
	$image_id  = max( 0, (int) ( $raw['image_id'] ?? 0 ) );
	$image_url = $image_id > 0 ? (string) wp_get_attachment_image_url( $image_id, 'large' ) : '';
	if ( $image_url === '' ) {
		$image_url = esc_url_raw( (string) ( $raw['image_url'] ?? '' ) );
	}
	$freq = sanitize_key( (string) ( $raw['freq'] ?? 'session' ) );
	if ( ! in_array( $freq, [ 'session', 'days', 'always' ], true ) ) {
		$freq = 'session';
	}
	return [
		'enabled'   => ! empty( $raw['enabled'] ),
		'image_id'  => $image_id,
		'image_url' => $image_url,
		'url'       => esc_url_raw( (string) ( $raw['url'] ?? '' ) ),
		'start'     => sanitize_text_field( (string) ( $raw['start'] ?? '' ) ),
		'end'       => sanitize_text_field( (string) ( $raw['end'] ?? '' ) ),
		'freq'      => $freq,
		'days'      => max( 1, (int) ( $raw['days'] ?? 7 ) ),
	];
}

function soul_marketing_popup_is_active( array $s ): bool {
	if ( ! $s['enabled'] || $s['image_url'] === '' ) {
		return false;
	}
	$now = current_time( 'timestamp' );
	if ( $s['start'] !== '' ) {
		$start = strtotime( $s['start'] . ' 00:00:00' );
		if ( $start && $now < $start ) {
			return false;
		}
	}
	if ( $s['end'] !== '' ) {
		$end = strtotime( $s['end'] . ' 23:59:59' );
		if ( $end && $now > $end ) {
			return false;
		}
	}
	return true;
}

add_action(
	'admin_menu',
	static function (): void {
		add_submenu_page(
			'soul-settings',
			__( 'Marketing', 'soul' ),
			__( 'Marketing', 'soul' ),
			'manage_options',
			'soul-settings-marketing',
			'soul_marketing_popup_render_settings_page'
		);
	},
	6
);

add_action(
	'admin_init',
	static function (): void {
		register_setting(
			'soul_marketing_popup_group',
			'soul_marketing_popup',
			[
				'type'              => 'array',
				'sanitize_callback' => static function ( $input ): array {
					if ( ! is_array( $input ) ) {
						$input = [];
					}
					$freq = sanitize_key( (string) ( $input['freq'] ?? 'session' ) );
					if ( ! in_array( $freq, [ 'session', 'days', 'always' ], true ) ) {
						$freq = 'session';
					}
					return [
						'enabled'   => ! empty( $input['enabled'] ),
						'image_id'  => max( 0, (int) ( $input['image_id'] ?? 0 ) ),
						'image_url' => esc_url_raw( (string) ( $input['image_url'] ?? '' ) ),
						'url'       => esc_url_raw( (string) ( $input['url'] ?? '' ) ),
						'start'     => sanitize_text_field( (string) ( $input['start'] ?? '' ) ),
						'end'       => sanitize_text_field( (string) ( $input['end'] ?? '' ) ),
						'freq'      => $freq,
						'days'      => max( 1, (int) ( $input['days'] ?? 7 ) ),
					];
				},
			]
		);
	}
);

function soul_marketing_popup_render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = soul_marketing_popup_settings();
	if ( function_exists( 'soul_settings_tabs' ) ) {
		soul_settings_tabs( 'soul-settings-marketing' );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Marketing popup', 'soul' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'soul_marketing_popup_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Bật popup', 'soul' ); ?></th>
					<td><label><input type="checkbox" name="soul_marketing_popup[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Hiển thị trên front', 'soul' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Ảnh (attachment ID)', 'soul' ); ?></th>
					<td>
						<input type="number" class="small-text" name="soul_marketing_popup[image_id]" value="<?php echo esc_attr( (string) $s['image_id'] ); ?>" min="0">
						<p class="description"><?php esc_html_e( 'ID ảnh từ Media Library. Hoặc dán URL bên dưới.', 'soul' ); ?></p>
						<input type="url" class="regular-text" name="soul_marketing_popup[image_url]" value="<?php echo esc_attr( $s['image_url'] ); ?>" placeholder="https://…">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Link khi bấm', 'soul' ); ?></th>
					<td><input type="url" class="regular-text" name="soul_marketing_popup[url]" value="<?php echo esc_attr( $s['url'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Lịch', 'soul' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Bắt đầu', 'soul' ); ?> <input type="date" name="soul_marketing_popup[start]" value="<?php echo esc_attr( $s['start'] ); ?>"></label>
						<label style="margin-left:12px;"><?php esc_html_e( 'Kết thúc', 'soul' ); ?> <input type="date" name="soul_marketing_popup[end]" value="<?php echo esc_attr( $s['end'] ); ?>"></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tần suất', 'soul' ); ?></th>
					<td>
						<select name="soul_marketing_popup[freq]">
							<option value="session" <?php selected( $s['freq'], 'session' ); ?>><?php esc_html_e( 'Mỗi phiên trình duyệt', 'soul' ); ?></option>
							<option value="days" <?php selected( $s['freq'], 'days' ); ?>><?php esc_html_e( 'Mỗi N ngày', 'soul' ); ?></option>
							<option value="always" <?php selected( $s['freq'], 'always' ); ?>><?php esc_html_e( 'Mỗi lần tải trang', 'soul' ); ?></option>
						</select>
						<label style="margin-left:12px;"><?php esc_html_e( 'N ngày', 'soul' ); ?>
							<input type="number" class="small-text" name="soul_marketing_popup[days]" value="<?php echo esc_attr( (string) $s['days'] ); ?>" min="1">
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_filter(
	'soul_settings_tabs_list',
	static function ( array $tabs ): array {
		$tabs['soul-settings-marketing'] = __( 'Marketing', 'soul' );
		return $tabs;
	}
);

add_action(
	'wp_footer',
	static function (): void {
		if ( is_admin() ) {
			return;
		}
		$s = soul_marketing_popup_settings();
		if ( ! soul_marketing_popup_is_active( $s ) ) {
			return;
		}
		$payload = wp_json_encode(
			[
				'image' => $s['image_url'],
				'url'   => $s['url'],
				'freq'  => $s['freq'],
				'days'  => $s['days'],
			],
			JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		?>
		<div id="soul-mkt-popup" class="soul-mkt-popup" hidden data-soul-mkt="<?php echo esc_attr( (string) $payload ); ?>">
			<button type="button" class="soul-mkt-popup__scrim" data-soul-mkt-close aria-label="<?php echo esc_attr( soul_t( [ 'vi' => 'Đóng', 'en' => 'Close' ] ) ); ?>"></button>
			<div class="soul-mkt-popup__dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( soul_t( [ 'vi' => 'Thông báo', 'en' => 'Announcement' ] ) ); ?>">
				<button type="button" class="soul-mkt-popup__x" data-soul-mkt-close aria-label="<?php echo esc_attr( soul_t( [ 'vi' => 'Đóng', 'en' => 'Close' ] ) ); ?>">×</button>
				<?php if ( $s['url'] !== '' ) : ?>
					<a class="soul-mkt-popup__link" href="<?php echo esc_url( $s['url'] ); ?>">
						<img class="soul-mkt-popup__img" src="<?php echo esc_url( $s['image_url'] ); ?>" alt="">
					</a>
				<?php else : ?>
					<img class="soul-mkt-popup__img" src="<?php echo esc_url( $s['image_url'] ); ?>" alt="">
				<?php endif; ?>
			</div>
		</div>
		<style>
			.soul-mkt-popup{position:fixed;inset:0;z-index:12000;display:grid;place-items:center}
			.soul-mkt-popup[hidden]{display:none!important}
			.soul-mkt-popup__scrim{position:absolute;inset:0;border:0;background:rgba(39,41,45,.55);cursor:pointer}
			.soul-mkt-popup__dialog{position:relative;z-index:1;max-width:min(92vw,560px);max-height:90vh}
			.soul-mkt-popup__img{display:block;max-width:100%;max-height:85vh;height:auto}
			.soul-mkt-popup__x{position:absolute;top:8px;right:8px;width:36px;height:36px;border:0;border-radius:999px;background:#fff;color:#27292d;font-size:22px;line-height:1;cursor:pointer}
			.soul-mkt-popup__link{display:block}
		</style>
		<script>
		(() => {
		  const root = document.getElementById('soul-mkt-popup');
		  if (!root) return;
		  let cfg = {};
		  try { cfg = JSON.parse(root.getAttribute('data-soul-mkt') || '{}'); } catch (e) { return; }
		  const key = 'soul_mkt_popup_dismiss';
		  const now = Date.now();
		  const dismissed = (() => {
		    try {
		      if (cfg.freq === 'always') return false;
		      if (cfg.freq === 'session') return sessionStorage.getItem(key) === '1';
		      const raw = localStorage.getItem(key);
		      if (!raw) return false;
		      const until = Number(raw);
		      return until > now;
		    } catch (e) { return false; }
		  })();
		  if (dismissed) return;
		  const dismiss = () => {
		    root.hidden = true;
		    document.documentElement.classList.remove('is-scroll-locked');
		    try {
		      if (cfg.freq === 'session') sessionStorage.setItem(key, '1');
		      else if (cfg.freq === 'days') {
		        const days = Math.max(1, Number(cfg.days) || 7);
		        localStorage.setItem(key, String(now + days * 86400000));
		      }
		    } catch (e) {}
		  };
		  root.hidden = false;
		  document.documentElement.classList.add('is-scroll-locked');
		  root.querySelectorAll('[data-soul-mkt-close]').forEach((el) => el.addEventListener('click', dismiss));
		  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') dismiss(); });
		})();
		</script>
		<?php
	},
	40
);
