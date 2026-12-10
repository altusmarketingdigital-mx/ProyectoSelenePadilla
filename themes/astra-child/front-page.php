<?php
/**
 * Botanical Editorial Front Page Template for Selene Padilla.
 *
 * @package Astra_Child_Selene
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$uploads_url  = content_url( '/uploads' );
$hero_img     = $uploads_url . '/2026/04/selene_padilla_00000999274-768x960.jpeg';
$elv_plus_img = $uploads_url . '/2026/04/618272727227-20260421093031-300x300.png';
$mosaic_1     = $uploads_url . '/2026/04/selene_padilla_00000999074-768x1024.jpeg';
$mosaic_2     = $uploads_url . '/2026/04/selene_padilla_00042599074-768x768.jpeg';
$founder_img  = $uploads_url . '/2026/08/selene_padilla_0000113526246-600x989.jpeg';
?>

<main id="primary" class="site-main" role="main">

	<!-- HERO EDITORIAL -->
	<section id="inicio" class="sp-hero">
		<div>
			<div class="sp-eyebrow">Suplementación Natural Auténtica</div>
			<h1>Evoluciona tu bienestar de forma <em>natural</em></h1>
			<p class="sp-hero-desc">
				Fórmulas botánicas originales a base de raíz de tejocote, espirulina y moringa diseñadas para acompañarte con vitalidad, equilibrio y confianza en cada etapa de tu proceso.
			</p>
			<div class="sp-hero-ctas">
				<a href="<?php echo esc_url( home_url( '/productos/' ) ); ?>" class="sp-btn-primary">
					Explorar Tienda
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
				</a>
				<a href="https://api.whatsapp.com/send?phone=+526142417446" target="_blank" rel="noopener noreferrer" class="sp-btn-secondary">
					Asesoría por WhatsApp
				</a>
			</div>
			<div class="sp-hero-metrics">
				<div class="sp-metric">
					<strong>100% Original</strong>
					<span>Sello holográfico verificable</span>
				</div>
				<div class="sp-metric">
					<strong>Todo México</strong>
					<span>Envíos nacionales seguros</span>
				</div>
				<div class="sp-metric">
					<strong>6+ Años</strong>
					<span>Respaldando tu bienestar</span>
				</div>
			</div>
		</div>

		<div class="sp-hero-visual">
			<div class="sp-hero-photo">
				<img src="<?php echo esc_url( $hero_img ); ?>" alt="Suplemento botánico ELV Control+ de Selene Padilla" fetchpriority="high">
			</div>
			<a href="<?php echo esc_url( home_url( '/producto/elv-control/' ) ); ?>" class="sp-hero-float">
				<img src="<?php echo esc_url( $elv_plus_img ); ?>" alt="Frasco ELV Control+ 90 cápsulas">
				<div>
					<strong>ELV Control + · 90 Cápsulas</strong>
					<span>Raíz de tejocote, té verde y espirulina · $1,250 MXN</span>
				</div>
			</a>
		</div>
	</section>

	<!-- BARRA DE CONFIANZA -->
	<div class="sp-trust">
		<div class="sp-trust-inner">
			<div class="sp-trust-item">
				<div class="sp-trust-icon" aria-hidden="true">🌿</div>
				<div><strong>Origen Botánico</strong><span>Ingredientes seleccionados</span></div>
			</div>
			<div class="sp-trust-item">
				<div class="sp-trust-icon" aria-hidden="true">🛡️</div>
				<div><strong>Autenticidad QR</strong><span>Producto 100% original</span></div>
			</div>
			<div class="sp-trust-item">
				<div class="sp-trust-icon" aria-hidden="true">🚚</div>
				<div><strong>Envíos a Todo México</strong><span>Gratis en Chihuahua capital</span></div>
			</div>
			<div class="sp-trust-item">
				<div class="sp-trust-icon" aria-hidden="true">💳</div>
				<div><strong>Pago Protegido</strong><span>Tarjetas vía Stripe SSL</span></div>
			</div>
		</div>
	</div>

	<!-- CATÁLOGO EN VIVO (8 DESTACADOS INICIALES + FILTROS COMPLETOS) -->
	<?php
	selene_render_catalog_section( array(
		'limit'         => 8,
		'use_h1'        => false,
		'show_all_link' => true,
		'eyebrow'       => 'Catálogo Oficial',
		'heading'       => 'Fórmulas y Kits para tu Rutina',
		'subtitle'      => 'Filtra por presentación o arma tu tratamiento completo. Precios en pesos mexicanos (MXN).',
	) );
	?>

	<!-- FILOSOFÍA EDITORIAL -->
	<section id="filosofia" class="sp-editorial-band">
		<div class="sp-editorial-grid">
			<div class="sp-mosaic">
				<div class="sp-mosaic-img">
					<img src="<?php echo esc_url( $mosaic_1 ); ?>" alt="Suplemento natural en tabletas de raíz de tejocote" loading="lazy">
				</div>
				<div class="sp-mosaic-img is-offset">
					<img src="<?php echo esc_url( $mosaic_2 ); ?>" alt="Cápsulas X-Ganeem Moringa y Neem para bienestar diario" loading="lazy">
				</div>
			</div>

			<div>
				<div class="sp-eyebrow">Nuestra Filosofía</div>
				<h2 style="font-size:clamp(30px, 3.2vw, 42px); margin:0 0 14px 0; line-height:1.1;">
					Un viaje hacia tu mejor versión, guiado por la naturaleza
				</h2>
				<p style="color:var(--sp-muted); margin:0;">
					Creemos que la verdadera transformación no es una carrera de velocidad, sino un camino de autodescubrimiento y equilibrio. No se trata de “perder”, se trata de <strong>GANAR bienestar duradero</strong>.
				</p>

				<div class="sp-pillars">
					<div class="sp-pillar">
						<span class="sp-pillar-num">01</span>
						<div>
							<strong>Ganar Vitalidad</strong>
							<p>Reemplazar el cansancio por una energía renovada para disfrutar al máximo cada día.</p>
						</div>
					</div>
					<div class="sp-pillar">
						<span class="sp-pillar-num">02</span>
						<div>
							<strong>Ganar Confianza</strong>
							<p>Reconciliarte con tu imagen frente al espejo y sentirte cómoda y segura en tu propia piel.</p>
						</div>
					</div>
					<div class="sp-pillar">
						<span class="sp-pillar-num">03</span>
						<div>
							<strong>Ganar Salud Integral</strong>
							<p>Cuidar tu cuerpo desde adentro hacia afuera, respetando sus procesos naturales.</p>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- HISTORIA / ACOMPAÑAMIENTO -->
	<section class="sp-section">
		<div class="sp-founder">
			<div class="sp-founder-copy">
				<div class="sp-eyebrow">Acompañamiento Real</div>
				<h2>Te acompañamos en cada paso de tu transformación</h2>
				<p>
					No somos solo una tienda de suplementos. Somos una comunidad que cree que la innovación natural para tu bienestar diario es posible. Te orientamos para elegir la fórmula ideal según tu ritmo y metas.
				</p>
				<div class="sp-holistic-tags">
					<span class="sp-holistic-tag">Nutrición Consciente</span>
					<span class="sp-holistic-tag">Movimiento Diario</span>
					<span class="sp-holistic-tag">Paciencia y Amor Propio</span>
				</div>
				<div>
					<a href="https://api.whatsapp.com/send?phone=+526142417446" target="_blank" rel="noopener noreferrer" class="sp-btn-primary" style="background:var(--sp-gold); border-color:var(--sp-gold); color:#111915 !important;">
						Recibir asesoría personalizada →
					</a>
				</div>
			</div>
			<div class="sp-founder-photo">
				<img src="<?php echo esc_url( $founder_img ); ?>" alt="Selene Padilla presentando suplemento natural ELV Control" loading="lazy">
			</div>
		</div>
	</section>

	<!-- TESTIMONIOS -->
	<section id="testimonios" class="sp-section" style="padding-top:10px;">
		<div class="sp-section-head">
			<div>
				<div class="sp-eyebrow">Comunidad Verificada</div>
				<h2>Nuestros clientes nos recomiendan</h2>
				<p>Historias reales de constancia y acompañamiento con productos originales.</p>
			</div>
		</div>

		<div class="sp-testi-grid">
			<article class="sp-testi-card">
				<div>
					<div class="sp-stars" aria-label="5 de 5 estrellas">★★★★★</div>
					<p class="sp-testi-quote">“¡El mejor producto natural! Yo lo tomo ya por seis años.”</p>
				</div>
				<div class="sp-testi-author"><strong>Nena</strong><span>Clienta frecuente</span></div>
			</article>

			<article class="sp-testi-card">
				<div>
					<div class="sp-stars" aria-label="5 de 5 estrellas">★★★★★</div>
					<p class="sp-testi-quote">“Pues yo ya bajé 22 kilos en 6 meses gracias a Selene. Muy buen producto definitivamente.”</p>
				</div>
				<div class="sp-testi-author"><strong>Claudia Maldonado</strong><span>Compra verificada</span></div>
			</article>

			<article class="sp-testi-card">
				<div>
					<div class="sp-stars" aria-label="5 de 5 estrellas">★★★★★</div>
					<p class="sp-testi-quote">“Muchas gracias hermosa. Sí, ya van tres veces que lo uso y 1000 de 1000.”</p>
				</div>
				<div class="sp-testi-author"><strong>Denisse</strong><span>Compra verificada</span></div>
			</article>

			<article class="sp-testi-card">
				<div>
					<div class="sp-stars" aria-label="5 de 5 estrellas">★★★★★</div>
					<p class="sp-testi-quote">“Yo con tres botecitos de trocitos estoy en talla cinco y cuando inicié estaba en talla 13-14.”</p>
				</div>
				<div class="sp-testi-author"><strong>Clari Loria</strong><span>Compra verificada</span></div>
			</article>

			<article class="sp-testi-card">
				<div>
					<div class="sp-stars" aria-label="5 de 5 estrellas">★★★★★</div>
					<p class="sp-testi-quote">“Yo bajé 13 kilos en un mes con eso, muy contenta con los resultados.”</p>
				</div>
				<div class="sp-testi-author"><strong>Miriam Caballero</strong><span>Compra verificada</span></div>
			</article>

			<article class="sp-testi-card">
				<div>
					<div class="sp-stars" aria-label="5 de 5 estrellas">★★★★★</div>
					<p class="sp-testi-quote">“Yo llevo ocho kilos en cuatro meses, muchas tallas menos. Aquí vamos con constancia.”</p>
				</div>
				<div class="sp-testi-author"><strong>Carolvarzu</strong><span>Compra verificada</span></div>
			</article>
		</div>
	</section>

</main>

<?php
get_footer();
