<?php
/**
 * Generic page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
$smt_body = sm_field( get_the_ID(), 'content' );
?>
<main id="main">
	<div class="wrap wrap--narrow">
		<header class="page-head">
			<?php smt_breadcrumbs( array( array( smt_page_title(), '' ) ) ); ?>
			<h1><?php echo esc_html( smt_page_title() ); ?></h1>
		</header>
		<div class="prose page-body"><?php echo wp_kses_post( apply_filters( 'the_content', $smt_body ) ); ?></div>
	</div>
</main>
<?php
get_footer();
