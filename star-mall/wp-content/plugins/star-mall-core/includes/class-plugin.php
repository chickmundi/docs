<?php
/**
 * Wires the modules together.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function init(): void {
		Installer::maybe_upgrade();
		Post_Types::init();
		Router::init();
		Promotions::init();
		Events::init();
		Placements::init();
		Forms::init();
		Rest::init();
		Chat::init();
		Stats::init();
		Admin::init();
		Seo::init();

		add_action( 'sm_hourly', array( __CLASS__, 'hourly' ) );
		add_action( 'sm_daily', array( __CLASS__, 'daily' ) );
		add_filter( 'upload_mimes', array( Uploads::class, 'restrict_mimes' ), 20, 2 );
	}

	/** Scheduled housekeeping: publish/expire promotions, archive past events, warn before expiry. */
	public static function hourly(): void {
		Promotions::run_schedule();
		Events::run_schedule();
	}

	public static function daily(): void {
		Promotions::send_expiry_warnings();
		Stats::prune();
		Activity_Log::prune();
	}
}
