<?php
/**
 * Bilingual helpers (French default, English secondary).
 * Works with Polylang when it is active; falls back to the site locale otherwise.
 */

defined( 'ABSPATH' ) || exit;

/** Current language code: 'fr' or 'en'. */
function mpej_lang() {
	if ( function_exists( 'pll_current_language' ) ) {
		$l = pll_current_language( 'slug' );
		if ( $l ) {
			return 'en' === $l ? 'en' : 'fr';
		}
	}
	return str_starts_with( determine_locale(), 'en' ) ? 'en' : 'fr';
}

/** Translate a UI label. */
function mpej_t( $key ) {
	static $dict = null;
	if ( null === $dict ) {
		$dict = apply_filters( 'mpej_strings', mpej_strings() );
	}
	if ( ! isset( $dict[ $key ] ) ) {
		return $key;
	}
	return 'en' === mpej_lang() ? $dict[ $key ][1] : $dict[ $key ][0];
}

/** Echo an escaped label. */
function mpej_e( $key ) {
	echo esc_html( mpej_t( $key ) );
}

/** Pick FR or EN from a pair, falling back to French. */
function mpej_pick( $fr, $en ) {
	return ( 'en' === mpej_lang() && '' !== trim( (string) $en ) ) ? $en : $fr;
}

function mpej_day_name( $d ) {
	return mpej_t( 'day_' . ( (int) $d % 7 ) );
}

function mpej_month_name( $m ) {
	return mpej_t( 'month_' . (int) $m );
}

/** "19:00" -> "19 h 00" (fr) / "7:00 PM" (en). */
function mpej_format_time( $hhmm ) {
	if ( ! preg_match( '/^(\d{1,2}):(\d{2})/', (string) $hhmm, $m ) ) {
		return (string) $hhmm;
	}
	$h = (int) $m[1];
	$i = $m[2];
	if ( 'en' === mpej_lang() ) {
		$suffix = $h >= 12 ? 'PM' : 'AM';
		$h12    = $h % 12 ? $h % 12 : 12;
		return $h12 . ':' . $i . ' ' . $suffix;
	}
	return $h . ' h ' . $i;
}

/** Long date for a DateTimeInterface: "dimanche 13 décembre 2026" / "Sunday, December 13, 2026". */
function mpej_format_date( $dt, $with_day = true ) {
	if ( ! $dt instanceof DateTimeInterface ) {
		return '';
	}
	$day   = mpej_day_name( (int) $dt->format( 'w' ) );
	$month = mpej_month_name( (int) $dt->format( 'n' ) );
	$d     = (int) $dt->format( 'j' );
	$y     = $dt->format( 'Y' );
	if ( 'en' === mpej_lang() ) {
		return ( $with_day ? $day . ', ' : '' ) . $month . ' ' . $d . ', ' . $y;
	}
	return ( $with_day ? mb_strtolower( $day ) . ' ' : '' ) . ( 1 === $d ? '1er' : $d ) . ' ' . mb_strtolower( $month ) . ' ' . $y;
}

function mpej_strings() {
	return array(
		// Navigation.
		'home'                 => array( 'Accueil', 'Home' ),
		'about'                => array( 'À propos', 'About' ),
		'history'              => array( 'Notre histoire', 'Our History' ),
		'vision'               => array( 'Vision & Mission', 'Vision & Mission' ),
		'beliefs'              => array( 'Nos croyances', 'Our Beliefs' ),
		'team'                 => array( 'Équipe pastorale', 'Pastoral Team' ),
		'sermons'              => array( 'Prédications', 'Sermons' ),
		'events'               => array( 'Événements', 'Events' ),
		'ministries'           => array( 'Ministères', 'Ministries' ),
		'blog'                 => array( 'Blogue', 'Blog' ),
		'contact'              => array( 'Contact', 'Contact' ),
		'give'                 => array( 'Faire un don', 'Give' ),
		'visit'                => array( 'Planifier ma visite', 'Plan My Visit' ),
		'menu'                 => array( 'Menu', 'Menu' ),
		'close'                => array( 'Fermer', 'Close' ),
		'skip'                 => array( 'Aller au contenu', 'Skip to content' ),
		'language'             => array( 'Langue', 'Language' ),
		'all_ministries'       => array( 'Tous les ministères', 'All ministries' ),
		// Home.
		'next_service'         => array( 'Prochain rassemblement dans', 'Next gathering in' ),
		'happening_now'        => array( 'Nous sommes en direct maintenant !', 'We are gathering right now!' ),
		'days'                 => array( 'jours', 'days' ),
		'hours'                => array( 'heures', 'hours' ),
		'minutes'              => array( 'min', 'min' ),
		'seconds'              => array( 'sec', 'sec' ),
		'welcome_kicker'       => array( 'Bienvenue', 'Welcome' ),
		'welcome_title'        => array( 'Une famille prête à vous accueillir', 'A family ready to welcome you' ),
		'learn_more_about'     => array( 'En savoir plus sur MPEJ', 'Learn more about MPEJ' ),
		'vision_kicker'        => array( 'Notre vision', 'Our Vision' ),
		'pillar_1'             => array( 'Enracinés en Christ', 'Rooted in Christ' ),
		'pillar_1_text'        => array( 'Des familles bâties sur le roc de la Parole, solidement attachées à Jésus.', 'Families built on the rock of the Word, firmly anchored in Jesus.' ),
		'pillar_2'             => array( 'Marcher dans la sainteté', 'Walking in Holiness' ),
		'pillar_2_text'        => array( 'Une vie mise à part pour Dieu, au quotidien, avec joie et intégrité.', 'A life set apart for God, every day, with joy and integrity.' ),
		'pillar_3'             => array( 'Puissance du Saint-Esprit', 'Power of the Holy Spirit' ),
		'pillar_3_text'        => array( 'La promesse du Père pour aujourd’hui : dons, onction et témoignage.', 'The Father’s promise for today: gifts, anointing and witness.' ),
		'impact_title'         => array( 'Lanaudière → Québec → Canada', 'Lanaudière → Québec → Canada' ),
		'impact_sub'           => array( 'Notre appel est d’influencer notre région, toucher notre province et impacter notre pays.', 'Our calling is to influence our region, reach our province and impact our nation.' ),
		'impact_1'             => array( 'Influencer', 'Influence' ),
		'impact_2'             => array( 'Toucher', 'Reach' ),
		'impact_3'             => array( 'Impacter', 'Impact' ),
		'services_title'       => array( 'Horaires des cultes', 'Service Times' ),
		'services_sub'         => array( 'Joignez-vous à nous — toute la famille est la bienvenue.', 'Join us — the whole family is welcome.' ),
		'weekly_rhythm'        => array( 'Notre semaine', 'Our week' ),
		'directions'           => array( 'Itinéraire', 'Get directions' ),
		'events_title'         => array( 'Événements à venir', 'Upcoming Events' ),
		'events_sub'           => array( 'Ne manquez rien de la vie de notre église.', 'Don’t miss a thing in the life of our church.' ),
		'see_all_events'       => array( 'Voir tous les événements', 'See all events' ),
		'ministries_title'     => array( 'Nos ministères', 'Our Ministries' ),
		'ministries_sub'       => array( 'Il y a une place pour vous ici.', 'There is a place for you here.' ),
		'sermons_title'        => array( 'Dernières prédications', 'Latest Sermons' ),
		'sermons_sub'          => array( 'Écoutez ou regardez nos derniers enseignements.', 'Listen to or watch our latest teachings.' ),
		'all_sermons'          => array( 'Voir toutes les prédications', 'See all sermons' ),
		'latest_message'       => array( 'Message le plus récent', 'Latest message' ),
		'verse_title'          => array( 'Verset de la semaine', 'Verse of the Week' ),
		'newsletter_title'     => array( 'Restez connectés', 'Stay Connected' ),
		'newsletter_sub'       => array( 'Recevez nos nouvelles, événements et prédications directement dans votre boîte courriel.', 'Get our news, events and sermons straight to your inbox.' ),
		'newsletter_ph'        => array( 'Votre adresse courriel', 'Your email address' ),
		'subscribe'            => array( 'S’abonner', 'Subscribe' ),
		'blog_title'           => array( 'Blogue & Nouvelles', 'Blog & News' ),
		'blog_sub'             => array( 'Réflexions, annonces et nouvelles de notre église.', 'Reflections, announcements and news from our church.' ),
		'contact_title'        => array( 'Nous joindre', 'Get in Touch' ),
		'learn_more'           => array( 'En savoir plus', 'Learn more' ),
		'read_more'            => array( 'Lire la suite', 'Read more' ),
		'see_all'              => array( 'Tout voir', 'See all' ),
		'discover'             => array( 'Découvrir', 'Discover' ),
		// Sermons.
		'sermons_sub_page'     => array( 'Explorez nos enseignements par orateur, série, date ou sujet.', 'Explore our teachings by speaker, series, date or topic.' ),
		'search_sermons'       => array( 'Rechercher une prédication…', 'Search sermons…' ),
		'all_speakers'         => array( 'Tous les orateurs', 'All speakers' ),
		'all_series'           => array( 'Toutes les séries', 'All series' ),
		'all_topics'           => array( 'Tous les sujets', 'All topics' ),
		'filter'               => array( 'Filtrer', 'Filter' ),
		'reset'                => array( 'Réinitialiser', 'Reset' ),
		'scripture'            => array( 'Références bibliques', 'Scripture' ),
		'notes'                => array( 'Notes', 'Notes' ),
		'download_pdf'         => array( 'Télécharger les notes (PDF)', 'Download notes (PDF)' ),
		'watch'                => array( 'Regarder', 'Watch' ),
		'listen'               => array( 'Écouter', 'Listen' ),
		'no_sermons'           => array( 'Aucune prédication trouvée.', 'No sermons found.' ),
		'speaker'              => array( 'Orateur', 'Speaker' ),
		'series'               => array( 'Série', 'Series' ),
		'topic'                => array( 'Sujet', 'Topic' ),
		'share'                => array( 'Partager', 'Share' ),
		'copy_link'            => array( 'Copier le lien', 'Copy link' ),
		'copied'               => array( 'Copié !', 'Copied!' ),
		'more_sermons'         => array( 'Autres prédications', 'More sermons' ),
		// Events.
		'events_sub_page'      => array( 'Rejoignez-nous pour nos prochains événements.', 'Join us for our upcoming events.' ),
		'list_view'            => array( 'Liste', 'List' ),
		'calendar_view'        => array( 'Calendrier', 'Calendar' ),
		'register'             => array( 'S’inscrire', 'Register' ),
		'registration_closed'  => array( 'Inscriptions fermées', 'Registration closed' ),
		'add_calendar'         => array( 'Ajouter au calendrier', 'Add to calendar' ),
		'google_calendar'      => array( 'Google Agenda', 'Google Calendar' ),
		'apple_calendar'       => array( 'Apple / Outlook (.ics)', 'Apple / Outlook (.ics)' ),
		'location'             => array( 'Lieu', 'Location' ),
		'spots_left'           => array( 'places restantes', 'spots left' ),
		'event_full'           => array( 'Complet', 'Full' ),
		'registration_title'   => array( 'Inscription à l’événement', 'Event registration' ),
		'people_count'         => array( 'Nombre de personnes', 'Number of people' ),
		'no_events'            => array( 'Aucun événement à venir pour le moment.', 'No upcoming events at the moment.' ),
		'date'                 => array( 'Date', 'Date' ),
		'time'                 => array( 'Heure', 'Time' ),
		'prev_month'           => array( 'Mois précédent', 'Previous month' ),
		'next_month'           => array( 'Mois suivant', 'Next month' ),
		'past_event'           => array( 'Cet événement est terminé.', 'This event has ended.' ),
		'free_entry'           => array( 'Entrée libre — aucune inscription requise.', 'Free entry — no registration needed.' ),
		// Ministries.
		'ministries_sub_page'  => array( 'Découvrez comment vous impliquer à MPEJ.', 'Discover how to get involved at MPEJ.' ),
		'leader'               => array( 'Responsable', 'Leader' ),
		'schedule'             => array( 'Horaire', 'Schedule' ),
		'gallery'              => array( 'Galerie', 'Gallery' ),
		'join_title'           => array( 'Rejoindre ce ministère', 'Join this ministry' ),
		'join_sub'             => array( 'Laissez-nous vos coordonnées et le responsable vous contactera.', 'Leave your details and the leader will contact you.' ),
		// Blog.
		'published_on'         => array( 'Publié le', 'Published on' ),
		'no_posts'             => array( 'Aucun article publié pour le moment.', 'No posts published yet.' ),
		'by'                   => array( 'par', 'by' ),
		'all_posts'            => array( 'Tous les articles', 'All posts' ),
		'older_posts'          => array( 'Articles précédents', 'Older posts' ),
		'newer_posts'          => array( 'Articles récents', 'Newer posts' ),
		// Give.
		'interac_title'        => array( 'Virement Interac', 'Interac e-Transfer' ),
		'interac_email'        => array( 'Courriel du virement', 'Transfer email' ),
		'give_sub'             => array( 'Votre générosité soutient l’œuvre de Dieu à travers MPEJ.', 'Your generosity supports God’s work through MPEJ.' ),
		// Contact & forms.
		'contact_sub'          => array( 'Nous serions heureux d’avoir de vos nouvelles.', 'We would love to hear from you.' ),
		'form_title'           => array( 'Envoyez-nous un message', 'Send us a message' ),
		'name'                 => array( 'Nom complet', 'Full name' ),
		'email'                => array( 'Adresse courriel', 'Email address' ),
		'phone'                => array( 'Téléphone', 'Phone' ),
		'subject'              => array( 'Sujet', 'Subject' ),
		'message'              => array( 'Message', 'Message' ),
		'message_optional'     => array( 'Message (optionnel)', 'Message (optional)' ),
		'send'                 => array( 'Envoyer', 'Send' ),
		'optional'             => array( 'optionnel', 'optional' ),
		'prayer_title'         => array( 'Demande de prière', 'Prayer Request' ),
		'prayer_sub'           => array( 'Partagez votre besoin : notre équipe d’intercession priera pour vous.', 'Share your need: our intercession team will pray for you.' ),
		'prayer_request'       => array( 'Votre demande de prière', 'Your prayer request' ),
		'confidential'         => array( 'Garder cette demande confidentielle (pasteurs seulement)', 'Keep this request confidential (pastors only)' ),
		'send_prayer'          => array( 'Envoyer ma demande', 'Send my request' ),
		'address'              => array( 'Adresse', 'Address' ),
		'phone_label'          => array( 'Téléphone', 'Phone' ),
		'email_label'          => array( 'Courriel', 'Email' ),
		'visit_sub'            => array( 'Nouveau à MPEJ ? Voici ce qu’il faut savoir avant votre première visite.', 'New to MPEJ? Here is what to know before your first visit.' ),
		'visit_form_title'     => array( 'Je viens dimanche !', 'I’m coming this Sunday!' ),
		'visit_form_sub'       => array( 'Dites-nous que vous venez : quelqu’un vous accueillera à la porte.', 'Let us know you’re coming: someone will greet you at the door.' ),
		'visit_date'           => array( 'Date de visite prévue', 'Planned visit date' ),
		'adults'               => array( 'Adultes', 'Adults' ),
		'children'             => array( 'Enfants', 'Children' ),
		'notes_optional'       => array( 'Notes (optionnel)', 'Notes (optional)' ),
		'confirm_visit'        => array( 'Confirmer ma visite', 'Confirm my visit' ),
		'ok_contact'           => array( 'Votre message a été envoyé. Merci !', 'Your message has been sent. Thank you!' ),
		'ok_prayer'            => array( 'Votre demande de prière a été reçue. Nous prions pour vous.', 'Your prayer request was received. We are praying for you.' ),
		'ok_visit'             => array( 'Merci ! Nous avons hâte de vous accueillir.', 'Thank you! We can’t wait to welcome you.' ),
		'ok_ministry'          => array( 'Merci ! Le responsable communiquera avec vous bientôt.', 'Thank you! The leader will contact you soon.' ),
		'ok_event'             => array( 'Inscription confirmée ! À bientôt.', 'Registration confirmed! See you soon.' ),
		'ok_newsletter'        => array( 'Merci de votre inscription !', 'Thanks for subscribing!' ),
		'err_generic'          => array( 'Une erreur est survenue. Veuillez réessayer.', 'Something went wrong. Please try again.' ),
		'err_required'         => array( 'Veuillez remplir les champs obligatoires.', 'Please fill in the required fields.' ),
		'err_email'            => array( 'Adresse courriel invalide.', 'Invalid email address.' ),
		'err_full'             => array( 'Désolé, il ne reste plus assez de places.', 'Sorry, there are not enough spots left.' ),
		'err_spam'             => array( 'Envoi bloqué. Patientez quelques secondes et réessayez.', 'Submission blocked. Wait a few seconds and try again.' ),
		// Misc.
		'nf_title'             => array( 'Page introuvable', 'Page not found' ),
		'nf_sub'               => array( 'Cette page n’existe pas ou a été déplacée.', 'This page does not exist or has been moved.' ),
		'back_home'            => array( 'Retour à l’accueil', 'Back to home' ),
		'search'               => array( 'Rechercher', 'Search' ),
		'search_results'       => array( 'Résultats pour', 'Results for' ),
		'no_results'           => array( 'Aucun résultat. Essayez d’autres mots.', 'No results. Try different words.' ),
		'footer_tagline'       => array( 'Une famille enracinée en Christ, remplie de l’Esprit, envoyée pour Lanaudière, le Québec et le Canada.', 'A family rooted in Christ, filled with the Spirit, sent to Lanaudière, Québec and Canada.' ),
		'quick_links'          => array( 'Liens rapides', 'Quick links' ),
		'follow_us'            => array( 'Suivez-nous', 'Follow us' ),
		'rights'               => array( 'Tous droits réservés.', 'All rights reserved.' ),
		'join_us'              => array( 'Joignez-vous à nous', 'Join us' ),
		'install_core'         => array( 'Activez l’extension MPEJ Core pour afficher ce contenu.', 'Activate the MPEJ Core plugin to display this content.' ),
		'every'                => array( 'Chaque', 'Every' ),
		// Days (0 = Sunday) and months.
		'day_0'                => array( 'Dimanche', 'Sunday' ),
		'day_1'                => array( 'Lundi', 'Monday' ),
		'day_2'                => array( 'Mardi', 'Tuesday' ),
		'day_3'                => array( 'Mercredi', 'Wednesday' ),
		'day_4'                => array( 'Jeudi', 'Thursday' ),
		'day_5'                => array( 'Vendredi', 'Friday' ),
		'day_6'                => array( 'Samedi', 'Saturday' ),
		'month_1'              => array( 'Janvier', 'January' ),
		'month_2'              => array( 'Février', 'February' ),
		'month_3'              => array( 'Mars', 'March' ),
		'month_4'              => array( 'Avril', 'April' ),
		'month_5'              => array( 'Mai', 'May' ),
		'month_6'              => array( 'Juin', 'June' ),
		'month_7'              => array( 'Juillet', 'July' ),
		'month_8'              => array( 'Août', 'August' ),
		'month_9'              => array( 'Septembre', 'September' ),
		'month_10'             => array( 'Octobre', 'October' ),
		'month_11'             => array( 'Novembre', 'November' ),
		'month_12'             => array( 'Décembre', 'December' ),
	);
}
