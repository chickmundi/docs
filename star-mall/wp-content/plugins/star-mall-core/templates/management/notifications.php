<?php
/**
 * Notification inbox (shared by both apps).
 */

use StarMall\Notifications;
use StarMall\Router;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$portal = 'portal' === Router::$app;
$items  = Notifications::inbox( $portal ? 'store' : 'mall', $portal ? sm_user_store_id() : 0, 100 );
?>
<div class="sm-head">
	<h1><?php sm_e( 'Notifications', 'Notifications' ); ?></h1>
	<?php echo View::form( 'notifications_read', 0, false, 'sm-inline' ); // phpcs:ignore ?><button class="sm-btn" type="submit"><?php sm_e( 'Tout marquer comme lu', 'Mark all as read' ); ?></button></form>
</div>
<?php if ( ! $items ) : ?>
	<?php echo View::empty_state( sm_t( 'Aucune notification.', 'No notifications.' ) ); // phpcs:ignore ?>
<?php endif; ?>
<ul class="sm-feed sm-feed--large">
	<?php foreach ( $items as $n ) : ?>
		<li class="<?php echo $n->unread ? 'is-unread' : ''; ?>">
			<strong><?php if ( $n->link ) : ?><a href="<?php echo esc_url( $n->link ); ?>"><?php endif; ?><?php echo esc_html( $n->title ); ?><?php if ( $n->link ) : ?></a><?php endif; ?></strong>
			<?php if ( $n->body ) : ?><p><?php echo nl2br( esc_html( $n->body ) ); ?></p><?php endif; ?>
			<time><?php echo View::mysql_date( $n->created_at ); // phpcs:ignore ?></time>
		</li>
	<?php endforeach; ?>
</ul>
