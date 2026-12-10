<?php
/**
 * Selene Padilla — Astra Child (Botánico Editorial) functions and definitions.
 *
 * @package Astra_Child_Selene
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue parent, Google Fonts, and child theme assets.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'selene-google-fonts',
		'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'astra-child-editorial',
		get_stylesheet_uri(),
		array( 'astra-theme-css', 'selene-google-fonts' ),
		'1.0.1'
	);

	// Our custom Botanical Editorial templates don't rely on Elementor runtime JS.
	if ( is_front_page() || is_page( 'productos' ) || is_page( 'contacto' ) ) {
		wp_dequeue_script( 'elementor-frontend' );
		wp_deregister_script( 'elementor-frontend' );
		wp_dequeue_script( 'elementor-pro-frontend' );
		wp_dequeue_script( 'pro-elements-frontend' );
	}
}, 999 );

/**
 * Ensure Botanical Editorial templates take precedence over Elementor's page-template override.
 */
add_filter( 'template_include', function ( $template ) {
	if ( is_front_page() ) {
		$front = get_stylesheet_directory() . '/front-page.php';
		if ( file_exists( $front ) ) {
			return $front;
		}
	}
	if ( is_page( 'productos' ) ) {
		$shop_tpl = get_stylesheet_directory() . '/page-productos.php';
		if ( file_exists( $shop_tpl ) ) {
			return $shop_tpl;
		}
	}
	if ( is_page( 'contacto' ) ) {
		$contact_tpl = get_stylesheet_directory() . '/page-contacto.php';
		if ( file_exists( $contact_tpl ) ) {
			return $contact_tpl;
		}
	}
	return $template;
}, 9999 );

/**
 * Swap Astra default header and footer for the Botanical Editorial layout.
 */
add_action( 'wp', function () {
	if ( is_admin() ) {
		return;
	}
	remove_all_actions( 'astra_header' );
	add_action( 'astra_header', 'selene_render_editorial_header' );

	remove_all_actions( 'astra_footer' );
	add_action( 'astra_footer', 'selene_render_editorial_footer' );
}, 20 );

/**
 * Render Botanical Editorial announcement bar + sticky header.
 */
function selene_render_editorial_header() {
	$home_url     = home_url( '/' );
	$shop_url     = home_url( '/productos/' );
	$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/carrito/' );
	$account_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/mi-cuenta/' );
	$contact_url  = home_url( '/contacto/' );
	$cart_count   = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	?>
	<div class="sp-announcement">
		Envío <span>GRATIS</span> en Chihuahua capital · Envíos seguros a <span>todo México</span> · Pago protegido con Stripe
	</div>
	<header class="sp-header" role="banner">
		<div class="sp-header-inner">
			<button type="button" class="sp-mobile-toggle" aria-label="Abrir menú de navegación" aria-expanded="false" onclick="var d=document.getElementById('spMobileDrawer');var open=d.classList.toggle('is-open');this.setAttribute('aria-expanded',open?'true':'false');">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
			</button>

			<a href="<?php echo esc_url( $home_url ); ?>" class="sp-wordmark">
				<span class="sp-name">Selene Padilla</span>
				<span class="sp-sub">Bienestar Botánico</span>
			</a>

			<nav class="sp-nav" aria-label="Navegación principal">
				<a href="<?php echo esc_url( $home_url ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>Inicio</a>
				<a href="<?php echo esc_url( $shop_url ); ?>"<?php echo ( is_page( 'productos' ) || ( function_exists( 'is_shop' ) && is_shop() ) ) ? ' aria-current="page"' : ''; ?>>Tienda</a>
				<a href="<?php echo esc_url( $home_url . '#filosofia' ); ?>">Filosofía</a>
				<a href="<?php echo esc_url( $home_url . '#testimonios' ); ?>">Testimonios</a>
				<a href="<?php echo esc_url( $contact_url ); ?>"<?php echo is_page( 'contacto' ) ? ' aria-current="page"' : ''; ?>>Contacto</a>
			</nav>

			<div class="sp-header-actions">
				<a href="<?php echo esc_url( $account_url ); ?>" class="sp-pill-btn sp-hide-mobile">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
					Mi cuenta
				</a>
				<a href="<?php echo esc_url( $cart_url ); ?>" class="sp-pill-btn" aria-label="Ir al carrito de compras">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
					<span class="sp-hide-mobile">Carrito</span>
					<span class="sp-cart-badge"><?php echo esc_html( $cart_count ); ?></span>
				</a>
			</div>
		</div>

		<nav id="spMobileDrawer" class="sp-mobile-drawer" aria-label="Menú móvil">
			<a href="<?php echo esc_url( $home_url ); ?>">Inicio</a>
			<a href="<?php echo esc_url( $shop_url ); ?>">Tienda y Kits</a>
			<a href="<?php echo esc_url( $home_url . '#filosofia' ); ?>">Nuestra Filosofía</a>
			<a href="<?php echo esc_url( $home_url . '#testimonios' ); ?>">Testimonios</a>
			<a href="<?php echo esc_url( $account_url ); ?>">Mi cuenta</a>
			<a href="<?php echo esc_url( $contact_url ); ?>">Contacto</a>
		</nav>
	</header>
	<?php
}

/**
 * Keep header cart counter synced on WooCommerce AJAX add-to-cart.
 */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	$fragments['.sp-cart-badge'] = '<span class="sp-cart-badge">' . esc_html( $count ) . '</span>';
	return $fragments;
} );

/**
 * Render Botanical Editorial 4-column footer + single clean WhatsApp button.
 */
function selene_render_editorial_footer() {
	$shop_url     = home_url( '/productos/' );
	$account_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/mi-cuenta/' );
	$contact_url  = home_url( '/contacto/' );
	$privacy_url  = get_privacy_policy_url() ?: home_url( '/contacto/' );
	$refund_url   = home_url( '/politica-de-devoluciones/' );
	$terms_url    = home_url( '/terminos-y-condiciones/' );
	?>
	<footer class="sp-footer" role="contentinfo">
		<div class="sp-footer-inner">
			<div class="sp-footer-brand">
				<div class="sp-name">Selene Padilla</div>
				<p>Suplementación natural y acompañamiento cercano para evolucionar tu bienestar diario en México.</p>
				<div style="display:flex; gap:12px; align-items:center;">
					<a href="https://www.facebook.com/share/1CMiK9CV6m/?mibextid=wwXIfr" target="_blank" rel="noopener noreferrer" aria-label="Facebook de Selene Padilla" style="color:#EBD197; text-decoration:none; font-size:13px; font-weight:600;">Facebook ↗</a>
					<span style="opacity:0.4;">·</span>
					<a href="https://www.tiktok.com/@eltejocotemerespalda?_r=1&_t=ZS-95tVRGDm5Ug" target="_blank" rel="noopener noreferrer" aria-label="TikTok de Selene Padilla" style="color:#EBD197; text-decoration:none; font-size:13px; font-weight:600;">TikTok ↗</a>
				</div>
			</div>

			<div class="sp-footer-col">
				<h4>Tienda</h4>
				<ul>
					<li><a href="<?php echo esc_url( $shop_url ); ?>">Todos los productos</a></li>
					<li><a href="<?php echo esc_url( home_url( '/categoria-producto/kits-aceleradores/' ) ); ?>">Kits Aceleradores</a></li>
					<li><a href="<?php echo esc_url( home_url( '/categoria-producto/raiz-de-tejocote/' ) ); ?>">Raíz de Tejocote</a></li>
					<li><a href="<?php echo esc_url( home_url( '/#testimonios' ) ); ?>">Testimonios</a></li>
				</ul>
			</div>

			<div class="sp-footer-col">
				<h4>Atención al Cliente</h4>
				<ul>
					<li><a href="https://api.whatsapp.com/send?phone=+526142417446" target="_blank" rel="noopener noreferrer">WhatsApp: +52 614 241 7446</a></li>
					<li><a href="<?php echo esc_url( $account_url ); ?>">Mi cuenta y pedidos</a></li>
					<li><a href="<?php echo esc_url( $contact_url ); ?>">Contacto y asesoría</a></li>
					<li><a href="<?php echo esc_url( $contact_url ); ?>">Chihuahua, Chih., México</a></li>
				</ul>
			</div>

			<div class="sp-footer-col">
				<h4>Información Legal</h4>
				<ul>
					<li><a href="<?php echo esc_url( $privacy_url ); ?>">Aviso de Privacidad</a></li>
					<li><a href="<?php echo esc_url( $terms_url ); ?>">Términos y Condiciones</a></li>
					<li><a href="<?php echo esc_url( $refund_url ); ?>">Envíos y Devoluciones</a></li>
				</ul>
			</div>
		</div>

		<div class="sp-footer-bottom">
			<span>© <?php echo esc_html( date_i18n( 'Y' ) ); ?> Selene Padilla. Todos los derechos reservados.</span>
			<span>Precios en MXN (IVA incluido) · Este producto no es un medicamento.</span>
		</div>
	</footer>

	<a class="sp-wa-float" href="https://api.whatsapp.com/send?phone=+526142417446" target="_blank" rel="noopener noreferrer" aria-label="Recibir asesoría por WhatsApp">
		<span aria-hidden="true">💬</span> Asesoría WhatsApp
	</a>
	<?php
}

/**
 * Render dynamic filterable WooCommerce catalog grid used on Front Page and /productos/.
 */
function selene_render_catalog_section( $args = array() ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return;
	}

	$defaults = array(
		'limit'    => -1,
		'heading'  => 'Fórmulas y Kits para tu Rutina',
		'eyebrow'  => 'Catálogo Oficial',
		'subtitle' => 'Filtra por presentación o arma tu tratamiento completo. Precios en pesos mexicanos (MXN).',
		'use_h1'   => false,
		'show_all_link' => false,
	);
	$opts = wp_parse_args( $args, $defaults );

	$products = wc_get_products( array(
		'status'  => 'publish',
		'limit'   => -1,
		'orderby' => 'menu_order date',
		'order'   => 'ASC',
	) );

	$categories = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'exclude'    => array( get_option( 'default_product_cat' ) ),
	) );

	$uid = 'sp-cat-' . wp_rand( 100, 999 );
	?>
	<section id="catalogo" class="sp-section" data-sp-catalog="<?php echo esc_attr( $uid ); ?>">
		<div class="sp-section-head">
			<div>
				<div class="sp-eyebrow"><?php echo esc_html( $opts['eyebrow'] ); ?></div>
				<?php if ( $opts['use_h1'] ) : ?>
					<h1><?php echo esc_html( $opts['heading'] ); ?></h1>
				<?php else : ?>
					<h2><?php echo esc_html( $opts['heading'] ); ?></h2>
				<?php endif; ?>
				<p><?php echo esc_html( $opts['subtitle'] ); ?></p>
			</div>
			<?php if ( $opts['show_all_link'] ) : ?>
				<a href="<?php echo esc_url( home_url( '/productos/' ) ); ?>" class="sp-btn-secondary">Ver todos los productos (<?php echo esc_html( count( $products ) ); ?>) →</a>
			<?php endif; ?>
		</div>

		<div class="sp-toolbar">
			<div class="sp-cat-tabs" role="tablist">
				<button type="button" class="sp-cat-tab is-active" data-cat="all">Todos (<?php echo esc_html( count( $products ) ); ?>)</button>
				<?php if ( ! is_wp_error( $categories ) ) : ?>
					<?php foreach ( $categories as $cat ) : ?>
						<button type="button" class="sp-cat-tab" data-cat="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></button>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<div class="sp-search-sort">
				<input type="search" class="sp-search-input" placeholder="Buscar producto..." aria-label="Buscar producto">
				<select class="sp-sort-select" aria-label="Ordenar productos">
					<option value="default">Más recomendados</option>
					<option value="price-asc">Precio: menor a mayor</option>
					<option value="price-desc">Precio: mayor a menor</option>
				</select>
			</div>
		</div>

		<div class="sp-grid">
			<?php
			$shown = 0;
			foreach ( $products as $idx => $product ) :
				if ( $opts['limit'] > 0 && $shown >= $opts['limit'] ) {
					// Still render hidden or only on /productos/? On front page we limit initial or show featured 8
					// Keeping all in DOM or limiting cleanly: let's show all 8 featured initially if limit > 0, and reveal on filter!
				}
				$pid       = $product->get_id();
				$title     = $product->get_name();
				$permalink = $product->get_permalink();
				$reg       = (float) $product->get_regular_price();
				$sale      = (float) $product->get_sale_price();
				$curr      = (float) $product->get_price();
				$pct       = ( $reg > 0 && $sale > 0 && $sale < $reg ) ? round( ( 1 - ( $sale / $reg ) ) * 100 ) : 0;
				$raw_desc  = $product->get_short_description() ?: $product->get_description();
				$clean_desc = wp_trim_words( wp_strip_all_tags( str_replace( array( '*', '#' ), '', $raw_desc ) ), 18, '…' );

				$terms     = get_the_terms( $pid, 'product_cat' );
				$slugs     = array();
				$cat_label = 'Bienestar Natural';
				if ( $terms && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $t ) {
						if ( 'sin-categorizar' !== $t->slug ) {
							$slugs[]   = $t->slug;
							$cat_label = $t->name;
						}
					}
				}

				$img_id  = $product->get_image_id();
				$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src();
				$is_extra_hidden = ( $opts['limit'] > 0 && $idx >= $opts['limit'] );
				?>
				<article class="sp-card" data-cats="<?php echo esc_attr( implode( ' ', $slugs ) ); ?>" data-name="<?php echo esc_attr( mb_strtolower( $title ) ); ?>" data-price="<?php echo esc_attr( $curr ); ?>" data-order="<?php echo esc_attr( $idx ); ?>"<?php echo $is_extra_hidden ? ' data-home-extra="1" style="display:none;"' : ''; ?>>
					<a href="<?php echo esc_url( $permalink ); ?>" class="sp-card-media">
						<?php if ( $pct > 0 ) : ?>
							<span class="sp-badge-discount">-<?php echo esc_html( $pct ); ?>%</span>
						<?php endif; ?>
						<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
					</a>
					<div class="sp-card-cat"><?php echo esc_html( $cat_label ); ?></div>
					<h3 class="sp-card-title"><a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a></h3>
					<p class="sp-card-excerpt"><?php echo esc_html( $clean_desc ); ?></p>
					<div class="sp-card-foot">
						<div class="sp-price-wrap">
							<?php if ( $reg > 0 && $sale > 0 && $sale < $reg ) : ?>
								<span class="sp-price-old">$<?php echo esc_html( number_format( $reg, 2 ) ); ?></span>
							<?php endif; ?>
							<span class="sp-price-now">$<?php echo esc_html( number_format( $curr, 2 ) ); ?></span>
						</div>
						<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
						   data-quantity="1"
						   class="sp-add-btn button product_type_simple add_to_cart_button ajax_add_to_cart"
						   data-product_id="<?php echo esc_attr( $pid ); ?>"
						   data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
						   aria-label="<?php echo esc_attr( 'Añadir ' . $title . ' al carrito' ); ?>"
						   rel="nofollow">+ Añadir</a>
					</div>
				</article>
				<?php
				$shown++;
			endforeach;
			?>
		</div>
	</section>

	<script>
	(function(){
		var root = document.querySelector('[data-sp-catalog="<?php echo esc_js( $uid ); ?>"]');
		if (!root) return;
		var grid = root.querySelector('.sp-grid');
		var cards = Array.prototype.slice.call(root.querySelectorAll('.sp-card'));
		var tabs = Array.prototype.slice.call(root.querySelectorAll('.sp-cat-tab'));
		var searchInput = root.querySelector('.sp-search-input');
		var sortSelect = root.querySelector('.sp-sort-select');
		var activeCat = 'all';
		var homeLimit = <?php echo (int) $opts['limit']; ?>;

		function update() {
			var q = (searchInput.value || '').trim().toLowerCase();
			var sortVal = sortSelect.value;
			var isFiltered = (activeCat !== 'all' || q !== '' || sortVal !== 'default');

			var visibleCards = cards.filter(function(card) {
				var cats = (card.getAttribute('data-cats') || '').split(' ');
				var name = card.getAttribute('data-name') || '';
				var text = card.textContent.toLowerCase();
				var catMatch = (activeCat === 'all' || cats.indexOf(activeCat) !== -1);
				var qMatch = (q === '' || name.indexOf(q) !== -1 || text.indexOf(q) !== -1);
				return catMatch && qMatch;
			});

			if (sortVal === 'price-asc') {
				visibleCards.sort(function(a, b){ return parseFloat(a.getAttribute('data-price')) - parseFloat(b.getAttribute('data-price')); });
			} else if (sortVal === 'price-desc') {
				visibleCards.sort(function(a, b){ return parseFloat(b.getAttribute('data-price')) - parseFloat(a.getAttribute('data-price')); });
			} else {
				visibleCards.sort(function(a, b){ return parseInt(a.getAttribute('data-order'), 10) - parseInt(b.getAttribute('data-order'), 10); });
			}

			cards.forEach(function(c){ c.style.display = 'none'; });
			visibleCards.forEach(function(c, i){
				if (!isFiltered && homeLimit > 0 && i >= homeLimit) {
					c.style.display = 'none';
				} else {
					c.style.display = 'flex';
					grid.appendChild(c);
				}
			});
		}

		tabs.forEach(function(tab){
			tab.addEventListener('click', function(){
				activeCat = tab.getAttribute('data-cat');
				tabs.forEach(function(t){ t.classList.remove('is-active'); });
				tab.classList.add('is-active');
				update();
			});
		});

		searchInput.addEventListener('input', update);
		sortSelect.addEventListener('change', update);
	})();
	</script>
	<?php
}

/**
 * Shortcode wrapper for the editorial catalog.
 */
add_shortcode( 'selene_editorial_shop', function () {
	ob_start();
	selene_render_catalog_section( array(
		'limit'  => -1,
		'use_h1' => true,
		'heading' => 'Tienda Oficial Selene Padilla',
	) );
	return ob_get_clean();
} );

/**
 * Replace WooCommerce "¡Oferta!" text with crisp "-XX%" percentage badge.
 */
add_filter( 'woocommerce_sale_flash', function ( $html, $post, $product ) {
	if ( ! $product || ! is_object( $product ) ) {
		return $html;
	}
	$reg  = (float) $product->get_regular_price();
	$sale = (float) $product->get_sale_price();
	if ( $reg > 0 && $sale > 0 && $sale < $reg ) {
		$pct = round( ( 1 - ( $sale / $reg ) ) * 100 );
		return '<span class="onsale">-' . esc_html( $pct ) . '%</span>';
	}
	return $html;
}, 20, 3 );

/**
 * Redirect legacy /checkout/ URL cleanly to /finalizar-compra/.
 */
add_action( 'template_redirect', function () {
	if ( is_404() && isset( $_SERVER['REQUEST_URI'] ) ) {
		$path = trim( (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ), '/' );
		if ( 'checkout' === $path && function_exists( 'wc_get_checkout_url' ) ) {
			wp_safe_redirect( wc_get_checkout_url(), 301 );
			exit;
		}
	}
} );

/**
 * Output SEO Meta Description, Open Graph, and JSON-LD Schema.
 */
add_action( 'wp_head', function () {
	$title = wp_get_document_title();
	$desc  = 'Suplementos botánicos originales a base de raíz de tejocote, espirulina y moringa en México. Envío gratis en Chihuahua capital y envíos a todo México.';
	$url   = home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );
	$image = content_url( '/uploads/2026/04/selene_padilla_00000999274-768x960.jpeg' );

	if ( function_exists( 'is_product' ) && is_product() ) {
		global $post;
		$product = wc_get_product( $post->ID );
		if ( $product ) {
			$raw = $product->get_short_description() ?: $product->get_description();
			if ( $raw ) {
				$desc = wp_trim_words( wp_strip_all_tags( str_replace( '*', '', $raw ) ), 24, '...' );
			}
			$img_id = $product->get_image_id();
			if ( $img_id ) {
				$image = wp_get_attachment_image_url( $img_id, 'large' ) ?: $image;
			}
		}
	}
	?>
	<meta name="description" content="<?php echo esc_attr( $desc ); ?>">
	<meta property="og:type" content="<?php echo ( function_exists( 'is_product' ) && is_product() ) ? 'product' : 'website'; ?>">
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $desc ); ?>">
	<meta property="og:url" content="<?php echo esc_url( $url ); ?>">
	<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
	<meta property="og:locale" content="es_MX">
	<script type="application/ld+json">
	<?php
	echo wp_json_encode( array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Organization',
		'name'        => 'Selene Padilla',
		'url'         => home_url( '/' ),
		'description' => 'Suplementación natural a base de raíz de tejocote y fórmulas botánicas en México.',
		'sameAs'      => array(
			'https://www.facebook.com/share/1CMiK9CV6m/?mibextid=wwXIfr',
			'https://www.tiktok.com/@eltejocotemerespalda?_r=1&_t=ZS-95tVRGDm5Ug',
		),
	) );
	?>
	</script>
	<?php
}, 5 );
