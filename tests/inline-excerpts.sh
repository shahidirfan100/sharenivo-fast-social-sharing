#!/usr/bin/env bash
set -euo pipefail

wp option update permalink_structure ''
wp option patch update sharenivo_settings locations inline enabled true --format=json
wp option patch update sharenivo_settings locations inline position both
wp option patch update sharenivo_settings social_meta enabled true --format=json

auto=$(wp post create --post_title='Automatic excerpt' --post_status=publish \
  --post_content='Automatic content remains visible.' --porcelain)
manual=$(wp post create --post_title='Manual excerpt' --post_status=publish \
  --post_content='Manual content remains visible.' --post_excerpt='Manual excerpt remains selected.' --porcelain)
override=$(wp post create --post_title='Sharing override' --post_status=publish \
  --post_content='Custom sharing content remains visible.' --porcelain)
wp post meta update "$override" _sharenivo_share_meta \
  '{"description":"Custom sharing description remains selected."}' --format=json

scratch=$(mktemp -d)
php -S 127.0.0.1:8080 > "$scratch/php.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true; rm -rf "$scratch"' EXIT
curl --retry 10 --retry-connrefused --retry-delay 1 --max-time 15 -fsS \
  http://127.0.0.1:8080/wp-login.php -o /dev/null

check_post() {
  local id=$1 content=$2 description=$3
  local html="$scratch/post.html"
  curl --max-time 15 -fsS "http://127.0.0.1:8080/?p=$id" -o "$html"
  grep -Fq "$content" "$html"
  grep -Fq "<meta property=\"og:description\" content=\"$description\"" "$html"
  test "$(grep -o 'sharenivo-share--inline' "$html" | wc -l)" -eq 2
}

check_post "$auto" 'Automatic content remains visible.' 'Automatic content remains visible.'
check_post "$manual" 'Manual content remains visible.' 'Manual excerpt remains selected.'
check_post "$override" 'Custom sharing content remains visible.' 'Custom sharing description remains selected.'

# Exercise the upgrade on this disposable WordPress install and restore the browser fixture.
wp eval '
$expected = version_compare( get_bloginfo( "version" ), "6.3", ">=" ) ? 3 : 2;
foreach ( array( "sharenivo/share-buttons", "wssp/share-buttons", "sharenivo/follow-links", "sharenivo/share-quote" ) as $name ) {
    if ( WP_Block_Type_Registry::get_instance()->get_registered( $name )->api_version !== $expected ) {
        throw new RuntimeException( "Unexpected block API version for " . $name );
    }
}
$original = get_option( "sharenivo_settings" );
try {
    update_option( "sharenivo_settings", array( "position" => "inline_top", "networks" => array( "copy" ), "button_gap" => 12 ) );
    $settings = ShareNivo\Settings::get_settings();
    if ( "top" !== $settings["locations"]["inline"]["position"] || array( "copy" ) !== $settings["networks"] || 12 !== $settings["style"]["gap"] ) {
        throw new RuntimeException( "Legacy settings changed during migration" );
    }
    $settings["schema_version"] = 2;
    unset( $settings["social_meta"] );
    update_option( "sharenivo_settings", $settings );
    $current = ShareNivo\Settings::get_settings();
    if ( SHARENIVO_SCHEMA_VERSION !== get_option( "sharenivo_settings" )["schema_version"] || $current !== ShareNivo\Settings::get_settings() || 12 !== $current["style"]["gap"] ) {
        throw new RuntimeException( "Settings upgrade did not persist or was not idempotent" );
    }
} finally {
    update_option( "sharenivo_settings", $original, false );
}
'

# Keep third-party integration checks on the disposable browser job only.
if [[ "${GITHUB_ACTIONS:-}" == true && "$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')" == 8.4 ]]; then
  wp plugin install wordpress-seo --version=29.1 --activate
  curl -fsS --max-time 30 "http://127.0.0.1:8080/?p=$auto" -o "$scratch/seo.html"
  grep -q 'yoast-schema-graph' "$scratch/seo.html"
  test "$(grep -o 'property="og:title"' "$scratch/seo.html" | wc -l)" -eq 1
  test "$(grep -o 'sharenivo-share--inline' "$scratch/seo.html" | wc -l)" -eq 2
  wp plugin deactivate wordpress-seo
fi
