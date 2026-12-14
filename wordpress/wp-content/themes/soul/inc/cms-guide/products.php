<?php
/**
 * Chương: Sản phẩm
 *
 * @package Soul
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1><?php esc_html_e( 'Sản phẩm', 'soul' ); ?></h1>
<p class="soul-guide__lead"><?php esc_html_e( 'CPT Sản phẩm (soul_product): story bằng pattern cột phải + metabox Commerce (giá, SKU, biến thể) ở cột chính. Collections gắn taxonomy.', 'soul' ); ?></p>

<?php
soul_guide_toc(
	[
		[ 'id' => 'prod-list', 'label' => '1. Mở danh sách sản phẩm' ],
		[ 'id' => 'prod-edit', 'label' => '2. Sửa sản phẩm & story' ],
		[ 'id' => 'prod-commerce', 'label' => '3. Commerce & biến thể' ],
		[ 'id' => 'prod-collection', 'label' => '4. Gán Collection' ],
		[ 'id' => 'prod-faq-11dec', 'label' => '5. Gallery PDP & mô tả' ],
		[ 'id' => 'prod-specs-cms', 'label' => '6. Specs PDP ↔ CMS' ],
	]
);
soul_guide_open( admin_url( 'edit.php?post_type=soul_product' ) );

soul_guide_step(
	'prod-list',
	'1. Mở danh sách sản phẩm',
	'',
	[
		'Menu trái → <strong>Products</strong> / Sản phẩm.',
		'Chọn sản phẩm cần sửa hoặc <strong>Add Product</strong>.',
	],
	'Danh sách hoặc màn thêm sản phẩm đã mở.',
	'',
	'products-01-list.png',
	[]
);

soul_guide_step(
	'prod-edit',
	'2. Sửa sản phẩm & story',
	'',
	[
		'Đặt tiêu đề sản phẩm.',
		'Trong editor (cột story): chèn pattern <strong>product-story-*</strong> nếu chưa có.',
		'Sửa mô tả / tasting / gallery bằng block; ảnh dùng Replace.',
	],
	'Phần kể chuyện sản phẩm đã cập nhật.',
	'',
	'products-02-editor.png',
	[]
);

soul_guide_step(
	'prod-commerce',
	'3. Commerce & biến thể',
	'',
	[
		'Cuộn xuống metabox <strong>Commerce</strong> (cột chính, dưới editor — không còn JSON bên phải).',
		'Điền Price (VND), SKU, Badge, notes; tick In stock / Quote only nếu cần.',
		'Trong <strong>Biến thể</strong>: thêm nhóm (vd. Trọng lượng), thêm dòng slug / nhãn / hệ số giá.',
		'Dùng <strong>Thêm nhóm</strong> / <strong>Xóa</strong> thay vì sửa JSON.',
		'Bấm Cập nhật / Xuất bản.',
	],
	'Giá và biến thể lưu đúng; front PDP nhân giá theo hệ số.',
	'',
	'products-03-commerce.png',
	[]
);

soul_guide_step(
	'prod-collection',
	'4. Gán Collection',
	'',
	[
		'Ở sidebar document, mở <strong>Collections</strong> / bộ sưu tập.',
		'Tick collection phù hợp (nổi bật, mới, rang, xanh…).',
		'Lưu lại.',
	],
	'Sản phẩm xuất hiện đúng bộ lọc / archive collection.',
	'',
	'products-04-collection.png',
	[]
);


soul_guide_step(
	'prod-faq-11dec',
	'5. Gallery PDP & mô tả theo loại',
	'',
	[
		'Featured Image = ảnh chính. Commerce → <strong>Gallery</strong>: bấm <strong>Thêm ảnh từ Media</strong> → chọn/upload nhiều ảnh; gỡ từng thumb bằng ×. PDP lướt các ảnh này (Featured luôn đứng đầu).',
		'Ô <strong>Aside blurb</strong>: đoạn ngắn cột trái «Về sản phẩm» (riêng từng SP). Để trống sẽ dùng copy mặc định rang vs nhân xanh.',
		'Nội dung dài (story): sửa trong editor block của đúng bản VI hoặc EN.',
		'<strong>Biến thể</strong> (Commerce → Nhóm biến thể): thêm nhóm/giá trị + hệ số giá → bấm <strong>Update</strong> để lưu. Chip hiện trên PDP và modal ATC. SP chưa lưu biến thể: front dùng mặc định theo loại (rang / nhân xanh…).',
		'ATC Home/card: nếu SP có biến thể sẽ mở modal chọn trước khi vào giỏ.',
	],
	'PDP có gallery + biến thể + chỗ sửa blurb rõ.',
	'',
	'',
	[]
);

soul_guide_step(
	'prod-specs-cms',
	'6. Specs PDP ↔ CMS',
	'',
	[
		'Commerce → <strong>Specs PDP</strong>: bảng Nhãn / Giá trị — bấm <strong>Thêm dòng</strong> hoặc <strong>Xóa</strong>. Thứ tự dòng = thứ tự trên PDP.',
		'Chưa từng lưu Specs: editor seed từ compose cũ (Loại theo Collection + meta legacy). Bấm Update lần đầu sẽ lưu bảng đó vào sản phẩm.',
		'Xóa hết nội dung dòng + Update → front lại dùng compose cũ. Có thể sửa/xóa cả hàng Loại trong bảng.',
		'<strong>New crop label</strong> (ô riêng) = dòng intro GB. <strong>Tasting notes</strong> vẫn dùng cho aside / card. Badge keyword (new crop / mùa vụ mới) bật ribbon.',
	],
	'Admin thêm/xóa tùy ý mọi hàng specs trên PDP.',
	'',
	'',
	[]
);
