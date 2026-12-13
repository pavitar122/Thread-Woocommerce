<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( thread_hfe_active( 'footer' ) ) { hfe_render_footer(); } elseif ( function_exists( 'thread_footer_fallback' ) ) { thread_footer_fallback(); }
wp_footer();
?>
</body></html>
