<?php
/**
 * Sermon library with filters (search, series, speaker, topic).
 */
get_header();
mpej_page_hero( mpej_t( 'sermons' ), mpej_t( 'sermons_sub_page' ), mpej_t( 'sermons_title' ) );
// phpcs:disable WordPress.Security.NonceVerification
$cur_q       = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$cur_series  = isset( $_GET['series'] ) ? sanitize_title( wp_unslash( $_GET['series'] ) ) : ( is_tax( 'mpej_series' ) ? get_queried_object()->slug : '' );
$cur_topic   = isset( $_GET['topic'] ) ? sanitize_title( wp_unslash( $_GET['topic'] ) ) : ( is_tax( 'mpej_topic' ) ? get_queried_object()->slug : '' );
$cur_speaker = isset( $_GET['speaker'] ) ? sanitize_text_field( wp_unslash( $_GET['speaker'] ) ) : '';
// phpcs:enable
$filtered = $cur_q || $cur_series || $cur_topic || $cur_speaker;
?>
<div class="section">
	<div class="container">
		<form class="filters reveal" method="get" action="<?php echo esc_url( mpej_archive_url( 'mpej_sermon' ) ); ?>">
			<div class="filters__search">
				<?php echo mpej_icon( 'search' ); // phpcs:ignore ?>
				<label class="screen-reader-text" for="sq"><?php mpej_e( 'search' ); ?></label>
				<input id="sq" type="search" name="q" value="<?php echo esc_attr( $cur_q ); ?>" placeholder="<?php echo esc_attr( mpej_t( 'search_sermons' ) ); ?>">
			</div>
			<label class="screen-reader-text" for="sseries"><?php mpej_e( 'series' ); ?></label>
			<select id="sseries" name="series">
				<option value=""><?php mpej_e( 'all_series' ); ?></option>
				<?php foreach ( get_terms( array( 'taxonomy' => 'mpej_series', 'hide_empty' => true ) ) as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $cur_series, $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="sspeaker"><?php mpej_e( 'speaker' ); ?></label>
			<select id="sspeaker" name="speaker">
				<option value=""><?php mpej_e( 'all_speakers' ); ?></option>
				<?php foreach ( mpej_sermon_speakers() as $sp ) : ?>
					<option value="<?php echo esc_attr( $sp ); ?>" <?php selected( $cur_speaker, $sp ); ?>><?php echo esc_html( $sp ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="stopic"><?php mpej_e( 'topic' ); ?></label>
			<select id="stopic" name="topic">
				<option value=""><?php mpej_e( 'all_topics' ); ?></option>
				<?php foreach ( get_terms( array( 'taxonomy' => 'mpej_topic', 'hide_empty' => true ) ) as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $cur_topic, $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="btn btn--dark" type="submit"><?php mpej_e( 'filter' ); ?></button>
			<?php if ( $filtered ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( mpej_archive_url( 'mpej_sermon' ) ); ?>"><?php mpej_e( 'reset' ); ?></a>
			<?php endif; ?>
		</form>

		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card', 'sermon' );
				endwhile;
				?>
			</div>
			<?php mpej_pagination(); ?>
		<?php else : ?>
			<p class="empty"><?php mpej_e( 'no_sermons' ); ?></p>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
