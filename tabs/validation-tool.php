<?php
/**
 * HrefMaster – Validation Tool Tab
 *
 * @package HrefMaster
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$stored_log = get_transient( 'hrefmaster_validation_log' );
?>

<!-- ── Single URL Validation ─────────────────────────────────────── -->

<div class="hrefmaster-card">
    <h2><?php esc_html_e( 'Single URL Validation', 'hrefmaster' ); ?></h2>
    <p class="hrefmaster-description"><?php esc_html_e( 'Enter a URL to inspect its hreflang implementation. Checks for: valid language codes, x-default presence and reachability, self-referencing tag, duplicates, canonical conflicts, and HTTP redirects.', 'hrefmaster' ); ?></p>

    <div class="hrefmaster-validator-form">
        <input type="url" id="hrefmaster-validate-url" class="hrefmaster-input hrefmaster-input--wide" placeholder="https://example.com/page" />
        <button type="button" class="button hrefmaster-btn hrefmaster-btn--primary" id="hrefmaster-validate-btn">
            <span class="dashicons dashicons-yes-alt"></span>
            <?php esc_html_e( 'Validate', 'hrefmaster' ); ?>
        </button>
    </div>

    <div id="hrefmaster-validate-results" style="display:none;">
        <div id="hrefmaster-validate-status" class="hrefmaster-status-bar"></div>
        <table class="hrefmaster-table" id="hrefmaster-validate-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Language', 'hrefmaster' ); ?></th>
                    <th><?php esc_html_e( 'URL', 'hrefmaster' ); ?></th>
                    <th><?php esc_html_e( 'Code valid?', 'hrefmaster' ); ?></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <div id="hrefmaster-validate-warnings" class="hrefmaster-warnings"></div>
    </div>
</div>

<!-- ── Duplicate URL Detection ───────────────────────────────────── -->

<div class="hrefmaster-card">
    <h2><?php esc_html_e( 'Duplicate URL Detection', 'hrefmaster' ); ?></h2>
    <p class="hrefmaster-description">
        <?php esc_html_e( 'Scan all your hreflang data for alternate URLs that are claimed by more than one post or page. When two posts point Google at the same alternate URL for the same language, it creates contradictory signals that Google cannot resolve.', 'hrefmaster' ); ?>
    </p>

    <button type="button" class="button hrefmaster-btn hrefmaster-btn--primary" id="hrefmaster-duplicate-check-btn">
        <span class="dashicons dashicons-search"></span>
        <?php esc_html_e( 'Check for Duplicate URLs', 'hrefmaster' ); ?>
    </button>

    <div id="hrefmaster-duplicate-results" style="display:none; margin-top:16px;"></div>
</div>

<!-- ── Bulk Validation ───────────────────────────────────────────── -->

<div class="hrefmaster-card">
    <h2><?php esc_html_e( 'Bulk Validation', 'hrefmaster' ); ?></h2>
    <p class="hrefmaster-description"><?php esc_html_e( 'Scan all your content with hreflang tags and check for common issues. Results are saved automatically and persist until you run again or clear the log.', 'hrefmaster' ); ?></p>

    <div class="hrefmaster-bv-controls">
        <button type="button" class="button hrefmaster-btn hrefmaster-btn--primary" id="hrefmaster-bulk-validate-btn">
            <span class="dashicons dashicons-search"></span>
            <?php esc_html_e( 'Run Bulk Validation', 'hrefmaster' ); ?>
        </button>
        <label class="hrefmaster-checkbox-inline">
            <input type="checkbox" id="hrefmaster-bv-reciprocal" />
            <?php esc_html_e( 'Check reciprocal links (slower)', 'hrefmaster' ); ?>
        </label>
    </div>

    <div id="hrefmaster-bulk-validate-progress" style="display:none;">
        <div class="hrefmaster-progress">
            <div class="hrefmaster-progress__bar" id="hrefmaster-bv-progress-bar"></div>
        </div>
        <p id="hrefmaster-bv-progress-text"></p>
    </div>

    <!-- Persistent log rendered by PHP on page load -->
    <?php if ( $stored_log && is_array( $stored_log ) ) :
        $log_time    = isset( $stored_log['timestamp'] ) ? (int) $stored_log['timestamp'] : 0;
        $log_total   = isset( $stored_log['total'] )     ? (int) $stored_log['total']     : 0;
        $log_results = isset( $stored_log['results'] )   ? $stored_log['results']         : array();
    ?>
    <div id="hrefmaster-stored-log" class="hrefmaster-log-panel">
        <div class="hrefmaster-log-header">
            <span class="hrefmaster-log-meta">
                <?php
                printf(
                    /* translators: 1: human-readable time diff, 2: item count */
                    esc_html__( 'Last run: %1$s ago — %2$d item(s) scanned', 'hrefmaster' ),
                    esc_html( human_time_diff( $log_time ) ),
                    intval( $log_total )
                );
                ?>
            </span>
            <button type="button" class="button hrefmaster-btn hrefmaster-btn--danger" id="hrefmaster-clear-log">
                <span class="dashicons dashicons-trash"></span>
                <?php esc_html_e( 'Clear Log', 'hrefmaster' ); ?>
            </button>
        </div>

        <?php if ( ! empty( $log_results ) ) : ?>
        <table class="hrefmaster-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Page', 'hrefmaster' ); ?></th>
                    <th><?php esc_html_e( 'Tags', 'hrefmaster' ); ?></th>
                    <th><?php esc_html_e( 'Issues', 'hrefmaster' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $log_results as $row ) : ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html( $row['title'] ); ?></strong>
                        <?php if ( ! empty( $row['url'] ) ) : ?>
                        <div class="hrefmaster-row-meta">
                            <a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $row['url'] ); ?></a>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo intval( $row['tag_count'] ); ?></td>
                    <td class="hrefmaster-bv-issues">
                        <?php if ( empty( $row['issues'] ) ) : ?>
                            <span class="hrefmaster-bv-ok">&#10003; <?php esc_html_e( 'OK', 'hrefmaster' ); ?></span>
                        <?php else : ?>
                            <?php foreach ( $row['issues'] as $issue ) : ?>
                            <div class="hrefmaster-bv-issue">&#9888; <?php echo esc_html( $issue ); ?></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php else : ?>
    <p id="hrefmaster-no-log" class="hrefmaster-description" style="margin-top:12px; font-style:italic;">
        <?php esc_html_e( 'No validation log yet — run Bulk Validation to generate one.', 'hrefmaster' ); ?>
    </p>
    <?php endif; ?>

    <!-- Live results table (populated by JS after each run, replaces the stored log display) -->
    <div id="hrefmaster-bulk-validate-results" style="display:none; margin-top:16px;">
        <table class="hrefmaster-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Page', 'hrefmaster' ); ?></th>
                    <th><?php esc_html_e( 'Tags', 'hrefmaster' ); ?></th>
                    <th><?php esc_html_e( 'Issues', 'hrefmaster' ); ?></th>
                </tr>
            </thead>
            <tbody id="hrefmaster-bv-results-body"></tbody>
        </table>
    </div>
</div>
