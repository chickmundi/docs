<?php defined( 'ABSPATH' ) || exit; ?>
<h1><?php sm_e( 'Accès refusé', 'Access denied' ); ?></h1>
<p><?php sm_e( 'Votre rôle ne permet pas d’ouvrir cette page ou cet élément. Si vous pensez que c’est une erreur, contactez un administrateur STAR Mall.', 'Your role does not allow you to open this page or item. If you think this is a mistake, contact a STAR Mall administrator.' ); ?></p>
<p><a class="sm-btn" href="<?php echo esc_url( \StarMall\Router::url( \StarMall\Router::$app ) ); ?>"><?php sm_e( 'Retour au tableau de bord', 'Back to the dashboard' ); ?></a></p>
