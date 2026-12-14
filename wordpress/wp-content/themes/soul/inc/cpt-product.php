<?php
/**
 * Product CPT + collection taxonomy.
 *
 * @package Soul
 */

declare(strict_types=1);

add_action('init', static function (): void {
	register_post_type('soul_product', [
		'labels' => [
			'name'          => __('Products', 'soul'),
			'singular_name' => __('Product', 'soul'),
			'add_new_item'  => __('Add Product', 'soul'),
			'edit_item'     => __('Edit Product', 'soul'),
		],
		'public'            => true,
		'has_archive'       => true,
		'show_in_nav_menus' => true,
		'rewrite'           => ['slug' => 'products', 'with_front' => false],
		'menu_icon'         => 'dashicons-carrot',
		'show_in_rest'      => true,
		'supports'     => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'],
		/** Editor = cột phải mô tả only (cột trái «Về sản phẩm» nằm PHP front). */
		'template'      => [
			[
				'core/paragraph',
				[
					'placeholder' => __('Chèn pattern Shop (Lead, Ảnh, Split, Slideshow…) — chỉ cột phải PDP.', 'soul'),
					'className'   => 's-shop-story__p',
				],
			],
		],
		'template_lock' => false,
	]);

	register_taxonomy('soul_collection', 'soul_product', [
		'labels' => [
			'name'          => __('Collections', 'soul'),
			'singular_name' => __('Collection', 'soul'),
		],
		'public'            => true,
		'hierarchical'      => true,
		'show_in_nav_menus' => true,
		'rewrite'           => ['slug' => 'collections', 'with_front' => false],
		'show_in_rest'      => true,
		'show_admin_column' => true,
	]);
});

/**
 * Default variant groups for admin metabox seed (not injected into meta until Update).
 *
 * @return list<array{id:string,label:string,values:list<array{0:string,1:string,2:float}>}>
 */
function soul_product_default_variant_groups(): array {
	return [
		[
			'id'     => 'w',
			'label'  => 'Trọng lượng',
			'values' => [
				[ '200', '200 g', 1.0 ],
				[ '500', '500 g', 2.3 ],
			],
		],
		[
			'id'     => 'g',
			'label'  => 'Phân loại',
			'values' => [
				[ 'whole', 'Nguyên hạt', 1.0 ],
				[ 'ground', 'Xay sẵn', 1.0 ],
			],
		],
	];
}

/**
 * Saved soul_variants with at least one value per kept group.
 *
 * @return list<array{id:string,label:string,values:list<array{0:string,1:string,2:float}>}>
 */
function soul_product_variants_from_meta( int $post_id ): array {
	$raw = (string) get_post_meta( $post_id, 'soul_variants', true );
	if ( $raw === '' ) {
		return [];
	}
	$decoded = json_decode( $raw, true );
	if ( ! is_array( $decoded ) || $decoded === [] ) {
		return [];
	}
	$out = [];
	foreach ( $decoded as $group ) {
		if ( ! is_array( $group ) ) {
			continue;
		}
		$id    = sanitize_key( (string) ( $group['id'] ?? '' ) );
		$label = sanitize_text_field( (string) ( $group['label'] ?? '' ) );
		if ( $id === '' ) {
			continue;
		}
		$values = [];
		$rows   = $group['values'] ?? [];
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$slug = sanitize_text_field( (string) ( $row[0] ?? '' ) );
				$vl   = sanitize_text_field( (string) ( $row[1] ?? '' ) );
				$mult = isset( $row[2] ) ? (float) $row[2] : 0.0;
				if ( $slug === '' && $vl === '' ) {
					continue;
				}
				if ( $slug === '' ) {
					$slug = sanitize_title( $vl !== '' ? $vl : 'opt' );
				}
				if ( $vl === '' ) {
					$vl = $slug;
				}
				if ( $mult < 0 ) {
					$mult = 0.0;
				}
				$values[] = [ $slug, $vl, $mult ];
			}
		}
		if ( $values === [] ) {
			continue;
		}
		$out[] = [
			'id'     => $id,
			'label'  => $label !== '' ? $label : $id,
			'values' => $values,
		];
	}
	return $out;
}

/**
 * Sanitize PDP specs rows from POST / JSON.
 *
 * @param mixed $raw
 * @return list<array{0:string,1:string}>
 */
function soul_sanitize_product_specs( $raw ): array {
	if ( ! is_array( $raw ) ) {
		return [];
	}
	$out = [];
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$label = sanitize_text_field( (string) ( $row['label'] ?? $row[0] ?? '' ) );
		$value = sanitize_text_field( (string) ( $row['value'] ?? $row[1] ?? '' ) );
		if ( $label === '' && $value === '' ) {
			continue;
		}
		if ( $label === '' ) {
			$label = $value;
		}
		$out[] = [ $label, $value ];
	}
	return $out;
}

/**
 * Saved soul_specs rows (label + value).
 *
 * @return list<array{0:string,1:string}>
 */
function soul_product_specs_from_meta( int $post_id ): array {
	$raw = (string) get_post_meta( $post_id, 'soul_specs', true );
	if ( $raw === '' ) {
		return [];
	}
	$decoded = json_decode( $raw, true );
	if ( ! is_array( $decoded ) || $decoded === [] ) {
		return [];
	}
	return soul_sanitize_product_specs( $decoded );
}

/**
 * Persistable shape for soul_specs JSON.
 *
 * @param list<array{0:string,1:string}> $rows
 * @return list<array{label:string,value:string}>
 */
function soul_product_specs_to_storage( array $rows ): array {
	$out = [];
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$label = sanitize_text_field( (string) ( $row[0] ?? '' ) );
		$value = sanitize_text_field( (string) ( $row[1] ?? '' ) );
		if ( $label === '' && $value === '' ) {
			continue;
		}
		$out[] = [
			'label' => $label !== '' ? $label : $value,
			'value' => $value,
		];
	}
	return $out;
}

/**
 * @return array{
 *   price:int,sku:string,in_stock:bool,quote_only:bool,notes:string,
 *   meta_chain:string,badge:string,
 *   elevation:string,season:string,farmer:string,crop_label:string,
 *   specs:list<array{0:string,1:string}>,
 *   variants:array<int,array{id:string,label:string,values:array<int,array{0:string,1:string,2:float}>}>
 * }
 */
function soul_get_product_meta(int $post_id): array {
	return [
		'price'      => (int) get_post_meta($post_id, 'soul_price', true),
		'sku'        => (string) get_post_meta($post_id, 'soul_sku', true),
		'in_stock'   => get_post_meta($post_id, 'soul_in_stock', true) !== '0',
		'quote_only' => get_post_meta($post_id, 'soul_quote_only', true) === '1',
		'notes'      => (string) get_post_meta($post_id, 'soul_notes', true),
		'meta_chain' => (string) get_post_meta($post_id, 'soul_meta_chain', true),
		'badge'      => (string) get_post_meta($post_id, 'soul_badge', true),
		'elevation'  => (string) get_post_meta($post_id, 'soul_elevation', true),
		'season'     => (string) get_post_meta($post_id, 'soul_season', true),
		'farmer'     => (string) get_post_meta($post_id, 'soul_farmer', true),
		'crop_label' => (string) get_post_meta($post_id, 'soul_crop_label', true),
		'specs'      => soul_product_specs_from_meta( $post_id ),
		'variants'   => soul_product_variants_from_meta( $post_id ),
	];
}

add_action('add_meta_boxes', static function (): void {
	add_meta_box(
		'soul_product_commerce',
		__('Commerce', 'soul'),
		'soul_render_product_metabox',
		'soul_product',
		'normal',
		'high'
	);
});

add_action(
	'admin_enqueue_scripts',
	static function (string $hook): void {
		if (! in_array($hook, ['post.php', 'post-new.php'], true)) {
			return;
		}
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (! $screen || $screen->post_type !== 'soul_product') {
			return;
		}
		wp_enqueue_style(
			'soul-admin-product',
			SOUL_URI . '/assets/css/admin-product.css',
			[],
			SOUL_VERSION
		);
		wp_enqueue_media();
		wp_enqueue_script(
			'soul-admin-product-gallery',
			SOUL_URI . '/assets/js/admin-product-gallery.js',
			[ 'jquery' ],
			SOUL_VERSION,
			true
		);
		wp_localize_script(
			'soul-admin-product-gallery',
			'soulProductGallery',
			[
				'title'  => __( 'Chọn ảnh gallery sản phẩm', 'soul' ),
				'button' => __( 'Thêm vào gallery', 'soul' ),
				'remove' => __( 'Gỡ', 'soul' ),
				'empty'  => __( 'Chưa có ảnh phụ. Featured Image vẫn là ảnh chính trên PDP.', 'soul' ),
			]
		);
		wp_enqueue_script(
			'soul-admin-product-variants',
			SOUL_URI . '/assets/js/admin-product-variants.js',
			[],
			SOUL_VERSION,
			true
		);
		wp_enqueue_script(
			'soul-admin-product-specs',
			SOUL_URI . '/assets/js/admin-product-specs.js',
			[],
			SOUL_VERSION,
			true
		);
		wp_localize_script(
			'soul-admin-product-variants',
			'soulProductVariants',
			[
				'i18n' => [
					'group'       => __('Nhóm biến thể', 'soul'),
					'groupId'     => __('ID (slug)', 'soul'),
					'groupLabel'  => __('Nhãn nhóm', 'soul'),
					'removeGroup' => __('Xóa nhóm', 'soul'),
					'addValue'   => __('Thêm giá trị', 'soul'),
					'addGroup'    => __('Thêm nhóm biến thể', 'soul'),
					'valSlug'     => __('Slug', 'soul'),
					'valLabel'    => __('Nhãn hiển thị', 'soul'),
					'valMult'     => __('Hệ số giá', 'soul'),
					'removeValue' => __('Xóa', 'soul'),
				],
			]
		);
	}
);

/**
 * Sanitize POST variant groups → storage shape.
 *
 * @param mixed $raw
 * @return list<array{id:string,label:string,values:list<array{0:string,1:string,2:float}>}>
 */
function soul_sanitize_variant_groups($raw): array {
	if (! is_array($raw)) {
		return [];
	}
	$out = [];
	foreach ($raw as $group) {
		if (! is_array($group)) {
			continue;
		}
		$label = sanitize_text_field((string) ($group['label'] ?? ''));
		$id    = sanitize_key((string) ($group['id'] ?? ''));
		if ($id === '' && $label !== '') {
			$id = sanitize_key(sanitize_title($label));
		}
		if ($id === '') {
			continue;
		}
		$values_raw = $group['values'] ?? [];
		$values     = [];
		if (is_array($values_raw)) {
			foreach ($values_raw as $row) {
				if (! is_array($row)) {
					continue;
				}
				$slug = sanitize_text_field((string) ($row['slug'] ?? ''));
				$vl   = sanitize_text_field((string) ($row['label'] ?? ''));
				$mult_raw = str_replace( ',', '.', (string) ( $row['mult'] ?? '0' ) );
				$mult     = (float) $mult_raw;
				if ($mult < 0) {
					$mult = 0.0;
				}
				if ($slug === '' && $vl === '') {
					continue;
				}
				if ($slug === '') {
					$slug = sanitize_title($vl !== '' ? $vl : 'opt');
				}
				if ($vl === '') {
					$vl = $slug;
				}
				$values[] = [$slug, $vl, $mult];
			}
		}
		// Drop groups with no values (empty shell after sanitize).
		if ( $values === [] ) {
			continue;
		}
		$out[] = [
			'id'     => $id,
			'label'  => $label !== '' ? $label : $id,
			'values' => $values,
		];
	}
	return $out;
}

/**
 * Render one value row (PHP seed).
 *
 * @param int   $gi
 * @param int   $vi
 * @param array{0?:string,1?:string,2?:float|int|string}|null $row
 */
function soul_render_variant_value_row(int $gi, int $vi, ?array $row = null): void {
	$slug = (string) ($row[0] ?? '');
	$lab  = (string) ($row[1] ?? '');
	$mult = isset($row[2]) ? (string) $row[2] : '1';
	?>
	<tr class="soul-variant-value" data-soul-variant-value>
		<td>
			<input type="text" class="widefat" name="soul_variant_groups[<?php echo esc_attr((string) $gi); ?>][values][<?php echo esc_attr((string) $vi); ?>][slug]" value="<?php echo esc_attr($slug); ?>" placeholder="200">
		</td>
		<td>
			<input type="text" class="widefat" name="soul_variant_groups[<?php echo esc_attr((string) $gi); ?>][values][<?php echo esc_attr((string) $vi); ?>][label]" value="<?php echo esc_attr($lab); ?>" placeholder="200 g">
		</td>
		<td>
			<input type="number" class="widefat" name="soul_variant_groups[<?php echo esc_attr((string) $gi); ?>][values][<?php echo esc_attr((string) $vi); ?>][mult]" value="<?php echo esc_attr($mult); ?>" min="0" step="0.01">
		</td>
		<td class="soul-variant-value__actions">
			<button type="button" class="button-link-delete" data-soul-remove-value><?php esc_html_e('Xóa', 'soul'); ?></button>
		</td>
	</tr>
	<?php
}

/**
 * Render one variant group card.
 *
 * @param int $gi
 * @param array{id?:string,label?:string,values?:list<array{0:string,1:string,2:float}>}|null $group
 */
function soul_render_variant_group(int $gi, ?array $group = null): void {
	$id     = (string) ($group['id'] ?? '');
	$label  = (string) ($group['label'] ?? '');
	$values = is_array($group['values'] ?? null) ? $group['values'] : [];
	if ($values === []) {
		$values = [[ '', '', 1 ]];
	}
	?>
	<div class="soul-variant-group" data-soul-variant-group data-index="<?php echo esc_attr((string) $gi); ?>">
		<div class="soul-variant-group__head">
			<strong class="soul-variant-group__title"><?php esc_html_e('Nhóm biến thể', 'soul'); ?> <span data-soul-group-num><?php echo esc_html((string) ($gi + 1)); ?></span></strong>
			<button type="button" class="button-link-delete" data-soul-remove-group><?php esc_html_e('Xóa nhóm', 'soul'); ?></button>
		</div>
		<div class="soul-variant-group__meta">
			<p>
				<label><?php esc_html_e('ID (slug)', 'soul'); ?>
					<input type="text" class="widefat" name="soul_variant_groups[<?php echo esc_attr((string) $gi); ?>][id]" value="<?php echo esc_attr($id); ?>" placeholder="w">
				</label>
			</p>
			<p>
				<label><?php esc_html_e('Nhãn nhóm', 'soul'); ?>
					<input type="text" class="widefat" name="soul_variant_groups[<?php echo esc_attr((string) $gi); ?>][label]" value="<?php echo esc_attr($label); ?>" placeholder="<?php esc_attr_e('Trọng lượng', 'soul'); ?>">
				</label>
			</p>
		</div>
		<table class="widefat striped soul-variant-values">
			<thead>
				<tr>
					<th><?php esc_html_e('Slug', 'soul'); ?></th>
					<th><?php esc_html_e('Nhãn hiển thị', 'soul'); ?></th>
					<th><?php esc_html_e('Hệ số giá', 'soul'); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody data-soul-values-body>
				<?php foreach ($values as $vi => $row) : ?>
					<?php soul_render_variant_value_row($gi, (int) $vi, is_array($row) ? $row : null); ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			<button type="button" class="button" data-soul-add-value><?php esc_html_e('Thêm giá trị', 'soul'); ?></button>
		</p>
	</div>
	<?php
}

/**
 * Render one PDP specs row (Commerce repeater).
 *
 * @param int                          $si
 * @param array{0?:string,1?:string}|null $row
 */
function soul_render_product_spec_row( int $si, ?array $row = null ): void {
	$label = (string) ( $row[0] ?? '' );
	$value = (string) ( $row[1] ?? '' );
	?>
	<tr class="soul-spec-row" data-soul-spec-row>
		<td>
			<input type="text" class="widefat" name="soul_specs[<?php echo esc_attr( (string) $si ); ?>][label]" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php esc_attr_e( 'Nhãn (vd. Vùng trồng)', 'soul' ); ?>">
		</td>
		<td>
			<input type="text" class="widefat" name="soul_specs[<?php echo esc_attr( (string) $si ); ?>][value]" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php esc_attr_e( 'Giá trị', 'soul' ); ?>">
		</td>
		<td class="soul-spec-row__actions">
			<button type="button" class="button-link-delete" data-soul-remove-spec><?php esc_html_e( 'Xóa', 'soul' ); ?></button>
		</td>
	</tr>
	<?php
}

function soul_render_product_metabox(\WP_Post $post): void {
	wp_nonce_field('soul_product_meta', 'soul_product_meta_nonce');
	$m        = soul_get_product_meta((int) $post->ID);
	$variants = is_array($m['variants']) ? $m['variants'] : [];
	if ($variants === []) {
		// UI seed only — not written until editor clicks Update.
		$variants = soul_product_default_variant_groups();
	}
	$specs = is_array( $m['specs'] ?? null ) ? $m['specs'] : [];
	if ( $specs === [] && function_exists( 'soul_shop_product_specs_compose' ) ) {
		// UI seed only — not written until Update.
		$specs = soul_shop_product_specs_compose( (int) $post->ID );
	}
	if ( $specs === [] ) {
		$specs = [ [ '', '' ] ];
	}
	?>
	<div class="soul-product-commerce">
		<div class="soul-product-commerce__grid">
			<p><label><?php esc_html_e('Price (VND)', 'soul'); ?><br>
				<input type="number" name="soul_price" value="<?php echo esc_attr((string) $m['price']); ?>" class="widefat" min="0" step="1000"></label></p>
			<p><label><?php esc_html_e('SKU / handle', 'soul'); ?><br>
				<input type="text" name="soul_sku" value="<?php echo esc_attr($m['sku']); ?>" class="widefat"></label></p>
			<p><label><?php esc_html_e('Badge', 'soul'); ?><br>
				<input type="text" name="soul_badge" value="<?php echo esc_attr($m['badge']); ?>" class="widefat"></label></p>
			<p><label><?php esc_html_e('Tasting notes', 'soul'); ?><br>
				<input type="text" name="soul_notes" value="<?php echo esc_attr($m['notes']); ?>" class="widefat"></label></p>
			<p class="soul-product-commerce__span2"><label><?php esc_html_e('New crop label (intro GB)', 'soul'); ?><br>
				<input type="text" name="soul_crop_label" value="<?php echo esc_attr($m['crop_label']); ?>" class="widefat" placeholder="New crop 25/26"></label>
				<span class="description"><?php esc_html_e('Dòng intro dưới Loại trên PDP nhân xanh. Để trống = New crop + mùa vụ / mặc định theme.', 'soul'); ?></span>
			</p>
			<p><label><input type="checkbox" name="soul_in_stock" value="1" <?php checked($m['in_stock']); ?>> <?php esc_html_e('In stock', 'soul'); ?></label></p>
			<p><label><input type="checkbox" name="soul_quote_only" value="1" <?php checked($m['quote_only']); ?>> <?php esc_html_e('Quote only (green / wholesale)', 'soul'); ?></label></p>
			<div class="soul-product-commerce__span2 soul-product-gallery" data-soul-product-gallery>
				<span class="soul-product-gallery__label"><?php esc_html_e( 'Gallery (ảnh phụ PDP)', 'soul' ); ?></span>
				<?php
				$gallery_raw = (string) get_post_meta( (int) $post->ID, 'soul_gallery', true );
				$gallery_ids = array_values(
					array_unique(
						array_filter(
							array_map( 'intval', preg_split( '/[\s,]+/', $gallery_raw ) ?: [] )
						)
					)
				);
				?>
				<input type="hidden" name="soul_gallery" id="soul_gallery_ids" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>">
				<ul class="soul-product-gallery__list" data-soul-product-gallery-list>
					<?php if ( $gallery_ids === [] ) : ?>
						<li class="soul-product-gallery__empty description"><?php esc_html_e( 'Chưa có ảnh phụ. Featured Image vẫn là ảnh chính trên PDP.', 'soul' ); ?></li>
					<?php else : ?>
						<?php foreach ( $gallery_ids as $gid ) : ?>
							<?php
							$url = (string) wp_get_attachment_image_url( $gid, 'thumbnail' );
							if ( $url === '' ) {
								continue;
							}
							?>
							<li class="soul-product-gallery__item" data-id="<?php echo esc_attr( (string) $gid ); ?>">
								<img src="<?php echo esc_url( $url ); ?>" alt="" width="80" height="80" loading="lazy">
								<button type="button" class="button-link-delete soul-product-gallery__remove" data-soul-product-gallery-remove aria-label="<?php esc_attr_e( 'Gỡ', 'soul' ); ?>">×</button>
							</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
				<p class="soul-product-gallery__actions">
					<button type="button" class="button" id="soul-product-gallery-add" data-soul-product-gallery-add><?php esc_html_e( 'Thêm ảnh từ Media', 'soul' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'Ảnh chính = Featured Image (cột bên phải). Ảnh thêm ở đây hiện thumbs lướt trên PDP; Featured luôn đứng đầu.', 'soul' ); ?></p>
			</div>
			<p class="soul-product-commerce__span2"><label><?php esc_html_e('Aside blurb (Về sản phẩm — cột trái)', 'soul'); ?><br>
				<textarea name="soul_aside_blurb" class="widefat" rows="3" placeholder="<?php esc_attr_e('Đoạn ngắn theo loại rang / nhân xanh…', 'soul'); ?>"><?php echo esc_textarea((string) get_post_meta((int) $post->ID, 'soul_aside_blurb', true)); ?></textarea></label></p>
		</div>

		<div class="soul-specs" id="soul-specs-editor">
			<h3 class="soul-specs__heading"><?php esc_html_e( 'Specs PDP', 'soul' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Mỗi dòng = một hàng trên bảng specs PDP (Nhãn / Giá trị). Thêm hoặc xóa tự do. Chưa lưu = front dùng compose cũ từ Collection + meta legacy.', 'soul' ); ?></p>
			<input type="hidden" name="soul_specs_editor" value="1">
			<table class="widefat striped soul-specs-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Nhãn', 'soul' ); ?></th>
						<th><?php esc_html_e( 'Giá trị', 'soul' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody data-soul-specs-body>
					<?php foreach ( $specs as $si => $spec_row ) : ?>
						<?php soul_render_product_spec_row( (int) $si, is_array( $spec_row ) ? $spec_row : null ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<button type="button" class="button" id="soul-add-spec-row" data-soul-add-spec><?php esc_html_e( 'Thêm dòng', 'soul' ); ?></button>
			</p>
			<template id="soul-spec-row-tpl">
				<table><tbody>
					<?php soul_render_product_spec_row( 9999, [ '', '' ] ); ?>
				</tbody></table>
			</template>
		</div>

		<div class="soul-variants" id="soul-variants-editor">
			<h3 class="soul-variants__heading"><?php esc_html_e('Biến thể sản phẩm', 'soul'); ?></h3>
			<p class="description"><?php esc_html_e('Thêm nhóm (vd. Trọng lượng, Phân loại) và các giá trị. Hệ số giá nhân với Price gốc trên PDP.', 'soul'); ?></p>
			<div id="soul-variant-groups" data-soul-variant-groups>
				<?php foreach ($variants as $gi => $group) : ?>
					<?php soul_render_variant_group((int) $gi, is_array($group) ? $group : null); ?>
				<?php endforeach; ?>
			</div>
			<p>
				<button type="button" class="button button-primary" id="soul-add-variant-group" data-soul-add-group><?php esc_html_e('Thêm nhóm biến thể', 'soul'); ?></button>
			</p>
			<template id="soul-variant-group-tpl">
				<?php soul_render_variant_group(9999, ['id' => '', 'label' => '', 'values' => [['', '', 1]]]); ?>
			</template>
			<template id="soul-variant-value-tpl">
				<table><tbody>
					<?php soul_render_variant_value_row(9999, 9999, ['', '', 1]); ?>
				</tbody></table>
			</template>
		</div>
	</div>
	<?php
}

add_action('save_post_soul_product', static function (int $post_id): void {
	if (! isset($_POST['soul_product_meta_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['soul_product_meta_nonce'])), 'soul_product_meta')) {
		return;
	}
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}
	if (! current_user_can('edit_post', $post_id)) {
		return;
	}

	update_post_meta($post_id, 'soul_price', (int) ($_POST['soul_price'] ?? 0));
	update_post_meta($post_id, 'soul_sku', sanitize_text_field(wp_unslash($_POST['soul_sku'] ?? '')));
	update_post_meta($post_id, 'soul_badge', sanitize_text_field(wp_unslash($_POST['soul_badge'] ?? '')));
	update_post_meta($post_id, 'soul_notes', sanitize_text_field(wp_unslash($_POST['soul_notes'] ?? '')));
	update_post_meta($post_id, 'soul_crop_label', sanitize_text_field(wp_unslash((string) ($_POST['soul_crop_label'] ?? ''))));
	update_post_meta($post_id, 'soul_in_stock', isset($_POST['soul_in_stock']) ? '1' : '0');
	update_post_meta($post_id, 'soul_quote_only', isset($_POST['soul_quote_only']) ? '1' : '0');
	$gallery_raw = sanitize_text_field(wp_unslash((string) ($_POST['soul_gallery'] ?? '')));
	$gallery_ids = array_values(
		array_unique(
			array_filter(
				array_map('intval', preg_split('/[\s,]+/', $gallery_raw) ?: [])
			)
		)
	);
	update_post_meta($post_id, 'soul_gallery', implode(',', $gallery_ids));
	update_post_meta(
		$post_id,
		'soul_aside_blurb',
		sanitize_textarea_field(wp_unslash((string) ($_POST['soul_aside_blurb'] ?? '')))
	);

	if ( isset( $_POST['soul_specs_editor'] ) ) {
		$specs_raw   = isset( $_POST['soul_specs'] ) ? wp_unslash( $_POST['soul_specs'] ) : [];
		$specs_clean = soul_sanitize_product_specs( $specs_raw );
		update_post_meta(
			$post_id,
			'soul_specs',
			wp_json_encode( soul_product_specs_to_storage( $specs_clean ), JSON_UNESCAPED_UNICODE )
		);
	}

	$raw = isset($_POST['soul_variant_groups']) ? wp_unslash($_POST['soul_variant_groups']) : [];
	$clean = soul_sanitize_variant_groups($raw);
	update_post_meta($post_id, 'soul_variants', wp_json_encode($clean, JSON_UNESCAPED_UNICODE));
});

/**
 * Product gallery attachment IDs (featured first).
 *
 * @return list<int>
 */
function soul_product_gallery_ids(int $post_id): array {
	$raw  = (string) get_post_meta($post_id, 'soul_gallery', true);
	$ids  = array_values(
		array_unique(
			array_filter(
				array_map('intval', preg_split('/[\s,]+/', $raw) ?: [])
			)
		)
	);
	$thumb = (int) get_post_thumbnail_id($post_id);
	if ($thumb > 0) {
		$ids = array_values(array_filter($ids, static fn(int $id): bool => $id !== $thumb));
		array_unshift($ids, $thumb);
	}
	return $ids;
}

/** Archive filters: in_stock + sort. */
add_action('pre_get_posts', static function (\WP_Query $q): void {
	if (is_admin() || ! $q->is_main_query()) {
		return;
	}
	if (! $q->is_post_type_archive('soul_product') && ! $q->is_tax('soul_collection')) {
		return;
	}

	if (isset($_GET['in_stock']) && $_GET['in_stock'] === '1') {
		$q->set('meta_query', [
			[
				'key'     => 'soul_in_stock',
				'value'   => '0',
				'compare' => '!=',
			],
		]);
	}

	$sort = isset($_GET['sort']) ? sanitize_key((string) $_GET['sort']) : 'feat';
	switch ($sort) {
		case 'new':
			// SoT: san-pham-moi first — handled in posts_clauses.
			$q->set('soul_shop_sort', 'new');
			$q->set('orderby', 'date');
			$q->set('order', 'DESC');
			break;
		case 'asc':
			$q->set('meta_key', 'soul_price');
			$q->set('orderby', 'meta_value_num');
			$q->set('order', 'ASC');
			break;
		case 'desc':
			$q->set('meta_key', 'soul_price');
			$q->set('orderby', 'meta_value_num');
			$q->set('order', 'DESC');
			break;
		default:
			// SoT: san-pham-noi-bat first — handled in posts_clauses.
			$q->set('soul_shop_sort', 'feat');
			$q->set('orderby', 'menu_order title');
			$q->set('order', 'ASC');
	}
});

/** SoT feat/new: prioritize collection membership. */
add_filter('posts_clauses', static function (array $clauses, \WP_Query $q): array {
	$mode = $q->get('soul_shop_sort');
	if (! $mode || is_admin()) {
		return $clauses;
	}
	global $wpdb;
	$slug = $mode === 'new' ? 'san-pham-moi' : 'san-pham-noi-bat';
	$alias = 'soul_sort_' . $mode;
	$clauses['join'] .= $wpdb->prepare(
		" LEFT JOIN {$wpdb->term_relationships} {$alias}_tr ON ({$wpdb->posts}.ID = {$alias}_tr.object_id)
		  LEFT JOIN {$wpdb->term_taxonomy} {$alias}_tt ON ({$alias}_tr.term_taxonomy_id = {$alias}_tt.term_taxonomy_id AND {$alias}_tt.taxonomy = 'soul_collection')
		  LEFT JOIN {$wpdb->terms} {$alias}_t ON ({$alias}_tt.term_id = {$alias}_t.term_id AND {$alias}_t.slug = %s) ",
		$slug
	);
	$clauses['groupby'] = "{$wpdb->posts}.ID";
	$clauses['orderby'] = "MAX({$alias}_t.term_id) IS NOT NULL DESC, " . $clauses['orderby'];
	return $clauses;
}, 10, 2);
