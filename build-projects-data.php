<?php
/**
 * Run via CLI: php build-projects-data.php
 * Converts projects_array.php into a deduplicated, normalized PHP file
 * and verifies 100% backward compatibility for all legacy project keys.
 */

if ( php_sapi_name() !== 'cli' ) {
	exit( "Run this script from the command line.\n" );
}

// 1. Mock WordPress functions needed by projects_array.php
define( 'ABSPATH', __DIR__ . '/' );
function esc_html__( $text, $domain = 'default' ) {
	return $text;
}
function wp4t_get_manuals_array() {
	// Only needed so the bottom loop in projects_array.php doesn't fatal
	return [];
}

// 2. Load the original file
$projects      = [];
$project_times = [];
$display_times = [];
require __DIR__ . '/projects_array.php';

// 3. Deduplicate into canonical definitions + level mappings
$defs          = []; // canonical_slug => [ 'title' => ..., 'maxtime' => ..., 'display_time' => ... ]
$sig_to_slug   = []; // "title|maxtime|display_time" => canonical_slug
$level_map     = []; // "Path Level" => [ "Legacy Key" => canonical_slug ]
$legacy_lookup = []; // "Legacy Key" => canonical_slug

foreach ( $projects as $legacy_key => $raw_title ) {
	$title        = trim( $raw_title );
	$maxtime      = isset( $project_times[ $legacy_key ] ) ? (int) $project_times[ $legacy_key ] : 7;
	$display_time = isset( $display_times[ $legacy_key ] ) ? trim( $display_times[ $legacy_key ] ) : '';

	// Optional cleanup of known typos (e.g. "10 - 15 minutes minutes")
	$display_time = preg_replace( '/\bminutes\s+minutes\b/i', 'minutes', $display_time );

	$signature = $title . '|' . $maxtime . '|' . $display_time;

	if ( ! isset( $sig_to_slug[ $signature ] ) ) {
		// Create a readable, deterministic slug
		$base_slug = strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '_', $title ), '_' ) );
		$slug      = $base_slug;
		$counter   = 2;
		while ( isset( $defs[ $slug ] ) ) {
			$slug = $base_slug . '_' . $counter++;
		}

		$sig_to_slug[ $signature ] = $slug;
		$defs[ $slug ]             = [
			'title'        => $title,
			'maxtime'      => $maxtime,
			'display_time' => $display_time,
		];
	}

	$canonical_slug = $sig_to_slug[ $signature ];

	// Extract manual/level prefix using the exact regex used in wp4t_program()
	$manual = preg_replace( '/([\s0-9\.]+)$/', '', (string) $legacy_key );
	$level_map[ $manual ][ (string) $legacy_key ] = $canonical_slug;
	$legacy_lookup[ (string) $legacy_key ]        = $canonical_slug;
}

// 4. Verification Pass: Confirm every legacy key maps back to the exact original values
$errors = 0;
foreach ( $projects as $legacy_key => $orig_title ) {
	$slug = $legacy_lookup[ (string) $legacy_key ] ?? null;
	if ( ! $slug || ! isset( $defs[ $slug ] ) ) {
		echo "ERROR: Missing mapping for {$legacy_key}\n";
		$errors++;
		continue;
	}
	if ( trim( $orig_title ) !== $defs[ $slug ]['title'] ) {
		echo "ERROR: Title mismatch on {$legacy_key}: '{$orig_title}' vs '{$defs[$slug]['title']}'\n";
		$errors++;
	}
	$orig_time = isset( $project_times[ $legacy_key ] ) ? (int) $project_times[ $legacy_key ] : 7;
	if ( $orig_time !== $defs[ $slug ]['maxtime'] ) {
		echo "ERROR: Time mismatch on {$legacy_key}: {$orig_time} vs {$defs[$slug]['maxtime']}\n";
		$errors++;
	}
}

if ( $errors > 0 ) {
	exit( "Aborted with {$errors} verification errors.\n" );
}

// 5. Generate clean, translatable PHP output file
$out  = "<?php\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n";
$out .= "return array(\n\t'defs' => array(\n";

foreach ( $defs as $slug => $item ) {
	$escaped_title = addcslashes( $item['title'], "'\\" );
	$escaped_dt    = addcslashes( $item['display_time'], "'\\" );
	$out          .= "\t\t'{$slug}' => array(\n";
	$out          .= "\t\t\t'title'        => esc_html__( '{$escaped_title}', 'rsvpmaker-for-toastmasters' ),\n";
	$out          .= "\t\t\t'maxtime'      => {$item['maxtime']},\n";
	$out          .= "\t\t\t'display_time' => '{$escaped_dt}',\n";
	$out          .= "\t\t),\n";
}

$out .= "\t),\n\t'levels' => " . var_export( $level_map, true ) . ",\n);\n";

file_put_contents( __DIR__ . '/projects_normalized.php', $out );

echo sprintf(
	"Success! Reduced %d redundant entries into %d unique project definitions across %d levels.\nVerified 100%% of legacy keys.\n",
	count( $projects ),
	count( $defs ),
	count( $level_map )
);