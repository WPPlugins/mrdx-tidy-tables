<?php
/**
 * Plugin Name: Tidy Tables by MRDX
 * Description: Shows how much dead weight your database is carrying - orphaned post meta, expired transients and post revisions - and deletes what you tick, after showing you the count.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: MRDX
 * Author URI: https://thesafenetguide.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mrdx-tidy-tables
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Tools page.
 */
function sdbc_admin_menu(): void {
	add_management_page(
		__( 'Tidy Tables by MRDX', 'mrdx-tidy-tables' ),
		__( 'Tidy Tables by MRDX', 'mrdx-tidy-tables' ),
		'manage_options',
		'sdbc-cleanup',
		'sdbc_render_page'
	);
}
add_action( 'admin_menu', 'sdbc_admin_menu' );

/**
 * Count the rows each cleanup target would remove.
 *
 * @return array<string,int>
 */
function sdbc_counts(): array {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's job is to count and delete rows, so it queries the tables directly and caches nothing.
	$orphan_meta = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->postmeta} pm
		 LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE p.ID IS NULL"
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's job is to count and delete rows, so it queries the tables directly and caches nothing.
	$expired = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->options}
			 WHERE option_name LIKE %s AND option_value < %d",
			$wpdb->esc_like( '_transient_timeout_' ) . '%',
			time()
		)
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's job is to count and delete rows, so it queries the tables directly and caches nothing.
	$revisions = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'"
	);

	return array(
		'orphan_meta' => $orphan_meta,
		'expired'     => $expired,
		'revisions'   => $revisions,
	);
}

/**
 * Delete the selected targets. Only runs for a user who may manage options,
 * and only with a valid nonce.
 *
 * @param string[] $targets Which targets to clear.
 * @return array<string,int> Rows removed per target.
 */
function sdbc_clean( array $targets ): array {
	global $wpdb;
	$removed = array(
		'orphan_meta' => 0,
		'expired'     => 0,
		'revisions'   => 0,
	);

	if ( in_array( 'orphan_meta', $targets, true ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's job is to count and delete rows, so it queries the tables directly and caches nothing.
		$removed['orphan_meta'] = (int) $wpdb->query(
			"DELETE pm FROM {$wpdb->postmeta} pm
			 LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE p.ID IS NULL"
		);
	}

	if ( in_array( 'expired', $targets, true ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's job is to count and delete rows, so it queries the tables directly and caches nothing.
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options}
				 WHERE option_name LIKE %s AND option_value < %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				time()
			)
		);
		foreach ( $names as $name ) {
			$key = str_replace( '_transient_timeout_', '', $name );
			delete_transient( $key );
			++$removed['expired'];
		}
	}

	if ( in_array( 'revisions', $targets, true ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's job is to count and delete rows, so it queries the tables directly and caches nothing.
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'revision'" );
		foreach ( $ids as $id ) {
			wp_delete_post_revision( (int) $id );
			++$removed['revisions'];
		}
	}

	return $removed;
}

/**
 * Render the Tools page.
 */
function sdbc_render_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'mrdx-tidy-tables' ) );
	}

	$notice = '';

	if ( isset( $_POST['sdbc_action'] ) && 'clean' === $_POST['sdbc_action'] ) {
		check_admin_referer( 'sdbc_clean', 'sdbc_nonce' );

		$targets = array();
		foreach ( array( 'orphan_meta', 'expired', 'revisions' ) as $key ) {
			if ( isset( $_POST[ 'sdbc_' . $key ] ) ) {
				$targets[] = $key;
			}
		}

		if ( empty( $targets ) ) {
			$notice = __( 'Nothing was ticked, so nothing was deleted.', 'mrdx-tidy-tables' );
		} else {
			$removed = sdbc_clean( $targets );
			$notice  = sprintf(
				/* translators: 1: orphaned meta rows, 2: expired transients, 3: revisions */
				__( 'Deleted %1$d orphaned meta rows, %2$d expired transients and %3$d revisions.', 'mrdx-tidy-tables' ),
				$removed['orphan_meta'],
				$removed['expired'],
				$removed['revisions']
			);
		}
	}

	$counts = sdbc_counts();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Tidy Tables by MRDX', 'mrdx-tidy-tables' ); ?></h1>

		<?php if ( $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'These rows are safe to remove on almost every site. Take a database backup first if you are not sure - there is no undo.', 'mrdx-tidy-tables' ); ?></p>

		<form method="post">
			<?php wp_nonce_field( 'sdbc_clean', 'sdbc_nonce' ); ?>
			<input type="hidden" name="sdbc_action" value="clean">
			<table class="widefat striped" style="max-width:760px">
				<thead>
					<tr>
						<th style="width:2em"></th>
						<th><?php esc_html_e( 'What', 'mrdx-tidy-tables' ); ?></th>
						<th style="width:8em"><?php esc_html_e( 'Rows now', 'mrdx-tidy-tables' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="checkbox" id="sdbc_orphan_meta" name="sdbc_orphan_meta" value="1" checked></td>
						<td>
							<label for="sdbc_orphan_meta"><strong><?php esc_html_e( 'Orphaned post meta', 'mrdx-tidy-tables' ); ?></strong></label>
							<p class="description"><?php esc_html_e( 'Rows in the post meta table whose post no longer exists. Left behind by deleted posts and by plugins that remove posts without their meta.', 'mrdx-tidy-tables' ); ?></p>
						</td>
						<td><?php echo esc_html( number_format_i18n( $counts['orphan_meta'] ) ); ?></td>
					</tr>
					<tr>
						<td><input type="checkbox" id="sdbc_expired" name="sdbc_expired" value="1" checked></td>
						<td>
							<label for="sdbc_expired"><strong><?php esc_html_e( 'Expired transients', 'mrdx-tidy-tables' ); ?></strong></label>
							<p class="description"><?php esc_html_e( 'Cached values whose expiry time has passed. WordPress clears them when it happens to read them, which on a busy options table can be never.', 'mrdx-tidy-tables' ); ?></p>
						</td>
						<td><?php echo esc_html( number_format_i18n( $counts['expired'] ) ); ?></td>
					</tr>
					<tr>
						<td><input type="checkbox" id="sdbc_revisions" name="sdbc_revisions" value="1"></td>
						<td>
							<label for="sdbc_revisions"><strong><?php esc_html_e( 'Post revisions', 'mrdx-tidy-tables' ); ?></strong></label>
							<p class="description"><?php esc_html_e( 'Every saved version of every post. Useful while writing, dead weight a year later. This deletes all of them, so tick it only if you do not want them back.', 'mrdx-tidy-tables' ); ?></p>
						</td>
						<td><?php echo esc_html( number_format_i18n( $counts['revisions'] ) ); ?></td>
					</tr>
				</tbody>
			</table>
			<?php submit_button( __( 'Delete the ticked rows', 'mrdx-tidy-tables' ), 'primary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
