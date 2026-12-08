<?php
/**
 * Template Name: Mentions légales / Confidentialité
 * Text comes from mall settings (legal_* or privacy_*), then the page body.
 */

use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
$smt_key  = 'privacy-policy' === get_post_field( 'post_name' ) ? 'privacy' : 'legal';
$smt_text = Settings::localized( $smt_key );
if ( '' === trim( $smt_text ) ) {
	$smt_text = sm_field( get_the_ID(), 'content' );
}
?>
<main id="main">
	<div class="wrap wrap--narrow">
		<header class="page-head">
			<?php smt_breadcrumbs( array( array( smt_page_title(), '' ) ) ); ?>
			<h1><?php echo esc_html( smt_page_title() ); ?></h1>
		</header>
		<div class="prose page-body">
			<?php if ( '' !== trim( wp_strip_all_tags( $smt_text ) ) ) : ?>
				<?php echo wp_kses_post( wpautop( $smt_text ) ); ?>
			<?php else : ?>
				<p class="notice notice--error"><?php sm_e( 'Ce texte doit être rédigé et validé par l’exploitant du centre avant la mise en ligne (Gestion du centre → Réglages).', 'This text must be written and approved by the mall operator before launch (Mall management → Settings).' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
