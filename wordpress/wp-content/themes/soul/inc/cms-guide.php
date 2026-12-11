<?php
/**
 * Hướng dẫn Soul — in-admin CMS Guide (vi-only).
 *
 * @package Soul
 */

declare(strict_types=1);

/**
 * @return list<array{slug:string,title:string,cap:string,file:string}>
 */
function soul_guide_chapters(): array {
	return [
		[
			'slug'  => 'soul-guide',
			'title' => __( 'Tổng quan', 'soul' ),
			'cap'   => 'edit_posts',
			'file'  => 'overview.php',
		],
		[
			'slug'  => 'soul-guide-blog',
			'title' => __( 'Bài viết', 'soul' ),
			'cap'   => 'edit_posts',
			'file'  => 'blog.php',
		],
		[
			'slug'  => 'soul-guide-pages',
			'title' => __( 'Trang & Patterns', 'soul' ),
			'cap'   => 'edit_posts',
			'file'  => 'pages.php',
		],
		[
			'slug'  => 'soul-guide-products',
			'title' => __( 'Sản phẩm', 'soul' ),
			'cap'   => 'edit_posts',
			'file'  => 'products.php',
		],
		[
			'slug'  => 'soul-guide-spaces',
			'title' => __( 'Spaces', 'soul' ),
			'cap'   => 'edit_posts',
			'file'  => 'spaces.php',
		],
		[
			'slug'  => 'soul-guide-orders',
			'title' => __( 'Đơn hàng & CRM', 'soul' ),
			'cap'   => 'edit_posts',
			'file'  => 'orders.php',
		],
		[
			'slug'  => 'soul-guide-menus',
			'title' => __( 'Menu', 'soul' ),
			'cap'   => 'edit_theme_options',
			'file'  => 'menus.php',
		],
		[
			'slug'  => 'soul-guide-languages',
			'title' => __( 'Ngôn ngữ', 'soul' ),
			'cap'   => 'edit_posts',
			'file'  => 'languages.php',
		],
		[
			'slug'  => 'soul-guide-settings',
			'title' => __( 'SOUL Settings', 'soul' ),
			'cap'   => 'manage_options',
			'file'  => 'settings.php',
		],
	];
}

function soul_guide_shots_dir(): string {
	return SOUL_DIR . '/assets/cms-guide/shots';
}

function soul_guide_shots_uri(): string {
	return SOUL_URI . '/assets/cms-guide/shots';
}

/**
 * @return array<string,list<array{n:int,label:string,top?:float,left?:float}>>
 */
function soul_guide_legends(): array {
	static $cache = null;
	if ( $cache !== null ) {
		return $cache;
	}
	$path = SOUL_DIR . '/assets/cms-guide/legends.json';
	if ( ! is_readable( $path ) ) {
		$cache = [];
		return $cache;
	}
	$raw = json_decode( (string) file_get_contents( $path ), true );
	$cache = is_array( $raw ) ? $raw : [];
	return $cache;
}

/**
 * @return array<string,list<array{n?:int,top?:float,left?:float}>>
 */
function soul_guide_hotspots(): array {
	static $cache = null;
	if ( $cache !== null ) {
		return $cache;
	}
	$path = SOUL_DIR . '/assets/cms-guide/hotspots.json';
	if ( ! is_readable( $path ) ) {
		$cache = [];
		return $cache;
	}
	$raw = json_decode( (string) file_get_contents( $path ), true );
	$cache = is_array( $raw ) ? $raw : [];
	return $cache;
}

add_action(
	'admin_menu',
	static function (): void {
		add_menu_page(
			__( 'Hướng dẫn Soul', 'soul' ),
			__( 'Hướng dẫn Soul', 'soul' ),
			'edit_posts',
			'soul-guide',
			'soul_guide_render_page',
			'dashicons-book-alt',
			58
		);

		$first = true;
		foreach ( soul_guide_chapters() as $ch ) {
			$parent = 'soul-guide';
			$title  = $ch['title'];
			$slug   = $ch['slug'];
			$cap    = $ch['cap'];
			if ( $first ) {
				add_submenu_page( $parent, $title, $title, $cap, $slug, 'soul_guide_render_page' );
				$first = false;
				continue;
			}
			add_submenu_page( $parent, $title, $title, $cap, $slug, 'soul_guide_render_page' );
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( $page === '' || ! str_starts_with( $page, 'soul-guide' ) ) {
			return;
		}
		wp_enqueue_style(
			'soul-cms-guide',
			SOUL_URI . '/assets/cms-guide/guide.css',
			[],
			SOUL_VERSION
		);
	}
);

function soul_guide_current_chapter(): ?array {
	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : 'soul-guide';
	foreach ( soul_guide_chapters() as $ch ) {
		if ( $ch['slug'] === $page ) {
			return $ch;
		}
	}
	return soul_guide_chapters()[0] ?? null;
}

function soul_guide_render_page(): void {
	$ch = soul_guide_current_chapter();
	if ( ! $ch || ! current_user_can( $ch['cap'] ) ) {
		wp_die( esc_html__( 'Bạn không có quyền xem chương này.', 'soul' ) );
	}
	$file = SOUL_DIR . '/inc/cms-guide/' . $ch['file'];
	?>
	<div class="wrap soul-guide">
		<p class="soul-guide__eyebrow"><?php esc_html_e( 'Hướng dẫn Soul', 'soul' ); ?></p>
		<?php soul_guide_nav(); ?>
		<div class="soul-guide__body">
			<?php
			if ( is_readable( $file ) ) {
				require $file;
			} else {
				echo '<p>' . esc_html__( 'Chương chưa sẵn sàng.', 'soul' ) . '</p>';
			}
			?>
		</div>
	</div>
	<?php
}

function soul_guide_nav(): void {
	$cur = soul_guide_current_chapter();
	$cur_slug = $cur['slug'] ?? '';
	echo '<nav class="soul-guide__nav" aria-label="' . esc_attr__( 'Chương hướng dẫn', 'soul' ) . '">';
	foreach ( soul_guide_chapters() as $ch ) {
		if ( ! current_user_can( $ch['cap'] ) ) {
			continue;
		}
		$url = admin_url( 'admin.php?page=' . $ch['slug'] );
		$cls = $ch['slug'] === $cur_slug ? ' is-current' : '';
		printf(
			'<a class="soul-guide__pill%s" href="%s">%s</a>',
			esc_attr( $cls ),
			esc_url( $url ),
			esc_html( $ch['title'] )
		);
	}
	echo '</nav>';
}

/**
 * @param list<array{id:string,label:string}> $items
 */
function soul_guide_toc( array $items ): void {
	if ( $items === [] ) {
		return;
	}
	echo '<div class="soul-guide__toc"><strong>' . esc_html__( 'Trong chương này', 'soul' ) . '</strong><ol>';
	foreach ( $items as $item ) {
		printf(
			'<li><a href="#%s">%s</a></li>',
			esc_attr( $item['id'] ),
			esc_html( $item['label'] )
		);
	}
	echo '</ol></div>';
}

function soul_guide_open( string $url, string $label = '' ): void {
	if ( $label === '' ) {
		$label = __( 'Mở màn hình này', 'soul' );
	}
	printf(
		'<p class="soul-guide__open"><a class="button button-primary" href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
		esc_url( $url ),
		esc_html( $label )
	);
}

/**
 * @param list<array{n?:int,top?:float,left?:float}> $fallback_hotspots
 */
function soul_guide_shot( string $file, array $fallback_hotspots = [] ): void {
	$path = soul_guide_shots_dir() . '/' . $file;
	$legends = soul_guide_legends();
	$hotspots_map = soul_guide_hotspots();
	$legend = isset( $legends[ $file ] ) && is_array( $legends[ $file ] ) ? $legends[ $file ] : [];

	if ( ! is_readable( $path ) ) {
		echo '<figure class="soul-guide__shot soul-guide__shot--pending">';
		echo '<div class="soul-guide__pending">' . esc_html( sprintf( /* translators: %s filename */ __( 'Screenshot đang chờ: %s', 'soul' ), $file ) ) . '</div>';
		if ( $legend !== [] ) {
			soul_guide_legend_list( $legend );
		}
		echo '</figure>';
		return;
	}

	$ver = (string) filemtime( $path );
	$src = soul_guide_shots_uri() . '/' . rawurlencode( $file ) . '?v=' . $ver;

	$use_css_dots = false;
	$dots         = [];
	if ( array_key_exists( $file, $hotspots_map ) ) {
		$hs = $hotspots_map[ $file ];
		if ( is_array( $hs ) && $hs !== [] ) {
			$use_css_dots = true;
			$dots         = $hs;
		}
		// empty array = numbers baked into PNG
	} elseif ( $fallback_hotspots !== [] ) {
		$use_css_dots = true;
		$dots         = $fallback_hotspots;
	}

	echo '<figure class="soul-guide__shot">';
	echo '<div class="soul-guide__frame">';
	printf( '<img src="%s" alt="" loading="lazy">', esc_url( $src ) );
	if ( $use_css_dots ) {
		foreach ( $dots as $d ) {
			if ( ! is_array( $d ) ) {
				continue;
			}
			$n = (int) ( $d['n'] ?? 0 );
			$t = (float) ( $d['top'] ?? 0 );
			$l = (float) ( $d['left'] ?? 0 );
			if ( $n <= 0 ) {
				continue;
			}
			printf(
				'<span class="soul-guide__dot" style="top:%s%%;left:%s%%">%d</span>',
				esc_attr( (string) $t ),
				esc_attr( (string) $l ),
				$n
			);
		}
	}
	echo '</div>';
	if ( $legend !== [] ) {
		soul_guide_legend_list( $legend );
	}
	echo '</figure>';
}

/**
 * @param list<array{n?:int|string,label?:string}> $legend
 */
function soul_guide_legend_list( array $legend ): void {
	echo '<figcaption class="soul-guide__legend"><ol>';
	foreach ( $legend as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$n = (int) ( $row['n'] ?? 0 );
		$label = (string) ( $row['label'] ?? '' );
		if ( $label === '' ) {
			continue;
		}
		printf( '<li value="%d">%s</li>', $n > 0 ? $n : 1, esc_html( $label ) );
	}
	echo '</ol></figcaption>';
}

/**
 * vi-only: $title_vi / $result_vi unused (secondary empty).
 *
 * @param list<string> $actions
 * @param list<array{n?:int,top?:float,left?:float}> $hotspots
 */
function soul_guide_step(
	string $id,
	string $title,
	string $title_secondary,
	array $actions,
	string $result,
	string $result_secondary,
	string $shot_file,
	array $hotspots = []
): void {
	echo '<section class="soul-guide__step" id="' . esc_attr( $id ) . '">';
	echo '<h2 class="soul-guide__step-title">' . esc_html( $title ) . '</h2>';
	if ( $title_secondary !== '' ) {
		echo '<p class="soul-guide__secondary">' . esc_html( $title_secondary ) . '</p>';
	}
	if ( $actions !== [] ) {
		echo '<ol class="soul-guide__actions">';
		foreach ( $actions as $a ) {
			echo '<li>' . wp_kses_post( $a ) . '</li>';
		}
		echo '</ol>';
	}
	if ( $shot_file !== '' ) {
		soul_guide_shot( $shot_file, $hotspots );
	}
	if ( $result !== '' ) {
		echo '<p class="soul-guide__result"><strong>' . esc_html__( 'Kết quả mong đợi:', 'soul' ) . '</strong> ' . esc_html( $result ) . '</p>';
		if ( $result_secondary !== '' ) {
			echo '<p class="soul-guide__secondary">' . esc_html( $result_secondary ) . '</p>';
		}
	}
	echo '</section>';
}
