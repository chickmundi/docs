<?php
/**
 * Starter content (from the original MPEJ site), French + English.
 */

defined( 'ABSPATH' ) || exit;

function mpej_unsplash( $id, $w = 1600 ) {
	return 'https://images.unsplash.com/photo-' . $id . '?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=' . $w;
}

/** Convert "**Heading**\nText" paragraphs into block markup. */
function mpej_md_blocks( $md ) {
	$out = '';
	foreach ( preg_split( "/\n{2,}/", trim( $md ) ) as $chunk ) {
		$chunk = trim( $chunk );
		if ( preg_match( '/^\*\*(.+?)\*\*\s*\n?(.*)$/s', $chunk, $m ) ) {
			$out .= "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">" . esc_html( $m[1] ) . "</h3>\n<!-- /wp:heading -->\n\n";
			$chunk = trim( $m[2] );
			if ( '' === $chunk ) {
				continue;
			}
		}
		if ( preg_match( '/^\[mpej_[^\]]+\]$/', $chunk ) ) {
			$out .= "<!-- wp:shortcode -->\n" . $chunk . "\n<!-- /wp:shortcode -->\n\n";
			continue;
		}
		if ( preg_match( '/^## (.+)$/', $chunk, $m ) ) {
			$out .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $m[1] ) . "</h2>\n<!-- /wp:heading -->\n\n";
			continue;
		}
		$out .= "<!-- wp:paragraph -->\n<p>" . esc_html( $chunk ) . "</p>\n<!-- /wp:paragraph -->\n\n";
	}
	return $out;
}

function mpej_seed_data() {
	$history_fr = "La Mission du Plein Évangile de Joliette est née d'un profond désir de voir la ville de Joliette et la région de Lanaudière transformées par l'Évangile de Jésus-Christ. Fondée par une poignée de familles portant une vision commune, notre église a grandi au fil des années grâce à la fidélité de Dieu et à l'engagement de ses membres.\n\nAu fil du temps, MPEJ est devenue une famille d'église multigénérationnelle, unie autour de la Parole de Dieu, de la prière et de la puissance du Saint-Esprit. Nous avons vu des vies transformées, des familles restaurées et une communauté grandissante qui désire ardemment servir Dieu et son prochain.\n\nAujourd'hui, nous continuons d'avancer avec la même passion qui a marqué nos débuts : bâtir des familles profondément enracinées en Jésus-Christ, marchant dans la sainteté, et vivant dans la puissance et la promesse du Saint-Esprit.";
	$history_en = "Mission du Plein Évangile de Joliette was born from a deep desire to see the city of Joliette and the Lanaudière region transformed by the Gospel of Jesus Christ. Founded by a handful of families carrying a shared vision, our church has grown over the years through God's faithfulness and the commitment of its members.\n\nOver time, MPEJ has become a multigenerational church family, united around God's Word, prayer, and the power of the Holy Spirit. We have seen lives transformed, families restored, and a growing community eager to serve God and their neighbors.\n\nToday, we continue moving forward with the same passion that marked our beginnings: building families deeply rooted in Jesus Christ, walking in holiness, and living in the power and promise of the Holy Spirit.";

	$pages = array(
		'home'    => array(
			'fr' => array( 'Accueil', '' ),
			'en' => array( 'Home', '' ),
		),
		'about'   => array(
			'fr' => array( 'À propos', "La Mission du Plein Évangile de Joliette (MPEJ) est une famille d'église pentecôtiste, multigénérationnelle et accueillante, au cœur de Lanaudière. Nous croyons que Jésus sauve, guérit, baptise du Saint-Esprit et revient bientôt — et que chaque personne a une place dans la famille de Dieu.\n\n[mpej_subpages]" ),
			'en' => array( 'About', "The Full Gospel Mission of Joliette (MPEJ) is a welcoming, multigenerational Pentecostal church family in the heart of Lanaudière. We believe Jesus saves, heals, baptizes in the Holy Spirit and is coming again — and that every person has a place in God's family.\n\n[mpej_subpages]" ),
		),
		'history' => array(
			'parent' => 'about',
			'fr'     => array( 'Notre histoire', $history_fr ),
			'en'     => array( 'Our History', $history_en ),
		),
		'vision'  => array(
			'parent' => 'about',
			'fr'     => array( 'Vision & Mission', "Notre vision est de bâtir des familles profondément enracinées en Jésus-Christ, marchant dans la sainteté et vivant dans la puissance et la promesse du Saint-Esprit, unies pour influencer la région de Lanaudière, toucher le Québec et impacter le Canada pour la gloire de Dieu.\n\nNotre mission est de proclamer l'Évangile avec clarté et amour, de former des disciples fidèles à la Parole de Dieu, et de servir notre communauté avec compassion. Nous croyons que chaque personne, quel que soit son passé, a une place dans la famille de Dieu et un rôle à jouer dans son Royaume." ),
			'en'     => array( 'Vision & Mission', "Our vision is to build families deeply rooted in Jesus Christ, walking in holiness and living in the power and promise of the Holy Spirit, united to influence the Lanaudière region, reach Québec, and impact Canada for the glory of God.\n\nOur mission is to proclaim the Gospel with clarity and love, to form disciples faithful to God's Word, and to serve our community with compassion. We believe that every person, regardless of their past, has a place in God's family and a role to play in His Kingdom." ),
		),
		'beliefs' => array(
			'parent' => 'about',
			'fr'     => array( 'Nos croyances', "**La Bible**\nNous croyons que la Bible est la Parole inspirée de Dieu, notre autorité suprême pour la foi et la conduite de vie.\n\n**Le Dieu Trinitaire**\nNous croyons en un seul Dieu, éternellement existant en trois personnes : le Père, le Fils et le Saint-Esprit.\n\n**Jésus-Christ**\nNous croyons en la divinité de Jésus-Christ, sa naissance virginale, sa vie sans péché, sa mort expiatoire sur la croix, sa résurrection corporelle et son retour glorieux.\n\n**Le salut**\nNous croyons que le salut est un don de la grâce de Dieu, reçu par la foi en Jésus-Christ seul, et non par les œuvres.\n\n**Le baptême du Saint-Esprit**\nNous croyons au baptême du Saint-Esprit, accompagné de ses dons, disponible à tous les croyants pour l'édification de l'Église et pour vivre une vie de puissance et de sainteté.\n\n**L'Église**\nNous croyons que l'Église est le corps de Christ, appelée à adorer Dieu, faire des disciples et servir le monde avec amour." ),
			'en'     => array( 'Our Beliefs', "**The Bible**\nWe believe the Bible is the inspired Word of God, our supreme authority for faith and Christian living.\n\n**The Triune God**\nWe believe in one God, eternally existing in three persons: the Father, the Son, and the Holy Spirit.\n\n**Jesus Christ**\nWe believe in the deity of Jesus Christ, His virgin birth, sinless life, atoning death on the cross, bodily resurrection, and glorious return.\n\n**Salvation**\nWe believe salvation is a gift of God's grace, received through faith in Jesus Christ alone, and not by works.\n\n**Baptism of the Holy Spirit**\nWe believe in the baptism of the Holy Spirit, along with His gifts, available to all believers for the edification of the Church and to live a life of power and holiness.\n\n**The Church**\nWe believe the Church is the body of Christ, called to worship God, make disciples, and serve the world with love." ),
		),
		'team'    => array(
			'parent' => 'about',
			'fr'     => array( 'Équipe pastorale', "Les personnes qui servent notre famille d'église.\n\n[mpej_team]" ),
			'en'     => array( 'Pastoral Team', "The people who serve our church family.\n\n[mpej_team]" ),
		),
		'blog'    => array(
			'fr' => array( 'Blogue', '' ),
			'en' => array( 'Blog', '' ),
		),
		'give'    => array(
			'fr' => array( 'Faire un don', "Votre générosité soutient l'œuvre de Dieu à travers MPEJ : le culte, les ministères auprès des enfants et des jeunes, l'entraide et l'évangélisation à Joliette et au-delà.\n\n[mpej_interac]\n\n**Don en ligne**\nLe don en ligne par carte sera bientôt disponible. D'ici là, le virement Interac est la façon la plus simple de donner. Vous pouvez aussi donner en personne lors de nos cultes.\n\n**Reçus**\nIndiquez votre nom complet dans le message du virement afin que nous puissions vous remettre un reçu." ),
			'en' => array( 'Give', "Your generosity supports God's work through MPEJ: worship, ministries to children and youth, mutual aid and evangelism in Joliette and beyond.\n\n[mpej_interac]\n\n**Online giving**\nCard giving online will be available soon. Until then, Interac e-Transfer is the simplest way to give. You can also give in person during our services.\n\n**Receipts**\nPlease include your full name in the transfer message so we can send you a receipt." ),
		),
		'contact' => array(
			'fr' => array( 'Contact', "Nous serions heureux d'avoir de vos nouvelles.\n\n[mpej_contact_info]\n\n## Envoyez-nous un message\n\n[mpej_form type=\"contact\"]\n\n## Demande de prière\n\nPartagez votre besoin : notre équipe d'intercession priera pour vous.\n\n[mpej_form type=\"prayer\"]\n\n## Horaires des cultes\n\n[mpej_services]\n\n[mpej_map]" ),
			'en' => array( 'Contact', "We would love to hear from you.\n\n[mpej_contact_info]\n\n## Send us a message\n\n[mpej_form type=\"contact\"]\n\n## Prayer Request\n\nShare your need: our intercession team will pray for you.\n\n[mpej_form type=\"prayer\"]\n\n## Service Times\n\n[mpej_services]\n\n[mpej_map]" ),
		),
		'visit'   => array(
			'fr' => array( 'Planifier ma visite', "Nouveau à MPEJ ? Voici ce qu'il faut savoir avant votre première visite.\n\n**À quoi s'attendre**\nDès votre arrivée, notre équipe d'accueil sera là pour vous orienter et répondre à vos questions. Le culte dure environ 1h30 et comprend un temps de louange, un message biblique pratique et un moment de prière. Tenue décontractée bienvenue — venez comme vous êtes !\n\n**Stationnement**\nUn stationnement gratuit est disponible directement sur le terrain de l'église, avec des places réservées aux visiteurs près de l'entrée principale.\n\n**Ministère des enfants**\nNos équipes accueillent les enfants de 0 à 12 ans dans un environnement sécuritaire et adapté à leur âge, avec des leçons bibliques amusantes pendant le culte. Un membre de l'équipe pourra vous accompagner à l'inscription.\n\n## Horaires des cultes\n\n[mpej_services]\n\n## Je viens dimanche !\n\nDites-nous que vous venez : quelqu'un vous accueillera à la porte.\n\n[mpej_form type=\"visit\"]\n\n[mpej_map]" ),
			'en' => array( 'Plan My Visit', "New to MPEJ? Here is what to know before your first visit.\n\n**What to Expect**\nAs soon as you arrive, our welcome team will be there to guide you and answer your questions. The service lasts about 1.5 hours and includes worship, a practical Biblical message, and a time of prayer. Casual dress is welcome — come as you are!\n\n**Parking**\nFree parking is available right on the church grounds, with spots reserved for visitors near the main entrance.\n\n**Children's Ministry**\nOur teams welcome children ages 0-12 in a safe, age-appropriate environment with fun Bible lessons during the service. A team member can help you get checked in.\n\n## Service Times\n\n[mpej_services]\n\n## I'm coming this Sunday!\n\nLet us know you're coming: someone will greet you at the door.\n\n[mpej_form type=\"visit\"]\n\n[mpej_map]" ),
		),
	);

	$services = array(
		array( 'day' => 0, 'time' => '10:00', 'fr' => array( 'Culte dominical', 'Louange, prédication et communion fraternelle.' ), 'en' => array( 'Sunday Service', 'Worship, preaching, and fellowship.' ) ),
		array( 'day' => 3, 'time' => '19:00', 'fr' => array( 'Prière & Étude biblique', "Un temps de prière et d'approfondissement de la Parole." ), 'en' => array( 'Prayer & Bible Study', 'A time of prayer and deepening in the Word.' ) ),
		array( 'day' => 5, 'time' => '19:00', 'fr' => array( 'Jeunesse', 'Rencontre dynamique pour les jeunes.' ), 'en' => array( 'Youth Night', 'A dynamic gathering for youth.' ) ),
	);

	$ministries = array(
		array( 'slug' => 'enfants', 'img' => '1702905709201-0950a1a3190f', 'gallery' => array( '1713012633197-1426a345ca99', '1784037242790-f31c3544e36e' ), 'leader' => 'Sœur Marie Tremblay', 'fr' => array( 'Enfants', 'Un environnement sécuritaire et amusant où les enfants découvrent l’amour de Jésus.', 'Dimanche, pendant le culte' ), 'en' => array( 'Children', 'A safe and fun environment where children discover the love of Jesus.', 'Sunday, during the service' ) ),
		array( 'slug' => 'jeunesse', 'img' => '1569617084133-26942bb441f2', 'gallery' => array( '1594913434694-2164156256c0', '1484712401471-05c7215830eb' ), 'leader' => 'Frère Samuel Nguyen', 'fr' => array( 'Jeunesse', 'Un espace pour les adolescents pour grandir ensemble dans la foi.', 'Vendredi, 19 h 00' ), 'en' => array( 'Youth', 'A space for teens to grow together in faith.', 'Friday, 7:00 PM' ) ),
		array( 'slug' => 'femmes', 'img' => '1739301674016-45dddb02e2dd', 'gallery' => array(), 'leader' => 'Sœur Ruth Kabongo', 'fr' => array( 'Femmes', 'Encouragement, étude biblique et communion entre femmes.', '1er samedi du mois, 10 h 00' ), 'en' => array( 'Women', 'Encouragement, Bible study, and fellowship among women.', '1st Saturday of the month, 10:00 AM' ) ),
		array( 'slug' => 'hommes', 'img' => '1543702404-38c2035462ad', 'gallery' => array(), 'leader' => 'Frère Marc Dubois', 'fr' => array( 'Hommes', 'Un espace pour les hommes de grandir en tant que leaders spirituels.', '2e samedi du mois, 8 h 00' ), 'en' => array( 'Men', 'A space for men to grow as spiritual leaders.', '2nd Saturday of the month, 8:00 AM' ) ),
		array( 'slug' => 'louange', 'img' => '1696946909182-cfe43f3df18e', 'gallery' => array( '1715527390952-473eead65528', '1629756048557-9d773cba3bcb' ), 'leader' => 'Frère David Chick', 'fr' => array( 'Louange', 'L’équipe de louange qui conduit l’église dans l’adoration.', 'Répétitions le jeudi, 19 h 00' ), 'en' => array( 'Worship', 'The worship team leading the church in adoration.', 'Rehearsals Thursday, 7:00 PM' ) ),
		array( 'slug' => 'couples-familles', 'img' => '1651016931488-81a9600ac459', 'gallery' => array(), 'leader' => 'Pasteur Jean & Sœur Esther Baptiste', 'fr' => array( 'Couples & Familles', 'Renforcer les mariages et les familles enracinées en Christ.', 'Mensuel, dernier vendredi' ), 'en' => array( 'Couples & Families', 'Strengthening marriages and families rooted in Christ.', 'Monthly, last Friday' ) ),
		array( 'slug' => 'intercession-priere', 'img' => '1530688957198-8570b1819eeb', 'gallery' => array(), 'leader' => 'Sœur Claudette Roy', 'fr' => array( 'Intercession & Prière', 'Une équipe dévouée à la prière pour l’église et la communauté.', 'Mercredi, 19 h 00' ), 'en' => array( 'Intercession & Prayer', 'A team devoted to prayer for the church and community.', 'Wednesday, 7:00 PM' ) ),
		array( 'slug' => 'evangelisation-missions', 'img' => '1628717341663-0007b0ee2597', 'gallery' => array(), 'leader' => 'Frère Paul Mwamba', 'fr' => array( 'Évangélisation & Missions', 'Porter la bonne nouvelle à Joliette et au-delà.', 'Sur appel, selon les campagnes' ), 'en' => array( 'Evangelism & Missions', 'Bringing the good news to Joliette and beyond.', 'As needed, per outreach campaigns' ) ),
	);

	$events = array(
		array( 'img' => '1663162550932-f67b561e656f', 'start' => '2026-12-13T17:30', 'end' => '2026-12-13T21:00', 'location' => 'MPEJ, 13 Rue Baby, Joliette', 'cat' => 'community', 'reg' => true, 'cap' => 150, 'fr' => array( 'Souper communautaire de Noël', 'Un souper de Noël ouvert à toute la communauté de Joliette.' ), 'en' => array( 'Community Christmas Dinner', 'A Christmas dinner open to the whole Joliette community.' ) ),
		array( 'img' => '1507692049790-de58290a4334', 'start' => '2027-01-15T19:00', 'end' => '2027-01-15T21:30', 'location' => 'MPEJ, 13 Rue Baby, Joliette', 'cat' => 'worship', 'reg' => false, 'cap' => 0, 'fr' => array( 'Soirée de louange et prière', 'Une soirée spéciale de louange et d’intercession pour notre église et notre région.' ), 'en' => array( 'Worship & Prayer Night', 'A special evening of worship and intercession for our church and region.' ) ),
		array( 'img' => '1689782243186-ac0da84bb1ff', 'start' => '2027-02-20T09:00', 'end' => '2027-02-20T16:00', 'location' => 'MPEJ, 13 Rue Baby, Joliette', 'cat' => 'women', 'reg' => true, 'cap' => 80, 'fr' => array( 'Conférence Femmes : Racines', 'Une journée d’enseignement et de communion pour les femmes de MPEJ.' ), 'en' => array( 'Women’s Conference: Roots', 'A day of teaching and fellowship for the women of MPEJ.' ) ),
		array( 'img' => '1507874457470-272b3c8d8ee2', 'start' => '2027-03-12T17:00', 'end' => '2027-03-14T15:00', 'location' => 'Camp Lanaudière', 'map' => 'Lanaudière, QC', 'cat' => 'youth', 'reg' => true, 'cap' => 40, 'fr' => array( 'Camp Jeunesse', 'Un week-end de camp pour les jeunes, plein d’activités et d’enseignement biblique.' ), 'en' => array( 'Youth Camp', 'A weekend camp for youth, full of activities and Bible teaching.' ) ),
	);

	$event_cats = array(
		'community' => array( 'Communauté', 'Community' ),
		'worship'   => array( 'Louange', 'Worship' ),
		'women'     => array( 'Femmes', 'Women' ),
		'youth'     => array( 'Jeunesse', 'Youth' ),
	);

	$series = array(
		'foundations' => array( 'Fondations', 'Foundations' ),
		'spirit'      => array( 'Vivre par l’Esprit', 'Life in the Spirit' ),
	);

	$sermons = array(
		array( 'date' => '2026-09-20', 'series' => 'foundations', 'speaker' => 'Pasteur Jean Baptiste', 'img' => '1522158637959-30385a09e0da', 'topics' => array( array( 'foi', 'faith' ), array( 'fondations', 'foundations' ) ), 'fr' => array( 'Le fondement de notre foi', 'Matthieu 7:24-27', 'Dans ce message, le pasteur Jean Baptiste explore ce que signifie bâtir sa vie sur le roc de la Parole de Dieu plutôt que sur le sable des circonstances changeantes. Une prédication essentielle pour quiconque désire une foi qui résiste aux tempêtes de la vie.' ), 'en' => array( 'The Foundation of Our Faith', 'Matthew 7:24-27', 'In this message, Pastor Jean Baptiste explores what it means to build your life on the rock of God’s Word rather than the shifting sand of circumstances. An essential teaching for anyone who wants a faith that withstands life’s storms.' ) ),
		array( 'date' => '2026-09-13', 'series' => 'spirit', 'speaker' => 'Pasteur Jean Baptiste', 'img' => '1507692049790-de58290a4334', 'topics' => array( array( 'foi', 'faith' ) ), 'fr' => array( 'Marcher par la foi et non par la vue', '2 Corinthiens 5:7', 'Comment avancer avec confiance quand on ne voit pas encore la réponse ? Un appel à faire confiance à Dieu au-delà des apparences.' ), 'en' => array( 'Walking by Faith, Not by Sight', '2 Corinthians 5:7', 'How do we move forward with confidence when we cannot yet see the answer? A call to trust God beyond appearances.' ) ),
		array( 'date' => '2026-09-06', 'series' => 'spirit', 'speaker' => 'Sœur Claudette Roy', 'img' => '1604745372175-27daa24a0a0e', 'topics' => array( array( 'prière', 'prayer' ) ), 'fr' => array( 'La puissance de la prière', 'Jacques 5:16', 'Sœur Claudette partage sur la puissance transformatrice de la prière intercessive et comment elle a vu Dieu répondre de façon extraordinaire au fil des années de ministère.' ), 'en' => array( 'The Power of Prayer', 'James 5:16', 'Sister Claudette shares on the transformative power of intercessory prayer and how she has seen God answer in extraordinary ways throughout her years of ministry.' ) ),
		array( 'date' => '2026-08-30', 'series' => 'foundations', 'speaker' => 'Pasteur Jean Baptiste', 'img' => '1477281765962-ef34e8bb0967', 'topics' => array( array( 'fondations', 'foundations' ), array( 'identité', 'identity' ) ), 'fr' => array( 'Enracinés en Christ', 'Colossiens 2:6-7', 'Être enraciné en Christ, c’est puiser chaque jour sa force et son identité en lui. Un message sur la croissance spirituelle durable.' ), 'en' => array( 'Rooted in Christ', 'Colossians 2:6-7', 'Being rooted in Christ means drawing our strength and identity from Him every day. A message on lasting spiritual growth.' ) ),
		array( 'date' => '2026-08-23', 'series' => 'foundations', 'speaker' => 'Frère Samuel Nguyen', 'img' => '', 'topics' => array( array( 'sainteté', 'holiness' ) ), 'fr' => array( 'La sainteté, notre appel', '1 Pierre 1:15-16', 'La sainteté n’est pas un fardeau, mais une invitation à refléter le caractère de Dieu dans chaque domaine de notre vie.' ), 'en' => array( 'Holiness, Our Calling', '1 Peter 1:15-16', 'Holiness is not a burden but an invitation to reflect God’s character in every area of our lives.' ) ),
		array( 'date' => '2026-08-16', 'series' => 'spirit', 'speaker' => 'Pasteur Jean Baptiste', 'img' => '', 'topics' => array( array( 'saint-esprit', 'holy-spirit' ) ), 'fr' => array( 'Vivre dans la puissance du Saint-Esprit', 'Actes 1:8', 'La promesse du Saint-Esprit est pour aujourd’hui. Découvrez comment recevoir sa puissance pour être témoin de Jésus au quotidien.' ), 'en' => array( 'Living in the Power of the Holy Spirit', 'Acts 1:8', 'The promise of the Holy Spirit is for today. Discover how to receive His power to be a witness for Jesus every day.' ) ),
	);

	$team = array(
		array( 'name' => 'Pasteur Jean Baptiste', 'img' => '1647456605091-ab3e1b4baf8c', 'fr' => array( 'Pasteur principal', 'Le pasteur Jean Baptiste sert la Mission du Plein Évangile de Joliette depuis plus de 15 ans avec sa femme. Passionné par la Parole de Dieu et le développement des familles, il croit profondément à l’appel de MPEJ à influencer Lanaudière, le Québec et le Canada.' ), 'en' => array( 'Senior Pastor', 'Pastor Jean Baptiste has served Mission du Plein Évangile de Joliette for over 15 years alongside his wife. Passionate about God’s Word and family development, he deeply believes in MPEJ’s calling to influence Lanaudière, Québec, and Canada.' ) ),
		array( 'name' => 'Claudette Roy', 'img' => '1573496359142-b8d87734a5a2', 'fr' => array( 'Pasteure associée, Intercession & Prière', 'Sœur Claudette dirige le ministère de prière et d’intercession de MPEJ. Sa passion pour la présence de Dieu inspire toute la communauté à chercher le Seigneur avec ferveur.' ), 'en' => array( 'Associate Pastor, Intercession & Prayer', 'Sister Claudette leads MPEJ’s prayer and intercession ministry. Her passion for God’s presence inspires the whole community to seek the Lord earnestly.' ) ),
		array( 'name' => 'Samuel Nguyen', 'img' => '1560250097-0b93528c311a', 'fr' => array( 'Pasteur des jeunes & évangélisation', 'Frère Samuel a un cœur particulier pour la nouvelle génération et pour l’évangélisation. Il dirige le ministère jeunesse et coordonne les efforts missionnaires de l’église.' ), 'en' => array( 'Youth & Evangelism Pastor', 'Brother Samuel has a special heart for the next generation and for evangelism. He leads the youth ministry and coordinates the church’s mission efforts.' ) ),
	);

	$categories = array(
		'teaching' => array( 'Enseignement', 'Teaching' ),
		'events'   => array( 'Événements', 'Events' ),
		'news'     => array( 'Annonces', 'Announcements' ),
	);

	$posts = array(
		array( 'date' => '2026-09-18 09:00:00', 'cat' => 'news', 'img' => '1522158637959-30385a09e0da', 'author' => 'Pasteur Jean Baptiste', 'fr' => array( 'Un nouveau chapitre pour MPEJ', 'Nous sommes ravis de partager les nouvelles perspectives de notre église pour cette nouvelle saison.', 'Nous sommes ravis de partager les nouvelles perspectives de notre église pour cette nouvelle saison. Dieu continue de faire des choses merveilleuses parmi nous et nous voulons vous tenir informés.' ), 'en' => array( 'A New Chapter for MPEJ', 'We’re excited to share our church’s new vision for this upcoming season.', 'We’re excited to share our church’s new vision for this upcoming season. God continues to do wonderful things among us and we want to keep you informed.' ) ),
		array( 'date' => '2026-09-10 09:00:00', 'cat' => 'events', 'img' => '1570786032462-2efc3ca8fccd', 'author' => 'Équipe de louange', 'fr' => array( 'Retour sur la conférence de louange', 'Un temps fort de louange et d’unité qui a marqué toute notre communauté.', 'Un temps fort de louange et d’unité qui a marqué toute notre communauté. Merci à tous ceux qui ont participé et servi.' ), 'en' => array( 'Recap: Worship Conference', 'A powerful time of worship and unity that marked our whole community.', 'A powerful time of worship and unity that marked our whole community. Thank you to everyone who participated and served.' ) ),
		array( 'date' => '2026-08-28 09:00:00', 'cat' => 'teaching', 'img' => '1599950833329-ec730b714e38', 'author' => 'Pasteur Jean Baptiste', 'fr' => array( 'Trois façons de grandir dans votre foi cette saison', 'Quelques pistes pratiques pour approfondir votre marche avec Dieu.', "Quelques pistes pratiques pour approfondir votre marche avec Dieu : la prière quotidienne, la lecture biblique et la communion fraternelle.\n\n**1. La prière quotidienne**\nPrenez un moment chaque jour pour parler à Dieu et l'écouter.\n\n**2. La lecture biblique**\nLisez un passage chaque jour et demandez au Saint-Esprit de vous éclairer.\n\n**3. La communion fraternelle**\nEntourez-vous de frères et sœurs qui vous encouragent à grandir." ), 'en' => array( 'Three Ways to Grow in Your Faith This Season', 'A few practical ways to deepen your walk with God.', "A few practical ways to deepen your walk with God: daily prayer, Bible reading, and fellowship.\n\n**1. Daily prayer**\nTake a moment each day to talk to God and listen to Him.\n\n**2. Bible reading**\nRead a passage every day and ask the Holy Spirit to open your eyes.\n\n**3. Fellowship**\nSurround yourself with brothers and sisters who encourage you to grow." ) ),
	);

	return compact( 'pages', 'services', 'ministries', 'events', 'event_cats', 'series', 'sermons', 'team', 'categories', 'posts' );
}
