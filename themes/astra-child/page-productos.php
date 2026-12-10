<?php
/**
 * Unified Botanical Editorial Shop Page (/productos/).
 *
 * @package Astra_Child_Selene
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="primary" class="site-main" role="main">
	<?php
	selene_render_catalog_section( array(
		'limit'         => -1,
		'use_h1'        => true,
		'show_all_link' => false,
		'eyebrow'       => 'Tienda Oficial',
		'heading'       => 'Catálogo Completo Selene Padilla',
		'subtitle'      => 'Explora todas nuestras fórmulas originales, kits aceleradores y presentaciones de raíz de tejocote. Precios en MXN.',
	) );
	?>
</main>

<?php
get_footer();
