<?php
/**
 * Shop /products/ helpers — fidelity vs html/Shop.dc.html.
 *
 * @package Soul
 */

declare(strict_types=1);

/**
 * Default intros when term description is empty (SoT COLS).
 *
 * @return array<string, array{name:string,eyebrow:string,intro:string}>
 */
function soul_shop_collection_copy(): array {
	$eyebrow = soul_t(['vi' => 'Bộ sưu tập', 'en' => 'Collection']);
	return [
		'all' => [
			'name'    => soul_t(['vi' => 'Tất cả sản phẩm', 'en' => 'All products']),
			'eyebrow' => soul_t(['vi' => 'Soul Shop', 'en' => 'Soul Shop']),
			'intro'   => soul_t([
				'vi' => 'Cà phê rang, nhân xanh, phụ kiện và quà tặng từ Soul, rang tại Buôn Ma Thuột.',
				'en' => 'Roasted coffee, green beans, accessories and gifts from Soul, roasted in Buon Ma Thuot.',
			]),
		],
		'ca-phe-rang' => [
			'name'    => soul_t(['vi' => 'Cà phê rang', 'en' => 'Roasted coffee']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Toàn bộ cà phê rang của Soul: bộ sưu tập mùa vụ, dòng nguyên bản, HORECA và cà phê cho từng cách pha.',
				'en' => 'All Soul roasted coffee: seasonal collections, origin lines, HORECA and brew-method selections.',
			]),
		],
		'soulful-flavours' => [
			'name'    => 'Soulful Collection 2026',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Bộ sưu tập theo mùa: bốn cung bậc Ngọt, Nồng, Thơm, Cay từ những lô Fine Robusta và Specialty mùa vụ 25/26.',
				'en' => 'Seasonal collection: Sweet, Bold, Aromatic and Spicy from Fine Robusta and Specialty lots of crop 25/26.',
			]),
		],
		'origin-collection' => [
			'name'    => 'Origin Collection',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Những dòng cà phê nguyên bản của Soul: Fine Robusta Buôn Ma Thuột, Specialty Arabica và House Blend.',
				'en' => 'Soul origin lines: Fine Robusta Buon Ma Thuot, Specialty Arabica and House Blend.',
			]),
		],
		'ca-phe-chat-luong-cao' => [
			'name'    => 'Horeca Collection',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Dòng cà phê chất lượng cao, đóng gói 1 kg cho quán, nhà hàng và khách sạn.',
				'en' => 'High-quality coffee in 1 kg packs for cafés, restaurants and hotels.',
			]),
		],
		'ca-phe-pha-phin' => [
			'name'    => soul_t(['vi' => 'Cà phê pha phin', 'en' => 'Phin coffee']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Rang cho phin: đậm, tròn và ngọt hậu, cho tách cà phê Việt quen thuộc.',
				'en' => 'Roasted for phin: bold, round and sweet finish for a familiar Vietnamese cup.',
			]),
		],
		'ca-phe-pha-may' => [
			'name'    => soul_t(['vi' => 'Cà phê pha máy', 'en' => 'Espresso coffee']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Rang cho espresso: body dày, crema bền, cân bằng khi pha cùng sữa.',
				'en' => 'Roasted for espresso: full body, lasting crema, balanced with milk.',
			]),
		],
		'ca-phe-pha-dung-cu' => [
			'name'    => soul_t(['vi' => 'Cà phê pha dụng cụ', 'en' => 'Brew gear coffee']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Rang sáng hơn cho pour over, để hương trái cây và độ ngọt rõ ràng.',
				'en' => 'Lighter roast for pour-over, with clear fruit notes and sweetness.',
			]),
		],
		'ca-phe-u-lanh-cold-brew' => [
			'name'    => soul_t(['vi' => 'Cà phê ủ lạnh', 'en' => 'Cold brew coffee']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Rang riêng cho ủ lạnh: mượt, ngọt và ít đắng.',
				'en' => 'Roasted for cold brew: smooth, sweet and low bitterness.',
			]),
		],
		'ca-phe-nuoc-ngoai' => [
			'name'    => soul_t(['vi' => 'Cà phê nước ngoài (Arabica)', 'en' => 'Imported coffee (Arabica)']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Những lô Arabica đặc sản chọn lọc từ Kenya, Colombia, Nicaragua và Ethiopia, rang bởi Soul.',
				'en' => 'Selected specialty Arabica lots from Kenya, Colombia, Nicaragua and Ethiopia, roasted by Soul.',
			]),
		],
		'phu-kien' => [
			'name'    => soul_t(['vi' => 'Phụ kiện', 'en' => 'Accessories']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Phin, ly gốm, trà và cacao Việt để hoàn thiện góc cà phê của bạn.',
				'en' => 'Phin, ceramic cups, Vietnamese tea and cacao to complete your coffee corner.',
			]),
		],
		'hop-qua-combo' => [
			'name'    => soul_t(['vi' => 'Hộp quà combo', 'en' => 'Gift boxes']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Hộp quà 2 món và 4 món kết hợp cà phê, phin và đặc sản Việt.',
				'en' => '2-item and 4-item gift boxes combining coffee, phin and Vietnamese specialties.',
			]),
		],
		'ca-phe-nhan-xanh' => [
			'name'    => soul_t(['vi' => 'Cà phê nhân xanh', 'en' => 'Green coffee']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Nhân xanh Fine Robusta, Robusta, Arabica và Liberica cho nhà rang. Mẫu 1 kg, 5 kg; trên 60 kg liên hệ báo giá.',
				'en' => 'Fine Robusta, Robusta, Arabica and Liberica green beans for roasters. Samples 1 kg, 5 kg; over 60 kg contact for quote.',
			]),
		],
		'fine-robusta' => [
			'name'    => 'Fine Robusta',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Nhân xanh Fine Robusta TR từ Buôn Ma Thuột, sơ chế và lên men theo từng lô.',
				'en' => 'Fine Robusta TR green beans from Buon Ma Thuot, processed and fermented by lot.',
			]),
		],
		'high-quality-robusta' => [
			'name'    => 'High Quality Robusta',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Nhân xanh Robusta chất lượng cao cho nhà rang và sản xuất quy mô.',
				'en' => 'High-quality Robusta green beans for roasters and larger production.',
			]),
		],
		'specialty-arabica' => [
			'name'    => 'Specialty Arabica',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Nhân xanh Arabica đặc sản từ Cầu Đất, Lâm Đồng.',
				'en' => 'Specialty Arabica green beans from Cau Dat, Lam Dong.',
			]),
		],
		'high-quality-arabica' => [
			'name'    => 'High Quality Arabica',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Nhân xanh Arabica chất lượng cao. Danh sách lô đang được cập nhật.',
				'en' => 'High-quality Arabica green beans. Lot list is being updated.',
			]),
		],
		'liberica' => [
			'name'    => 'Liberica',
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Nhân xanh Liberica từ M’Drăk, Đắk Lắk.',
				'en' => 'Liberica green beans from M’Drak, Dak Lak.',
			]),
		],
		'san-pham-noi-bat' => [
			'name'    => soul_t(['vi' => 'Sản phẩm nổi bật', 'en' => 'Featured products']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Những sản phẩm được yêu thích nhất của Soul.',
				'en' => 'Soul’s most loved products.',
			]),
		],
		'san-pham-moi' => [
			'name'    => soul_t(['vi' => 'Sản phẩm mới', 'en' => 'New products']),
			'eyebrow' => $eyebrow,
			'intro'   => soul_t([
				'vi' => 'Mới nhất từ xưởng rang và mùa vụ 25/26.',
				'en' => 'Newest from the roastery and crop 25/26.',
			]),
		],
	];
}

/**
 * Sidebar nav groups (SoT: Cửa hàng / Danh mục / Chọn lọc).
 * depth 0 = root, 1 = indented child.
 *
 * @return list<array{title:string,items:list<array{slug:?string,label:string,depth:int,count:int,url:string,current:bool}>}>
 */
function soul_shop_nav_groups(): array {
	$shop = get_post_type_archive_link('soul_product') ?: home_url('/products/');
	$current = is_tax('soul_collection') ? (string) get_queried_object()->slug : 'all';
	$copy = soul_shop_collection_copy();

	$tree = [
		[
			'title' => soul_t(['vi' => 'Cửa hàng', 'en' => 'Shop']),
			'items' => [
				['slug' => null, 'depth' => 0],
			],
		],
		[
			'title' => soul_t(['vi' => 'Danh mục', 'en' => 'Categories']),
			'items' => [
				['slug' => 'ca-phe-rang', 'depth' => 0],
				['slug' => 'soulful-flavours', 'depth' => 1],
				['slug' => 'origin-collection', 'depth' => 1],
				['slug' => 'ca-phe-chat-luong-cao', 'depth' => 1],
				['slug' => 'ca-phe-pha-phin', 'depth' => 1],
				['slug' => 'ca-phe-pha-may', 'depth' => 1],
				['slug' => 'ca-phe-pha-dung-cu', 'depth' => 1],
				['slug' => 'ca-phe-u-lanh-cold-brew', 'depth' => 1],
				['slug' => 'ca-phe-nuoc-ngoai', 'depth' => 1],
				['slug' => 'phu-kien', 'depth' => 0],
				['slug' => 'hop-qua-combo', 'depth' => 0],
				['slug' => 'ca-phe-nhan-xanh', 'depth' => 0],
				['slug' => 'fine-robusta', 'depth' => 1],
				['slug' => 'high-quality-robusta', 'depth' => 1],
				['slug' => 'specialty-arabica', 'depth' => 1],
				['slug' => 'high-quality-arabica', 'depth' => 1],
				['slug' => 'liberica', 'depth' => 1],
			],
		],
		// SoT groups = [0,1] only — curated (san-pham-noi-bat / moi) hidden from aside.
	];

	$out = [];
	foreach ($tree as $group) {
		$items = [];
		foreach ($group['items'] as $row) {
			$slug = $row['slug'];
			if ($slug === null) {
				$count = (int) wp_count_posts('soul_product')->publish;
				$items[] = [
					'slug'    => 'all',
					'label'   => $copy['all']['name'],
					'depth'   => 0,
					'count'   => $count,
					'url'     => $shop,
					'current' => $current === 'all',
				];
				continue;
			}
			$term = get_term_by('slug', $slug, 'soul_collection');
			if (! $term || is_wp_error($term)) {
				continue;
			}
			$label = $copy[ $slug ]['name'] ?? $term->name;
			$items[] = [
				'slug'    => $slug,
				'label'   => $label,
				'depth'   => (int) $row['depth'],
				'count'   => (int) $term->count,
				'url'     => get_term_link($term),
				'current' => $current === $slug,
			];
		}
		if ($items) {
			$out[] = [
				'title' => $group['title'],
				'items' => $items,
			];
		}
	}
	return $out;
}

/**
 * Hero copy for current archive / collection view.
 *
 * @return array{name:string,eyebrow:string,intro:string,note:string,note_cta:string}
 */
function soul_shop_hero_context(): array {
	$copy = soul_shop_collection_copy();
	$note = '';
	$cta  = '';

	if (is_tax('soul_collection')) {
		$term = get_queried_object();
		$slug = $term instanceof WP_Term ? $term->slug : 'all';
		$base = $copy[ $slug ] ?? [
			'name'    => $term instanceof WP_Term ? $term->name : __('Sản phẩm', 'soul'),
			'eyebrow' => __('Bộ sưu tập', 'soul'),
			'intro'   => '',
		];
		$desc = $term instanceof WP_Term ? trim(wp_strip_all_tags(term_description($term))) : '';
		$intro = $desc !== '' ? $desc : $base['intro'];

		// SoT: note only when collection id is exact.
		if ($slug === 'ca-phe-nhan-xanh') {
			$note = __('Giá nhân xanh chưa gồm 5% VAT. Mẫu 1 kg / 5 kg; trên 60 kg vui lòng liên hệ để nhận báo giá.', 'soul');
			$cta  = __('Liên hệ báo giá', 'soul');
		} elseif ($slug === 'ca-phe-chat-luong-cao') {
			$note = __('Dòng HORECA đóng gói 1 kg. Đối tác quán, nhà hàng, khách sạn liên hệ để nhận giá sỉ và hỗ trợ setup.', 'soul');
			$cta  = __('Liên hệ báo giá', 'soul');
		}

		return [
			'name'     => $base['name'],
			'eyebrow'  => $base['eyebrow'],
			'intro'    => $intro,
			'note'     => $note,
			'note_cta' => $cta,
		];
	}

	return [
		'name'     => $copy['all']['name'],
		'eyebrow'  => $copy['all']['eyebrow'],
		'intro'    => $copy['all']['intro'],
		'note'     => '',
		'note_cta' => '',
	];
}

/**
 * Internal kind code (SoT KIND keys): sf|rs|ho|nn|gb|pk|cmb.
 */
function soul_shop_product_kind_code(int $post_id): string {
	$slugs = wp_list_pluck(get_the_terms($post_id, 'soul_collection') ?: [], 'slug');
	if (array_intersect($slugs, ['ca-phe-nhan-xanh', 'fine-robusta', 'high-quality-robusta', 'specialty-arabica', 'high-quality-arabica', 'liberica'])) {
		return 'gb';
	}
	if (in_array('soulful-flavours', $slugs, true)) {
		return 'sf';
	}
	if (in_array('ca-phe-chat-luong-cao', $slugs, true)) {
		return 'ho';
	}
	if (in_array('ca-phe-nuoc-ngoai', $slugs, true)) {
		return 'nn';
	}
	if (in_array('hop-qua-combo', $slugs, true)) {
		return 'cmb';
	}
	if (in_array('phu-kien', $slugs, true)) {
		return 'pk';
	}
	return 'rs';
}

/**
 * Kind label for product card (SoT KIND).
 */
function soul_shop_product_kind(int $post_id): string {
	$map = [
		'sf'  => __('Soulful 2026', 'soul'),
		'rs'  => __('Cà phê rang', 'soul'),
		'ho'  => __('HORECA · 1 kg', 'soul'),
		'nn'  => __('Cà phê nước ngoài', 'soul'),
		'gb'  => __('Nhân xanh', 'soul'),
		'pk'  => __('Phụ kiện', 'soul'),
		'cmb' => __('Hộp quà', 'soul'),
	];
	$code = soul_shop_product_kind_code($post_id);
	return $map[ $code ] ?? __('Cà phê rang', 'soul');
}

/**
 * Status badge for card/PDP (SoT badge()) — not commerce meta badge.
 *
 * @return array{0:string,1:string,2:string}|null [label, bg, fg]
 */
function soul_shop_product_badge(int $post_id): ?array {
	$meta  = soul_get_product_meta($post_id);
	$slugs = wp_list_pluck(get_the_terms($post_id, 'soul_collection') ?: [], 'slug');
	if (! $meta['in_stock']) {
		return [__('Hết hàng', 'soul'), '#27292D', '#F4EFE5'];
	}
	$b = mb_strtolower($meta['badge']);
	// New crop flag (SoT flags 'n').
	if (str_contains($b, 'new crop') || str_contains($b, 'mùa vụ mới') || str_contains($b, '25/26')) {
		return [__('New crop 25/26', 'soul'), '#FFD35B', '#27292D'];
	}
	// Best seller flag (SoT flags 'b').
	if (str_contains($b, 'best')) {
		return [__('Best Seller', 'soul'), '#8E4B33', '#F4EFE5'];
	}
	// Membership in san-pham-moi (SoT).
	if (in_array('san-pham-moi', $slugs, true)) {
		return [__('Mới', 'soul'), '#F4EFE5', '#27292D'];
	}
	return null;
}

/**
 * Gutenberg paragraph blocks for PDP story (pattern soul/product-story).
 *
 * @param list<string> $paras
 */
function soul_shop_story_blocks(array $paras): string {
	$out = '';
	foreach ($paras as $p) {
		$p = trim((string) $p);
		if ($p === '') {
			continue;
		}
		$out .= '<!-- wp:paragraph {"className":"s-shop-story__p"} -->' . "\n";
		$out .= '<p class="s-shop-story__p">' . esc_html($p) . '</p>' . "\n";
		$out .= '<!-- /wp:paragraph -->' . "\n\n";
	}
	return trim($out);
}

/**
 * Parse meta_chain "A · B · C · D" into labeled rows.
 *
 * @return list<array{0:string,1:string}>
 */
function soul_shop_parse_meta_chain(string $chain): array {
	$parts = array_values(array_filter(array_map('trim', explode('·', $chain))));
	$facts = [];
	if (count($parts) >= 4) {
		$roast   = preg_replace('/^Rang\s+/iu', '', $parts[3]) ?: $parts[3];
		$facts[] = [__('Vùng trồng', 'soul'), $parts[0]];
		$facts[] = [__('Giống', 'soul'), $parts[1]];
		$facts[] = [__('Sơ chế', 'soul'), $parts[2]];
		$facts[] = [__('Mức rang', 'soul'), mb_strtoupper(mb_substr($roast, 0, 1)) . mb_substr($roast, 1)];
	} elseif (count($parts) === 3) {
		$facts[] = [__('Vùng trồng', 'soul'), $parts[0]];
		$facts[] = [__('Giống', 'soul'), $parts[1]];
		$facts[] = [__('Sơ chế', 'soul'), $parts[2]];
	} elseif (count($parts) === 2) {
		$facts[] = [__('Vùng trồng', 'soul'), $parts[0]];
		$facts[] = [__('Sơ chế', 'soul'), $parts[1]];
	} elseif (count($parts) === 1) {
		$facts[] = [__('Nguồn gốc', 'soul'), $parts[0]];
	}
	return $facts;
}

/**
 * Compact product facts for quick-add picker (brew + meta chain + notes).
 *
 * @return array{brew:?string,facts:list<array{0:string,1:string}>}
 */
function soul_shop_product_pick_info(int $post_id): array {
	$meta  = soul_get_product_meta($post_id);
	$slugs = wp_list_pluck(get_the_terms($post_id, 'soul_collection') ?: [], 'slug');
	$brew_map = [
		'ca-phe-pha-may'          => __('Pha máy', 'soul'),
		'ca-phe-pha-phin'         => __('Pha phin', 'soul'),
		'ca-phe-pha-dung-cu'      => __('Pha dụng cụ', 'soul'),
		'ca-phe-u-lanh-cold-brew' => __('Cold brew', 'soul'),
	];
	$brew = null;
	foreach ($brew_map as $slug => $label) {
		if (in_array($slug, $slugs, true)) {
			$brew = $label;
			break;
		}
	}
	if (! $brew && $meta['badge'] !== '') {
		$b = $meta['badge'];
		if (preg_match('/^pha\s/iu', $b) || stripos($b, 'Cold') !== false) {
			$brew = $b;
		}
	}

	$from_specs = function_exists( 'soul_product_specs_from_meta' )
		? soul_product_specs_from_meta( $post_id )
		: [];
	if ( $from_specs !== [] ) {
		$facts = $from_specs;
		if ( $meta['notes'] !== '' ) {
			$has_notes = false;
			foreach ( $facts as $row ) {
				$lab = mb_strtolower( (string) ( $row[0] ?? '' ) );
				if ( str_contains( $lab, 'hương vị' ) || str_contains( $lab, 'tasting' ) ) {
					$has_notes = true;
					break;
				}
			}
			if ( ! $has_notes ) {
				$facts[] = [ __( 'Hương vị', 'soul' ), $meta['notes'] ];
			}
		}
	} else {
		$facts = soul_shop_parse_meta_chain( $meta['meta_chain'] );
		if ( $meta['notes'] !== '' ) {
			$facts[] = [ __( 'Hương vị', 'soul' ), $meta['notes'] ];
		}
	}

	return [
		'brew'  => $brew,
		'facts' => $facts,
	];
}

/**
 * Legacy compose for PDP specs (when soul_specs empty).
 *
 * @return list<array{0:string,1:string}>
 */
function soul_shop_product_specs_compose( int $post_id ): array {
	$meta   = soul_get_product_meta( $post_id );
	$code   = soul_shop_product_kind_code( $post_id );
	$kind   = soul_shop_product_kind( $post_id );
	$is_cof = in_array( $code, [ 'sf', 'rs', 'ho', 'nn', 'gb' ], true );

	$specs = [
		[ __( 'Loại', 'soul' ), $kind ],
	];
	foreach ( soul_shop_parse_meta_chain( $meta['meta_chain'] ) as $row ) {
		$specs[] = $row;
	}
	if ( $is_cof ) {
		$elevation = trim( (string) ( $meta['elevation'] ?? '' ) );
		$season    = trim( (string) ( $meta['season'] ?? '' ) );
		$specs[]   = [
			__( 'Độ cao vùng trồng', 'soul' ),
			$elevation !== '' ? $elevation : __( 'Đang cập nhật', 'soul' ),
		];
		$specs[] = [
			__( 'Mùa vụ', 'soul' ),
			$season !== '' ? $season : '25/26',
		];
	}
	if ( $meta['notes'] !== '' ) {
		$specs[] = [ __( 'Hương vị', 'soul' ), $meta['notes'] ];
	}
	$farmer = trim( (string) ( $meta['farmer'] ?? '' ) );
	if ( $farmer !== '' ) {
		$specs[] = [ __( 'Farmer / Nhà sản xuất', 'soul' ), $farmer ];
	} elseif ( $is_cof && $code !== 'nn' ) {
		$specs[] = [ __( 'Farmer / Nhà sản xuất', 'soul' ), 'Soul Fine Robusta' ];
	}
	return $specs;
}

/**
 * PDP specs list (SoT pd.specs) — structured rows for front.
 * Prefer Commerce soul_specs repeater; fall back to legacy compose.
 *
 * @return list<array{0:string,1:string}>
 */
function soul_shop_product_specs( int $post_id ): array {
	if ( function_exists( 'soul_product_specs_from_meta' ) ) {
		$from_meta = soul_product_specs_from_meta( $post_id );
		if ( $from_meta !== [] ) {
			return $from_meta;
		}
	}
	return soul_shop_product_specs_compose( $post_id );
}

/**
 * Quick-add / PDP option groups (SoT opts()).
 * Prefer Commerce meta soul_variants; fall back to kind defaults when unset.
 *
 * @return list<array{id:string,label:string,values:list<array{0:string,1:string,2:float}>}>
 */
function soul_shop_product_opts(int $post_id): array {
	if ( function_exists( 'soul_product_variants_from_meta' ) ) {
		$from_meta = soul_product_variants_from_meta( $post_id );
		if ( $from_meta !== [] ) {
			return $from_meta;
		}
	}

	$code = soul_shop_product_kind_code($post_id);
	if ($code === 'gb') {
		return [
			[
				'id'     => 'w',
				'label'  => soul_t(['vi'=>'Quy cách','en'=>'Pack size']),
				'values' => [
					['1', '1 kg', 1.0],
					['5', '5 kg', 5.0],
					['60', soul_t(['vi'=>'> 60 kg · liên hệ báo giá','en'=>'> 60 kg · contact for quote']), 0.0],
				],
			],
		];
	}
	if (in_array($code, ['sf', 'rs', 'nn'], true)) {
		return [
			[
				'id'     => 'w',
				'label'  => soul_t(['vi'=>'Trọng lượng','en'=>'Weight']),
				'values' => [
					['200', '200 g', 1.0],
					['500', '500 g', 2.3],
				],
			],
			[
				'id'     => 'g',
				'label'  => soul_t(['vi'=>'Phân loại','en'=>'Grind']),
				'values' => [
					['whole', soul_t(['vi'=>'Nguyên hạt','en'=>'Whole bean']), 1.0],
					['ground', soul_t(['vi'=>'Xay sẵn','en'=>'Ground']), 1.0],
				],
			],
		];
	}
	return [];
}

/**
 * Round price like SoT: Math.round(price * mult / 5000) * 5000.
 */
function soul_shop_round_price(int $base, float $mult): int {
	return (int) (round(($base * $mult) / 5000) * 5000);
}

/** Archive search + 12 per page (SoT PER). */
add_action('pre_get_posts', static function (WP_Query $q): void {
	if (is_admin() || ! $q->is_main_query()) {
		return;
	}
	if (! $q->is_post_type_archive('soul_product') && ! $q->is_tax('soul_collection')) {
		return;
	}
	$q->set('posts_per_page', 12);
	$s = isset($_GET['q']) ? sanitize_text_field(wp_unslash((string) $_GET['q'])) : '';
	if ($s !== '') {
		$q->set('s', $s);
	}
}, 5);
