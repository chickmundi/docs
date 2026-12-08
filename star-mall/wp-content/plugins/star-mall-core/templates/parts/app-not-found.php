<?php defined( 'ABSPATH' ) || exit; ?>
<h1><?php sm_e( 'Page introuvable', 'Page not found' ); ?></h1>
<p><?php sm_e( 'Cette page n’existe pas dans votre espace.', 'This page does not exist in your workspace.' ); ?></p>
<p><a class="sm-btn" href="<?php echo esc_url( \StarMall\Router::url( \StarMall\Router::$app ) ); ?>"><?php sm_e( 'Retour au tableau de bord', 'Back to the dashboard' ); ?></a></p>
