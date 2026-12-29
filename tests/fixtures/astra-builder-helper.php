<?php
/**
 * Astra's header/footer builder switch, driven by a global. Reset
 * $GLOBALS['_astra_builder_on'] in setUp(): the class stays loaded for the
 * whole PHPUnit process.
 */
if ( ! class_exists( 'Astra_Builder_Helper', false ) ) {
	class Astra_Builder_Helper {
		public static function is_header_footer_builder_active() {
			return ! empty( $GLOBALS['_astra_builder_on'] );
		}
	}
}
