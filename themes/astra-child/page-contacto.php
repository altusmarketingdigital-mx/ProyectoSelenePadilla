<?php
/**
 * Botanical Editorial Contact Page (/contacto/).
 *
 * @package Astra_Child_Selene
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="primary" class="site-main" role="main">
	<section class="sp-section">
		<div class="sp-section-head">
			<div>
				<div class="sp-eyebrow">Atención Personalizada</div>
				<h1>Estamos Aquí para Acompañarte</h1>
				<p>¿Tienes dudas sobre qué fórmula o kit se adapta mejor a tu objetivo? Escríbenos directo y te orientamos paso a paso.</p>
			</div>
		</div>

		<div class="sp-contact-grid">
			<div class="sp-contact-card">
				<div class="sp-eyebrow">Canal Directo</div>
				<h2 style="font-size:28px; margin:0 0 10px 0;">Asesoría por WhatsApp</h2>
				<p style="color:var(--sp-muted); margin-bottom:20px;">
					Atención personal para ayudarte a elegir entre cápsula, tableta, raíz en trozo o kits aceleradores, además de dar seguimiento a tu envío.
				</p>
				<p style="margin:0 0 18px 0; font-size:14.5px;">
					<strong>Teléfono / WhatsApp:</strong> +52 614 241 7446<br>
					<strong>Correo:</strong> selenepadillacuu@gmail.com<br>
					<strong>Ubicación:</strong> Chihuahua, Chih., México
				</p>
				<a href="https://api.whatsapp.com/send?phone=+526142417446" target="_blank" rel="noopener noreferrer" class="sp-btn-primary">
					💬 Iniciar chat por WhatsApp →
				</a>
			</div>

			<div class="sp-contact-card" style="background:var(--sp-sand);">
				<div class="sp-eyebrow">Envíos y Pagos</div>
				<h2 style="font-size:28px; margin:0 0 10px 0;">Información de Pedidos</h2>
				<ul style="padding-left:18px; color:var(--sp-ink); margin:0 0 20px 0; display:grid; gap:10px;">
					<li><strong>Envío gratuito local:</strong> Disponible en Chihuahua capital (C.P. 31000–31699).</li>
					<li><strong>Pagos seguros:</strong> Tarjetas de crédito y débito procesadas con cifrado Stripe SSL.</li>
					<li><strong>Autenticidad garantizada:</strong> Todos nuestros frascos incluyen sello holográfico verificable.</li>
					<li><strong>Seguimiento:</strong> Consulta tus compras en cualquier momento desde <a href="<?php echo esc_url( home_url( '/mi-cuenta/' ) ); ?>" style="font-weight:700;">Mi cuenta</a>.</li>
				</ul>
				<a href="<?php echo esc_url( home_url( '/productos/' ) ); ?>" class="sp-btn-secondary">
					Explorar Catálogo
				</a>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
