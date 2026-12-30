<?php
$c = get_option( 'aio_wp_security_configs' );
echo "staging-guard=", file_exists( WPMU_PLUGIN_DIR . '/staging-guard.php' ) ? 'yes' : 'no', " is_staging=", function_exists( 'lae_is_staging' ) && lae_is_staging() ? 'yes' : 'no', "\n";
echo "login_captcha(effective)=", var_export( $c['aiowps_enable_login_captcha'] ?? null, true ), " default=", $c['aiowps_default_captcha'] ?? '', "\n";
