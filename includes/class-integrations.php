<?php
/**
 * Integrations: extra stylesheets for third-party plugins we have looked at and support.
 *
 * @package Dark_Admin_Mode
 */

namespace BinaryTemplar\DarkAdminMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each supported plugin gets its own stylesheet, `assets/css/integrations/{slug}.css`, loaded only
 * for users on our scheme, only while that plugin is active, and only if the user hasn't turned
 * it off on their profile. Plugins not listed here are never styled beyond what core markup gives them.
 */
final class Integrations {

	/**
	 * User meta listing the integration slugs this user turned off. Absent means all on.
	 */
	const DISABLED_META = '_dark_admin_mode_disabled_integrations';

	/**
	 * Profile form field name.
	 */
	const FIELD = 'dark_admin_mode_integrations';

	/**
	 * Hooks the stylesheets and the profile option into WordPress.
	 */
	public static function register() {
		// Late, so each stylesheet prints after the plugin's own and wins ties.
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ), 100 );
		add_action( 'personal_options', array( self::class, 'profile_field' ) );
		add_action( 'personal_options_update', array( self::class, 'save_profile_field' ) );
		add_action( 'edit_user_profile_update', array( self::class, 'save_profile_field' ) );
	}

	/**
	 * Supported plugins that are active on this site, as slug => name.
	 *
	 * @return array<string, string>
	 */
	public static function available() {
		$integrations = array();

		// Lite or Premium: Premium shows its own notices even while Lite is missing.
		if ( function_exists( 'load_formidable_forms' ) || function_exists( 'load_formidable_pro' ) ) {
			$integrations['formidable'] = 'Formidable Forms';
		}

		// Free or PRO: both define the ACF class.
		if ( class_exists( 'ACF' ) ) {
			$integrations['advanced-custom-fields'] = 'Advanced Custom Fields';
		}

		if ( defined( 'WPSEO_VERSION' ) ) {
			$integrations['wordpress-seo'] = 'Yoast SEO';
		}

		if ( class_exists( 'Disable_Comments' ) ) {
			$integrations['disable-comments'] = 'Disable Comments';
		}

		if ( defined( 'NFW_ENGINE_VERSION' ) ) {
			$integrations['ninjafirewall'] = 'NinjaFirewall (WP Edition)';
		}

		if ( defined( 'NSCAN_VERSION' ) ) {
			$integrations['ninjascanner'] = 'NinjaScanner';
		}

		if ( defined( 'WORDFENCE_VERSION' ) ) {
			$integrations['wordfence'] = 'Wordfence Security';
		}

		/**
		 * Filters the plugin integrations Dark Admin Mode loads. Remove a slug to turn that
		 * integration off for every user on the site.
		 *
		 * @param array<string, string> $integrations Active supported plugins, as slug => name.
		 */
		// Prefixed with the plugin slug. Plugin Check infers prefixes only from global declarations, and all code here is namespaced.
		$integrations = apply_filters( 'dark_admin_mode_integrations', $integrations ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		// Only slugs we ship a stylesheet for.
		return array_filter(
			(array) $integrations,
			static function ( $slug ) {
				return is_string( $slug ) && is_readable( self::stylesheet_path( $slug ) );
			},
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Loads each enabled integration's stylesheet for users on our scheme.
	 */
	public static function enqueue() {
		if ( Color_Scheme::KEY !== get_user_option( 'admin_color' ) ) {
			return;
		}

		$disabled = self::disabled_for( get_current_user_id() );

		foreach ( array_keys( self::available() ) as $slug ) {
			if ( in_array( $slug, $disabled, true ) ) {
				continue;
			}

			wp_enqueue_style(
				'dark-admin-mode-' . $slug,
				plugins_url( 'assets/css/integrations/' . $slug . '.css', PLUGIN_FILE ),
				array(),
				VERSION
			);
		}
	}

	/**
	 * Adds a row to Personal Options on the profile screen, below the color scheme picker.
	 *
	 * @param \WP_User $user User being edited.
	 */
	public static function profile_field( $user ) {
		$integrations = self::available();
		if ( ! $integrations ) {
			return;
		}

		$disabled = self::disabled_for( $user->ID );
		?>
		<tr class="dark-admin-mode-integrations-wrap">
			<th scope="row"><?php esc_html_e( 'Dark Admin Mode plugin styles', 'dark-admin-mode' ); ?></th>
			<td>
				<fieldset>
					<legend class="screen-reader-text"><span><?php esc_html_e( 'Dark Admin Mode plugin styles', 'dark-admin-mode' ); ?></span></legend>
					<input type="hidden" name="<?php echo esc_attr( self::FIELD ); ?>[]" value="" />
					<?php foreach ( $integrations as $slug => $name ) : ?>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( ! in_array( $slug, $disabled, true ) ); ?> />
							<?php echo esc_html( $name ); ?>
						</label><br />
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'With the Dark Admin Mode color scheme, also darken these plugins’ own screens.', 'dark-admin-mode' ); ?></p>
				</fieldset>
			</td>
		</tr>
		<?php
	}

	/**
	 * Saves the profile option. Stores only what is unchecked, so integrations added later start on.
	 *
	 * @param int $user_id User being saved.
	 */
	public static function save_profile_field( $user_id ) {
		// The hidden field marks that our row was on the form; without it, change nothing.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- core verified the profile nonce before these hooks.
		if ( ! isset( $_POST[ self::FIELD ] ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- as above.
		$checked  = array_map( 'sanitize_key', (array) wp_unslash( $_POST[ self::FIELD ] ) );
		$disabled = array_values( array_diff( array_keys( self::available() ), $checked ) );

		// Keep choices for plugins that are inactive right now.
		$kept     = array_diff( self::disabled_for( $user_id ), array_keys( self::available() ) );
		$disabled = array_values( array_unique( array_merge( $kept, $disabled ) ) );

		if ( $disabled ) {
			update_user_meta( $user_id, self::DISABLED_META, $disabled );
		} else {
			delete_user_meta( $user_id, self::DISABLED_META );
		}
	}

	/**
	 * Integration slugs a user turned off.
	 *
	 * @param int $user_id User ID.
	 * @return string[]
	 */
	private static function disabled_for( $user_id ) {
		return array_filter(
			(array) get_user_meta( $user_id, self::DISABLED_META, true ),
			static function ( $slug ) {
				return is_string( $slug ) && '' !== $slug;
			}
		);
	}

	/**
	 * Path to an integration's stylesheet.
	 *
	 * @param string $slug Integration slug.
	 * @return string
	 */
	private static function stylesheet_path( $slug ) {
		return dirname( PLUGIN_FILE ) . '/assets/css/integrations/' . sanitize_file_name( $slug ) . '.css';
	}
}
