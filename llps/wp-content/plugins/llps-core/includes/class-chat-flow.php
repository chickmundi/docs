<?php
/**
 * Deterministic parts of the assistant:
 * - a guided "Book a service" flow that collects the details step by step
 *   and sends them to the team as a lead (works with or without an AI key);
 * - everyday intents (greetings, contact details, areas, services, pricing,
 *   free quotes, hours, thanks) answered from Business Info, so the no-key
 *   mode never dead-ends.
 *
 * Every answer comes from LLPS settings or published content. Nothing here
 * promises dates, prices or response times.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Chat_Flow {

	const STEPS = array( 'group', 'property', 'community', 'details', 'timeframe', 'name', 'contact', 'confirm' );

	/* ------------------------------------------------------------------ */
	/* Booking flow                                                        */
	/* ------------------------------------------------------------------ */

	public static function wants_booking( string $m ): bool {
		$m = self::norm( $m );
		if ( preg_match( '/\b(are|is|do|does|how much|cost|price)\b.*\b(quote|estimate)s?\b.*\?$/', $m ) ) {
			return false; // "Are your quotes free?" is a question, not a request.
		}
		return (bool) preg_match( '/\b(book|booking|schedule|appointment|reserve|sign me up|sign up|hire (you|llps)|request (a )?(free )?(quote|estimate)|get (a )?(free )?(quote|estimate)|need (a )?(quote|estimate)|want (a )?(quote|estimate)|start (a )?(quote|request)|reserver|rendez-vous|soumission|devis)\b/u', $m );
	}

	/**
	 * Route a message through the booking flow.
	 *
	 * @param array $state Chat session state (by reference).
	 * @return array|null Reply array or null when the flow doesn't apply.
	 */
	public static function booking( string $message, array &$state, string $session ): ?array {
		$active = ! empty( $state['book'] );
		if ( ! $active && ! self::wants_booking( $message ) ) {
			return null;
		}
		$m = self::norm( $message );

		if ( $active && preg_match( '/^(cancel|stop|quit|exit|never ?mind|annuler)\b/', $m ) ) {
			unset( $state['book'] );
			return self::reply( __( 'No problem, I\'ve cancelled that request. Is there anything else I can help with?', 'llps-core' ), self::menu_chips() );
		}

		if ( ! $active ) {
			if ( ! empty( $state['lead'] ) ) {
				return self::reply( sprintf( __( 'Your request is already with our team. To add anything or change it, call us at %s.', 'llps-core' ), llps_get( 'phone' ) ), array( __( 'What services do you offer?', 'llps-core' ) ) );
			}
			$state['book'] = array( 'step' => 'group', 'd' => array(), 'edit' => false );
			$group         = self::detect_group( $m );
			if ( $group ) {
				$state['book']['d']['group']   = $group;
				$state['book']['d']['service'] = self::detect_service( $m, $group );
				$state['book']['step']         = 'property';
				$label                         = llps_service_groups()[ $group ]['label'];
				/* translators: %s: service name */
				return self::ask( $state, sprintf( __( 'Great, let\'s set up your %s request. It takes about a minute, and you can type "cancel" at any time.', 'llps-core' ), strtolower( $state['book']['d']['service'] ?: $label ) ) . "\n\n" );
			}
			return self::ask( $state, __( 'Happy to help you book a service. I\'ll ask a few quick questions, then send your request to our team. You can type "cancel" at any time.', 'llps-core' ) . "\n\n" );
		}

		$b    = &$state['book'];
		$step = $b['step'];
		$ok   = self::take( $step, $message, $b['d'] );
		if ( true !== $ok ) {
			return self::ask( $state, $ok . "\n\n" );
		}

		if ( 'confirm' === $step ) {
			return self::confirmed( $message, $state, $session );
		}

		$b['step'] = $b['edit'] ? 'confirm' : self::next_step( $step, $b['d'] );
		$b['edit'] = false;
		return self::ask( $state, '' );
	}

	private static function next_step( string $step, array $d ): string {
		$i = array_search( $step, self::STEPS, true );
		foreach ( array_slice( self::STEPS, $i + 1 ) as $s ) {
			if ( 'confirm' === $s || empty( $d[ self::field_for( $s ) ] ) ) {
				return $s;
			}
		}
		return 'confirm';
	}

	private static function field_for( string $step ): string {
		return array( 'group' => 'group', 'property' => 'property_type', 'community' => 'community', 'details' => 'description', 'timeframe' => 'timeframe', 'name' => 'name', 'contact' => 'contact' )[ $step ] ?? $step;
	}

	/** Ask the question for the current step. */
	private static function ask( array $state, string $prefix ): array {
		$d    = $state['book']['d'];
		$step = $state['book']['step'];
		switch ( $step ) {
			case 'group':
				$chips = array_values( array_map( static fn( $g ) => $g['label'], llps_service_groups() ) );
				return self::reply( $prefix . __( 'Which service do you need?', 'llps-core' ), $chips, 'choice' );
			case 'property':
				return self::reply( $prefix . __( 'What type of property is it?', 'llps-core' ), array( __( 'Residential', 'llps-core' ), __( 'Commercial', 'llps-core' ), __( 'Acreage', 'llps-core' ) ), 'choice' );
			case 'community':
				$chips   = llps_areas();
				$chips[] = __( 'Somewhere else', 'llps-core' );
				return self::reply( $prefix . __( 'Which community is the property in?', 'llps-core' ), $chips, 'choice' );
			case 'details':
				return self::reply( $prefix . __( 'In a sentence or two, what would you like done? Anything we should know about the property?', 'llps-core' ), array(), 'text' );
			case 'timeframe':
				return self::reply( $prefix . __( 'When would you like it done?', 'llps-core' ), self::timeframes(), 'choice' );
			case 'name':
				return self::reply( $prefix . __( 'What\'s your name?', 'llps-core' ), array(), 'text' );
			case 'contact':
				return self::reply( $prefix . __( 'What\'s the best phone number or email to reach you?', 'llps-core' ), array(), 'text' );
			default:
				return self::summary( $d, $prefix );
		}
	}

	private static function summary( array $d, string $prefix = '' ): array {
		$groups = llps_service_groups();
		$rows   = array(
			__( 'Service', 'llps-core' )   => $d['service'] ?: ( $groups[ $d['group'] ?? 'other' ]['label'] ?? '' ),
			__( 'Property', 'llps-core' )  => $d['property_type'] ?? '',
			__( 'Location', 'llps-core' )  => $d['community'] ?? '',
			__( 'Details', 'llps-core' )   => $d['description'] ?? '',
			__( 'Timing', 'llps-core' )    => $d['timeframe'] ?? '',
			__( 'Name', 'llps-core' )      => $d['name'] ?? '',
			__( 'Contact', 'llps-core' )   => trim( ( $d['phone'] ?? '' ) . ' ' . ( $d['email'] ?? '' ) ),
		);
		$lines = array();
		foreach ( $rows as $k => $v ) {
			if ( '' !== (string) $v ) {
				$lines[] = '- **' . $k . ':** ' . $v;
			}
		}
		$text = $prefix . __( 'Here\'s your request:', 'llps-core' ) . "\n" . implode( "\n", $lines ) . "\n\n" .
			sprintf( __( 'May %s contact you about this request? Your details are only used to respond to you.', 'llps-core' ), llps_get( 'short_name' ) );
		return self::reply( $text, array( __( 'Yes, send my request', 'llps-core' ), __( 'Change something', 'llps-core' ), __( 'Cancel', 'llps-core' ) ), 'choice' );
	}

	/**
	 * Validate and store the answer for a step.
	 *
	 * @return true|string True when accepted, otherwise the reason to re-ask.
	 */
	private static function take( string $step, string $raw, array &$d ) {
		$m   = self::norm( $raw );
		$raw = trim( wp_strip_all_tags( $raw ) );
		switch ( $step ) {
			case 'group':
				$g = self::detect_group( $m );
				if ( ! $g ) {
					return __( 'Sorry, I didn\'t catch which service. Please pick one below.', 'llps-core' );
				}
				$d['group']   = $g;
				$d['service'] = self::detect_service( $m, $g );
				return true;
			case 'property':
				if ( preg_match( '/acreage|acre|farm|rural|country/', $m ) ) {
					$d['property_type'] = 'Acreage';
				} elseif ( preg_match( '/\b(commercial|business|office|store|shop|parking|condo|apartment|strata|church|school|mall)\b/', $m ) ) {
					$d['property_type'] = 'Commercial';
				} elseif ( preg_match( '/residential|home|house|my place|duplex|townhouse|resid|maison/', $m ) ) {
					$d['property_type'] = 'Residential';
				} else {
					return __( 'Is it a home (residential), a business (commercial) or an acreage?', 'llps-core' );
				}
				return true;
			case 'community':
				foreach ( llps_areas() as $a ) {
					if ( false !== strpos( $m, strtolower( $a ) ) ) {
						$d['community'] = $a;
						return true;
					}
				}
				if ( preg_match( '/^somewhere else$|^other$/', $m ) ) {
					return __( 'Which town or neighbourhood is it in?', 'llps-core' );
				}
				if ( mb_strlen( $raw ) < 2 || mb_strlen( $raw ) > 80 ) {
					return __( 'Which town or neighbourhood is the property in?', 'llps-core' );
				}
				$d['community']   = sanitize_text_field( $raw );
				$d['area_unsure'] = true;
				return true;
			case 'details':
				if ( mb_strlen( $raw ) < 4 ) {
					return __( 'Could you tell me a little more about the work you need?', 'llps-core' );
				}
				$d['description'] = sanitize_textarea_field( mb_substr( $raw, 0, 1500 ) );
				return true;
			case 'timeframe':
				$d['timeframe'] = sanitize_text_field( mb_substr( $raw, 0, 80 ) );
				return true;
			case 'name':
				$name = preg_replace( '/^(my name is|i am|i\'m|it\'s|this is|je m\'appelle|je suis)\s+/i', '', $raw );
				$name = trim( $name, " .!" );
				if ( mb_strlen( $name ) < 2 || mb_strlen( $name ) > 60 || preg_match( '/\d{3,}|@/', $name ) ) {
					return __( 'What name should our team ask for?', 'llps-core' );
				}
				$d['name'] = sanitize_text_field( $name );
				return true;
			case 'contact':
				if ( preg_match( '/[^\s@<>]+@[^\s@<>]+\.[a-z]{2,}/i', $raw, $em ) && is_email( $em[0] ) ) {
					$d['email'] = sanitize_email( $em[0] );
				}
				$digits = preg_replace( '/\D/', '', preg_replace( '/[^\s@<>]+@[^\s@<>]+/', '', $raw ) );
				if ( strlen( $digits ) >= 10 && strlen( $digits ) <= 11 ) {
					$d['phone'] = sanitize_text_field( preg_replace( '/[^\d\-\s()+.]/', '', preg_replace( '/[^\s@<>]+@[^\s@<>]+/', '', $raw ) ) );
					$d['phone'] = trim( $d['phone'] );
				}
				if ( empty( $d['email'] ) && empty( $d['phone'] ) ) {
					return __( 'That doesn\'t look like a phone number or email. Could you check it? For example 780-555-0123 or name@example.com.', 'llps-core' );
				}
				$d['contact']        = 1;
				$d['contact_method'] = ! empty( $d['phone'] ) ? 'Phone call' : 'Email';
				return true;
			case 'confirm':
				return true;
		}
		return true;
	}

	private static function confirmed( string $message, array &$state, string $session ): array {
		$m = self::norm( $message );
		$b = &$state['book'];
		if ( preg_match( '/^(change|edit|modify|fix|update|wrong)/', $m ) ) {
			return self::reply( __( 'What would you like to change?', 'llps-core' ), array( __( 'Service', 'llps-core' ), __( 'Property', 'llps-core' ), __( 'Location', 'llps-core' ), __( 'Details', 'llps-core' ), __( 'Timing', 'llps-core' ), __( 'Name', 'llps-core' ), __( 'Contact', 'llps-core' ) ), 'choice' );
		}
		$map = array( 'service' => 'group', 'property' => 'property', 'location' => 'community', 'details' => 'details', 'timing' => 'timeframe', 'name' => 'name', 'contact' => 'contact' );
		if ( isset( $map[ $m ] ) ) {
			$b['step'] = $map[ $m ];
			$b['edit'] = true;
			return self::ask( $state, '' );
		}
		if ( ! preg_match( '/^(yes|yep|yeah|ok|okay|sure|send|confirm|go ahead|please do|oui|d\'accord)/', $m ) ) {
			return self::summary( $b['d'], __( 'Just to confirm before I send it:', 'llps-core' ) . "\n" );
		}

		$d                 = $b['d'];
		$d['consent']      = gmdate( 'c' );
		$d['chat_session'] = $session;
		$d['service']      = $d['service'] ?? '';
		if ( ! empty( $d['area_unsure'] ) ) {
			$d['description'] .= "\n\n(Location not in the listed service areas: please confirm coverage.)";
		}
		unset( $d['contact'], $d['area_unsure'] );
		$d['details'] = array( 'Booked through' => 'Website assistant' );

		$id = str_starts_with( $session, 'admin-test-' ) ? 0 : LLPS_Leads::create( $d, 'chatbot' );
		unset( $state['book'] );
		if ( ! $id && ! str_starts_with( $session, 'admin-test-' ) ) {
			return self::reply( sprintf( __( 'Sorry, something went wrong sending your request. Please call us at %s and we\'ll take care of it.', 'llps-core' ), llps_get( 'phone' ) ) );
		}
		$state['lead'] = $id;
		$out           = self::reply(
			sprintf(
				/* translators: 1: first name, 2: business short name, 3: phone */
				__( 'Thank you, %1$s! Your request has been sent to the %2$s team. They\'ll review it and contact you to confirm the details and a date. Need to talk sooner? Call %3$s.', 'llps-core' ),
				strtok( $d['name'], ' ' ),
				llps_get( 'short_name' ),
				llps_get( 'phone' )
			),
			array( __( 'What services do you offer?', 'llps-core' ) )
		);
		$out['lead']    = true;
		$out['lead_id'] = $id;
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Everyday intents for the no-key mode                                */
	/* ------------------------------------------------------------------ */

	public static function intents( string $message ): ?array {
		$m      = self::norm( $message );
		$phone  = llps_get( 'phone' );
		$email  = llps_get( 'email_public' );
		$short  = llps_get( 'short_name' );
		$quote  = home_url( '/contact/#quote' );

		if ( preg_match( '/^(hi|hello|hey|hiya|howdy|yo|good (morning|afternoon|evening|day)|greetings|bonjour|salut|allo|hola)( there| llps| team)?[\s!.,?]*(how are you[\s!.,?]*)?$/', $m ) ) {
			return self::reply( sprintf( __( 'Hi there! I\'m the %s assistant. I can answer questions about our services, service areas and how to reach us, or help you book a service. What can I do for you?', 'llps-core' ), $short ), self::menu_chips() );
		}
		if ( preg_match( '/^(how are you|how\'s it going|what\'s up)/', $m ) ) {
			return self::reply( __( 'Doing well, thanks for asking! How can I help with your property today?', 'llps-core' ), self::menu_chips() );
		}
		if ( preg_match( '/\b(thanks|thank you|thx|merci|cheers|appreciate it|much appreciated)\b/', $m ) && mb_strlen( $m ) < 60 ) {
			return self::reply( sprintf( __( 'You\'re welcome! If anything else comes up, I\'m here, or call us at %s.', 'llps-core' ), $phone ), array( __( 'Book a service', 'llps-core' ) ) );
		}
		if ( preg_match( '/^(bye|goodbye|see you|that\'s all|no thanks|nope|ok bye)\b/', $m ) ) {
			return self::reply( __( 'Thanks for stopping by. Have a great day!', 'llps-core' ) );
		}
		if ( preg_match( '/\b(free (quote|estimate)s?|(quote|estimate)s? (are |is )?free|charge for (a )?(quote|estimate))\b/', $m ) ) {
			$text = 'yes' === llps_get( 'free_quotes' )
				? sprintf( __( 'Yes, our quotes are free. Tell us about the job and the team will put one together for you. I can start a request now, or you can use the [quote form](%s) (photos welcome).', 'llps-core' ), $quote )
				: sprintf( __( 'Our team can tell you how quotes work for your job. I can start a request now, or call us at %s.', 'llps-core' ), $phone );
			return self::reply( $text, array( __( 'Book a service', 'llps-core' ) ) );
		}
		if ( preg_match( '/\b(price|pricing|cost|costs|how much|rate|rates|charge|cheap|expensive|prix|combien)\b/', $m ) ) {
			return self::reply( sprintf( __( 'Pricing depends on your property and the scope of work, so the team prepares a quote after reviewing the details. I can start a request for you now, or you can use the [quote form](%1$s) (photos welcome) or call %2$s.', 'llps-core' ), $quote, $phone ), array( __( 'Book a service', 'llps-core' ), __( 'Talk to our team', 'llps-core' ) ) );
		}
		if ( preg_match( '/\b(talk to (our|your|the|a) (team|person|human)|speak (to|with)|real person|human|someone|call (you|me)|phone number|your number|email|e-mail|contact|reach (you|someone)|get in touch|telephone|téléphone|courriel)\b/', $m ) ) {
			$alt  = llps_get( 'phone_alt' );
			$text = sprintf( __( 'You can reach the %1$s team here:', 'llps-core' ), $short ) . "\n" .
				'- ' . sprintf( __( 'Phone: %s', 'llps-core' ), $phone ) . "\n" .
				( $email ? '- ' . sprintf( __( 'Email: %s', 'llps-core' ), $email ) . "\n" : '' ) .
				( llps_get( 'email_sales' ) ? '- ' . sprintf( __( 'Landscaping & construction: %s', 'llps-core' ), llps_get( 'email_sales' ) ) . "\n" : '' ) .
				( $alt ? '- ' . sprintf( __( 'Billing & bookkeeping: %s', 'llps-core' ), $alt ) . "\n" : '' ) .
				"\n" . sprintf( __( 'Or I can take your details and have the team contact you.', 'llps-core' ) );
			return self::reply( $text, array( __( 'Book a service', 'llps-core' ) ) );
		}
		if ( preg_match( '/\b(hours|open|opening|close|closing|closed|weekend|saturday|sunday|heures)\b/', $m ) && ! preg_match( '/\b(snow|clear|plow|driveway)\b/', $m ) ) {
			$hours = llps_hours();
			$text  = $hours
				? __( 'Our business hours are:', 'llps-core' ) . "\n" . implode( "\n", array_map( static fn( $r ) => '- ' . trim( $r[0] . ' ' . $r[1] ), $hours ) )
				: __( 'We don\'t publish set office hours. You can call us, email us, or send a request here any time and the team will get back to you.', 'llps-core' );
			return self::reply( $text . "\n\n" . sprintf( __( 'Phone: %1$s · Email: %2$s', 'llps-core' ), $phone, $email ), array( __( 'Book a service', 'llps-core' ) ) );
		}
		if ( preg_match( '/\b(where are you|located|location|address|office|based|headquarter|où)\b/', $m ) ) {
			$street = trim( llps_get( 'street' ) . ' ' . llps_get( 'postal' ) );
			$text   = $street
				? sprintf( __( 'We\'re at %1$s, %2$s, %3$s.', 'llps-core' ), llps_get( 'street' ), llps_get( 'city' ), llps_get( 'region' ) )
				: sprintf( __( 'We\'re a local, family-owned company based in %1$s, %2$s.', 'llps-core' ), llps_get( 'city' ), llps_get( 'region' ) );
			return self::reply( $text . ' ' . sprintf( __( 'We serve %s.', 'llps-core' ), self::areas_text() ), array( __( 'Book a service', 'llps-core' ) ) );
		}
		// "Do you serve Beaumont?" / "Do you come to Spruce Grove?"
		if ( preg_match( '/\b(serve|service|cover|come (out )?to|work in|available in|travel to|go to|in my area|near me|desservez)\b/', $m ) || preg_match( '/\b(service areas?|areas?|communities|towns|cities)\b/', $m ) ) {
			foreach ( llps_areas() as $a ) {
				if ( false !== strpos( $m, strtolower( $a ) ) ) {
					return self::reply( sprintf( __( 'Yes, %1$s is one of our service areas. We serve %2$s.', 'llps-core' ), $a, self::areas_text() ), array( __( 'Book a service', 'llps-core' ) ) );
				}
			}
			if ( preg_match( '/\b(service areas?|where do you|areas?|communities|towns|cities|near me|in my area)\b/', $m ) || preg_match( '/\bdo you (serve|cover|come|work|go|travel)\b/', $m ) ) {
				return self::reply( sprintf( __( 'We serve %1$s. If you\'re nearby but not listed, send us a request and the team will let you know if they can help. [See service areas](%2$s)', 'llps-core' ), self::areas_text(), home_url( '/service-areas/' ) ), array( __( 'Book a service', 'llps-core' ) ) );
			}
		}
		if ( preg_match( '/\b(what (do|does|can) (you|llps|they) (do|offer)|what services|which services|your services|services (do )?you (offer|provide|have)|list of services|explore (our|your)? ?services|services$|^services|what kind of work)\b/', $m ) ) {
			return self::services_reply();
		}
		if ( preg_match( '/\b(who (are|is) (you|llps)|about (you|llps|the company|your company)|family|owner|tell me about)\b/', $m ) ) {
			$founded = llps_get( 'founded' );
			$text    = sprintf( __( '%1$s (%2$s) is a family-owned company based in %3$s, %4$s. We started with lawn care and snow removal and have grown into full landscaping, hardscaping, concrete and carpentry for homes, acreages and businesses.', 'llps-core' ), llps_get( 'business_name' ), $short, llps_get( 'city' ), llps_get( 'region' ) );
			if ( $founded ) {
				$text .= ' ' . sprintf( __( 'We\'ve been in business since %s.', 'llps-core' ), $founded );
			}
			return self::reply( $text . ' ' . sprintf( __( '[More about us](%s)', 'llps-core' ), home_url( '/about/' ) ), array( __( 'What services do you offer?', 'llps-core' ), __( 'Book a service', 'llps-core' ) ) );
		}
		if ( preg_match( '/\b(guarantee|guaranteed|guarantie|24 ?(h|hr|hour)s?)\b/', $m ) ) {
			$snow = get_page_by_path( 'snow-removal', OBJECT, 'llps_service' );
			return self::reply(
				__( 'Our residential snow removal guarantee: we clear your driveway and sidewalks within 24 hours of a completed snowfall, or your next clearing is free.', 'llps-core' ) . ( $snow ? ' ' . sprintf( __( '[Snow removal details](%s)', 'llps-core' ), get_permalink( $snow ) ) : '' ),
				array( __( 'Book snow removal', 'llps-core' ), __( 'Talk to our team', 'llps-core' ) )
			);
		}
		if ( preg_match( '/\b(insur|wcb|bonded|liabilit)/', $m ) ) {
			return self::reply( sprintf( __( 'I don\'t have those details on hand. Our team can confirm insurance and WCB coverage for your job: call %s.', 'llps-core' ), $phone ), array( __( 'Talk to our team', 'llps-core' ) ) );
		}
		return null;
	}

	public static function services_reply(): array {
		$by = array();
		foreach ( get_posts( array( 'post_type' => 'llps_service', 'post_status' => 'publish', 'numberposts' => 30, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $s ) {
			$terms = get_the_terms( $s, 'llps_service_cat' );
			$cat   = ( $terms && ! is_wp_error( $terms ) ) ? html_entity_decode( $terms[0]->name, ENT_QUOTES ) : __( 'Other', 'llps-core' );
			$by[ $cat ][] = '[' . html_entity_decode( $s->post_title, ENT_QUOTES ) . '](' . get_permalink( $s ) . ')';
		}
		$lines = array();
		foreach ( $by as $cat => $items ) {
			$lines[] = '- **' . $cat . ':** ' . implode( ', ', $items );
		}
		return self::reply(
			sprintf( __( '%s offers year-round property services:', 'llps-core' ), llps_get( 'short_name' ) ) . "\n" . implode( "\n", $lines ) . "\n\n" . sprintf( __( 'We serve %s. Want me to set up a request?', 'llps-core' ), self::areas_text() ),
			array( __( 'Book a service', 'llps-core' ), __( 'Snow removal', 'llps-core' ), __( 'Lawn care', 'llps-core' ) )
		);
	}

	/** Short service-name messages ("snow removal", "lawn care") get a tidy summary of that category. */
	public static function service_group_reply( string $group ): ?array {
		$cats = array( 'lawn' => 'lawn-property', 'snow' => 'snow-ice', 'landscaping' => 'landscaping', 'construction' => 'construction', 'earthwork' => 'construction' );
		if ( empty( $cats[ $group ] ) ) {
			return null;
		}
		$posts = get_posts( array( 'post_type' => 'llps_service', 'post_status' => 'publish', 'numberposts' => 6, 'orderby' => 'menu_order', 'order' => 'ASC', 'tax_query' => array( array( 'taxonomy' => 'llps_service_cat', 'field' => 'slug', 'terms' => $cats[ $group ] ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $posts ) {
			return null;
		}
		$lines = array();
		foreach ( $posts as $p ) {
			$ex      = wp_trim_words( wp_strip_all_tags( $p->post_excerpt ?: $p->post_content ), 22, '…' );
			$lines[] = '- [' . html_entity_decode( $p->post_title, ENT_QUOTES ) . '](' . get_permalink( $p ) . '): ' . $ex;
		}
		$label = llps_service_groups()[ $group ]['label'];
		$text  = sprintf( __( 'Here\'s what we offer for %s:', 'llps-core' ), strtolower( $label ) ) . "\n" . implode( "\n", $lines );
		if ( 'snow' === $group ) {
			$text .= "\n\n" . __( 'Residential clearing comes with our guarantee: within 24 hours of a completed snowfall, or your next clearing is free.', 'llps-core' );
		}
		/* translators: %s: service group */
		return self::reply( $text, array( sprintf( __( 'Book %s', 'llps-core' ), strtolower( $label ) ), __( 'Talk to our team', 'llps-core' ) ) );
	}

	/** Friendly fallback that offers next steps instead of a dead end. */
	public static function unknown(): array {
		return self::reply( sprintf( __( 'I\'m not sure about that one, but I can help with our services, service areas, contact details and booking. For anything else, our team is at %s.', 'llps-core' ), llps_get( 'phone' ) ), self::menu_chips() );
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	public static function menu_chips(): array {
		return array( __( 'Book a service', 'llps-core' ), __( 'What services do you offer?', 'llps-core' ), __( 'Which areas do you serve?', 'llps-core' ), __( 'Talk to our team', 'llps-core' ) );
	}

	public static function reply( string $text, array $chips = array(), string $input = '' ): array {
		$out = array( 'reply' => $text );
		if ( $chips ) {
			$out['chips'] = array_values( $chips );
		}
		if ( $input ) {
			$out['expects'] = $input;
		}
		return $out;
	}

	public static function timeframes(): array {
		return array( 'As soon as possible', 'Within a month', 'This season', 'Next season', 'Just planning' );
	}

	public static function detect_group( string $m ): string {
		$groups = llps_service_groups();
		foreach ( $groups as $k => $g ) {
			if ( self::norm( $g['label'] ) === $m ) {
				return $k;
			}
		}
		$map = array(
			'snow'         => '/\\b(snow|plow|plough|shovel\\w*|ice|icy|sanding|salting|neige|déneigement)\\b/',
			'earthwork'    => '/\\b(skid ?steer|grading|regrade|auger|trench\\w*|excavat\\w*|post holes?|piles?|lot clearing|brush|earth ?work|dirt work)\\b/',
			'construction' => '/\\b(concrete|decks?|fenc\\w*|gates?|carpent\\w*|pergola|pads?|sidewalks?|construction|béton|clôture)\\b|\\bdriveway\\b(?!.*\\b(snow|clear))/',
			'landscaping'  => '/\\b(landscap\\w*|hardscap\\w*|sod|patios?|stone\\w*|pavers?|rocks?|mulch|gardens?|trees?|shrubs?|retaining|walkways?|lighting|water features?|aménagement)\\b/',
			'lawn'         => '/\\b(lawns?|mow\\w*|grass|weeds?|fertili\\w*|aerat\\w*|overseed\\w*|clean ?-?ups?|yard|gazon|pelouse|tonte)\\b/',
			'other'        => '/\\b(consult\\w*|something else|not sure|other|unsure)\\b/',
		);
		foreach ( $map as $k => $re ) {
			if ( isset( $groups[ $k ] ) && preg_match( $re . 'u', $m ) ) {
				return $k;
			}
		}
		return '';
	}

	public static function detect_service( string $m, string $group ): string {
		$hints = array(
			'Residential snow removal' => '/driveway|residential|home|house/',
			'Commercial snow removal'  => '/commercial|parking|lot|business/',
			'Lawn mowing'              => '/mow|mowing|cut/',
			'Spring or fall clean-up'  => '/clean ?-?up|spring|fall|leaves/',
			'Weed control & fertilizer' => '/weed|fertili/',
			'Sod installation'         => '/sod/',
			'Stone patio / walkway'    => '/patio|walkway|paver/',
			'Deck'                     => '/deck/',
			'Fence or gate'            => '/fence|gate/',
			'Concrete driveway / sidewalk' => '/concrete (driveway|sidewalk)|sidewalk/',
			'Grading'                  => '/grading|grade/',
		);
		$allowed = llps_service_groups()[ $group ]['services'] ?? array();
		foreach ( $hints as $service => $re ) {
			if ( in_array( $service, $allowed, true ) && preg_match( $re, $m ) ) {
				return $service;
			}
		}
		return '';
	}

	public static function areas_text(): string {
		$a = llps_areas();
		if ( count( $a ) < 2 ) {
			return implode( '', $a );
		}
		$last = array_pop( $a );
		return implode( ', ', $a ) . ' ' . __( 'and', 'llps-core' ) . ' ' . $last;
	}

	public static function norm( string $s ): string {
		$s = mb_strtolower( trim( wp_strip_all_tags( $s ) ) );
		$s = str_replace( array( '’', '‘' ), "'", $s );
		return preg_replace( '/\s+/', ' ', $s );
	}
}
