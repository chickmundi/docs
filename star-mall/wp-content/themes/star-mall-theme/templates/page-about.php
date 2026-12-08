<?php
/**
 * Template Name: À propos / About
 */

use StarMall\Settings;
use StarMall\Stores;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
$smt_body  = sm_field( get_the_ID(), 'content' );
$smt_count = count( Stores::query_public() );
?>
<main id="main">
	<div class="wrap">
		<header class="page-head">
			<?php smt_breadcrumbs( array( array( smt_page_title(), '' ) ) ); ?>
			<h1><?php echo esc_html( Settings::localized( 'about_title' ) ); ?></h1>
			<p class="lede"><?php echo esc_html( Settings::localized( 'about_text' ) ); ?></p>
		</header>
		<div class="two-col page-body">
			<div class="prose">
				<?php if ( '' !== trim( wp_strip_all_tags( $smt_body ) ) ) : ?>
					<?php echo wp_kses_post( apply_filters( 'the_content', $smt_body ) ); ?>
				<?php else : ?>
					<p><?php echo esc_html( sprintf( sm_t( 'STAR Mall est exploité par %1$s. Le centre accueille aujourd’hui %2$d enseignes présentées sur ce site.', 'STAR Mall is operated by %1$s. It currently hosts %2$d brands listed on this site.' ), Settings::get( 'operator' ), $smt_count ) ); ?></p>
				<?php endif; ?>
			</div>
			<div>
				<ul class="pillars" style="margin-top:0">
					<li><a href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><strong><?php sm_e( 'Boutiques', 'Stores' ); ?></strong><span><?php sm_e( 'L’annuaire complet, de A à Z', 'The full directory, A to Z' ); ?></span></a></li>
					<li><a href="<?php echo esc_url( home_url( '/dining/' ) ); ?>"><strong><?php sm_e( 'Gastronomie', 'Dining' ); ?></strong><span><?php sm_e( 'Cafés, boulangerie et desserts', 'Cafés, bakery and desserts' ); ?></span></a></li>
					<li><a href="<?php echo esc_url( home_url( '/visit/' ) ); ?>"><strong><?php sm_e( 'Visite', 'Visit' ); ?></strong><span><?php sm_e( 'Adresse, accès et contact', 'Address, access and contact' ); ?></span></a></li>
					<li><a href="<?php echo esc_url( home_url( '/tenant-portal/' ) ); ?>"><strong><?php sm_e( 'Espace enseignes', 'For tenants' ); ?></strong><span><?php sm_e( 'Gérer sa vitrine sur le site', 'Manage your store page' ); ?></span></a></li>
				</ul>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
