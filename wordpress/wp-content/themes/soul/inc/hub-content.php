<?php
/**
 * Editable hub copy for Spaces archive (+ helpers).
 *
 * Spaces CPT archive reads title/intro from a linked Page (Polylang VI/EN).
 * Blog listing uses page_for_posts (see soul_blog_listing_context).
 *
 * @package Soul
 */

declare(strict_types=1);

/**
 * Option key storing Spaces hub page ID (default language).
 */
function soul_spaces_hub_page_option(): string {
	return 'soul_spaces_hub_page_id';
}

/**
 * Resolve Spaces hub page for current language.
 */
function soul_spaces_hub_page(): ?WP_Post {
	$id = (int) get_option( soul_spaces_hub_page_option(), 0 );
	if ( $id <= 0 ) {
		$found = get_page_by_path( 'spaces' );
		if ( ! $found ) {
			$found = get_page_by_path( 'cua-hang' );
		}
		if ( $found instanceof WP_Post ) {
			$id = (int) $found->ID;
		}
	}
	if ( $id <= 0 ) {
		return null;
	}
	if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$lang = pll_current_language( 'slug' );
		if ( is_string( $lang ) && $lang !== '' ) {
			$tr = pll_get_post( $id, $lang );
			if ( $tr ) {
				$id = (int) $tr;
			}
		}
	}
	$post = get_post( $id );
	return $post instanceof WP_Post ? $post : null;
}

/**
 * @return array{title:string,intro:string,eyebrow:string,crumb:string}
 */
function soul_spaces_hub_copy(): array {
	$title = soul_t(
		[
			'vi' => 'Tìm Soul khắp Việt Nam',
			'en' => 'Find Soul across Vietnam',
		]
	);
	$intro = soul_t(
		[
			'vi' => 'Năm không gian, mỗi nơi một nhịp riêng: từ vùng nguyên liệu Buôn Ma Thuột đến Sài Gòn, Hà Nội, Đà Nẵng và Bà Nà. Cùng chung một điều: cà phê Việt ở trung tâm trải nghiệm.',
			'en' => 'Five spaces, each with its own rhythm: from Buon Ma Thuot’s origin lands to Saigon, Hanoi, Da Nang and Ba Na. One shared focus — Vietnamese coffee at the heart of the experience.',
		]
	);
	$eyebrow = 'Soul Specialty Coffee';
	$crumb   = soul_t( [ 'vi' => 'Cửa hàng', 'en' => 'Spaces' ] );

	$page = soul_spaces_hub_page();
	if ( $page ) {
		if ( $page->post_title !== '' ) {
			$title = $page->post_title;
		}
		$ex = trim( wp_strip_all_tags( (string) $page->post_excerpt ) );
		if ( $ex === '' && $page->post_content !== '' && preg_match( '/<p[^>]*>(.*?)<\/p>/s', $page->post_content, $m ) ) {
			$ex = trim( wp_strip_all_tags( $m[1] ) );
		}
		if ( $ex !== '' ) {
			$intro = $ex;
		}
		$eye = (string) get_post_meta( $page->ID, 'soul_hub_eyebrow', true );
		if ( $eye !== '' ) {
			$eyebrow = $eye;
		}
	}

	return compact( 'title', 'intro', 'eyebrow', 'crumb' );
}

/**
 * Ensure a Spaces hub page exists and is linked (VI + EN stub).
 */
function soul_ensure_spaces_hub_page(): int {
	$id = (int) get_option( soul_spaces_hub_page_option(), 0 );
	if ( $id > 0 && get_post( $id ) ) {
		return $id;
	}

	$id = wp_insert_post(
		[
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Tìm Soul khắp Việt Nam',
			'post_name'    => 'spaces',
			'post_excerpt' => 'Năm không gian, mỗi nơi một nhịp riêng: từ vùng nguyên liệu Buôn Ma Thuột đến Sài Gòn, Hà Nội, Đà Nẵng và Bà Nà. Cùng chung một điều: cà phê Việt ở trung tâm trải nghiệm.',
			'post_content' => '<!-- wp:paragraph --><p>Năm không gian, mỗi nơi một nhịp riêng: từ vùng nguyên liệu Buôn Ma Thuột đến Sài Gòn, Hà Nội, Đà Nẵng và Bà Nà. Cùng chung một điều: cà phê Việt ở trung tâm trải nghiệm.</p><!-- /wp:paragraph -->',
		],
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	$id = (int) $id;
	update_option( soul_spaces_hub_page_option(), $id, false );
	update_post_meta( $id, 'soul_hub_eyebrow', 'Soul Specialty Coffee' );

	if ( function_exists( 'soul_pll_set_post_lang' ) ) {
		soul_pll_set_post_lang( $id, 'vi' );
	}
	if ( function_exists( 'soul_pll_duplicate_post_to_en' ) ) {
		$en = soul_pll_duplicate_post_to_en( $id, 'Find Soul across Vietnam' );
		if ( $en > 0 ) {
			wp_update_post(
				[
					'ID'           => $en,
					'post_excerpt' => 'Five spaces, each with its own rhythm: from Buon Ma Thuot’s origin lands to Saigon, Hanoi, Da Nang and Ba Na. One shared focus — Vietnamese coffee at the heart of the experience.',
				]
			);
			update_post_meta( $en, 'soul_hub_eyebrow', 'Soul Specialty Coffee' );
		}
	}

	return $id;
}

add_action(
	'admin_init',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_option( 'soul_spaces_hub_bootstrapped_v1' ) ) {
			return;
		}
		soul_ensure_spaces_hub_page();
		update_option( 'soul_spaces_hub_bootstrapped_v1', 1, false );
	},
	30
);

/** Meta box on Pages: hub eyebrow (Spaces / Blog). */
add_action(
	'add_meta_boxes',
	static function (): void {
		add_meta_box(
			'soul_hub_fields',
			__( 'Soul hub labels', 'soul' ),
			static function ( WP_Post $post ): void {
				$eye = (string) get_post_meta( $post->ID, 'soul_hub_eyebrow', true );
				if ( $eye === '' ) {
					$eye = (string) get_post_meta( $post->ID, 'soul_blog_eyebrow', true );
				}
				wp_nonce_field( 'soul_hub_fields', 'soul_hub_fields_nonce' );
				echo '<p><label for="soul_hub_eyebrow"><strong>' . esc_html__( 'Eyebrow / nhãn nhỏ trên tiêu đề', 'soul' ) . '</strong></label></p>';
				echo '<input type="text" class="widefat" id="soul_hub_eyebrow" name="soul_hub_eyebrow" value="' . esc_attr( $eye ) . '" />';
				echo '<p class="description">' . esc_html__( 'Dùng cho trang hub Spaces hoặc Blog (page_for_posts). Tiêu đề = Title; đoạn intro = Excerpt (hoặc đoạn đầu nội dung).', 'soul' ) . '</p>';
			},
			'page',
			'side',
			'default'
		);
	}
);

add_action(
	'save_post_page',
	static function ( int $post_id ): void {
		if ( ! isset( $_POST['soul_hub_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['soul_hub_fields_nonce'] ) ), 'soul_hub_fields' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$eye = sanitize_text_field( wp_unslash( (string) ( $_POST['soul_hub_eyebrow'] ?? '' ) ) );
		update_post_meta( $post_id, 'soul_hub_eyebrow', $eye );
		update_post_meta( $post_id, 'soul_blog_eyebrow', $eye );
	}
);
