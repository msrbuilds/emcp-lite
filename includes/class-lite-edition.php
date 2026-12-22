<?php
/** WordPress.org edition catalog, matching physically removed implementations. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class EMCP_Lite_Edition {
	/** Allowed presentation markup at final output boundaries. */
	public static function allowed_html( string $context = 'content' ): array {
		$allowed = wp_kses_allowed_html( 'post' );
		$common = array( 'id' => true, 'class' => true, 'role' => true, 'aria-*' => true, 'data-*' => true );
		$allowed['form'] = $common + array( 'action' => true, 'method' => true );
		$allowed['input'] = $common + array( 'type' => true, 'name' => true, 'value' => true, 'placeholder' => true, 'required' => true, 'checked' => true, 'disabled' => true, 'autocomplete' => true );
		$allowed['textarea'] = $common + array( 'name' => true, 'rows' => true, 'cols' => true, 'required' => true, 'placeholder' => true );
		$allowed['select'] = $common + array( 'name' => true, 'required' => true, 'multiple' => true, 'disabled' => true );
		$allowed['option'] = array( 'value' => true, 'selected' => true, 'disabled' => true );
		$allowed['button'] = $common + array( 'type' => true, 'name' => true, 'value' => true, 'disabled' => true );
		$allowed['svg'] = $common + array( 'xmlns' => true, 'viewbox' => true, 'width' => true, 'height' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'focusable' => true );
		$allowed['path'] = array( 'd' => true, 'fill' => true, 'fill-rule' => true, 'clip-rule' => true, 'stroke' => true );
		foreach ( array( 'circle' => array( 'cx', 'cy', 'r' ), 'rect' => array( 'x', 'y', 'width', 'height', 'rx', 'ry' ), 'line' => array( 'x1', 'x2', 'y1', 'y2' ), 'polyline' => array( 'points' ), 'polygon' => array( 'points' ), 'g' => array( 'transform' ) ) as $tag => $attributes ) {
			$allowed[ $tag ] = array_fill_keys( array_merge( $attributes, array( 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin' ) ), true );
		}
		$allowed['label'] = $common + array( 'for' => true );
		$allowed['input'] += array( 'min' => true, 'max' => true, 'step' => true, 'minlength' => true, 'maxlength' => true );
		$allowed['iframe'] = $common + array( 'src' => true, 'title' => true, 'width' => true, 'height' => true, 'loading' => true, 'allow' => true, 'allowfullscreen' => true, 'frameborder' => true );
		if ( 'document' === $context ) {
			$allowed['html'] = array( 'lang' => true );
			$allowed['head'] = array();
			$allowed['body'] = $common;
			$allowed['title'] = array();
			$allowed['meta'] = array( 'charset' => true, 'name' => true, 'content' => true );
			$allowed['link'] = array( 'rel' => true, 'href' => true, 'id' => true, 'media' => true, 'type' => true );
		}
		return $allowed;
	}

	/** Generated CSS must never escape its style element. */
	public static function sanitize_stylesheet( string $css ): string {
		if ( preg_match( '/[<\x00]|expression\s*\(|@import|(?:javascript|vbscript)\s*:/i', $css ) ) {
			return '';
		}
		return wp_strip_all_tags( $css );
	}

	const CODE_POST_TYPES = array( 'custom_css', 'elementor_snippet', 'emcp_php_snippet', 'emcp_code_snippet', 'wpcode', 'wpcode_snippet' );
	const REMOVED_TOOLS = array(
		'emcp-tools/query',
		'emcp-tools/update-settings',
		'emcp-tools/add-custom-css',
		'emcp-tools/install-plugin',
		'emcp-tools/activate-plugin',
		'emcp-tools/deactivate-plugin',
		'emcp-tools/update-plugin',
		'emcp-tools/delete-plugin',
		'emcp-tools/install-theme',
		'emcp-tools/switch-theme',
		'emcp-tools/update-theme',
		'emcp-tools/delete-theme',
		'emcp-tools/create-user',
		'emcp-tools/update-user',
		'emcp-tools/theme-write',
		'emcp-tools/cloud-config-deploy',
		'emcp-tools/add-code-snippet',
		'emcp-tools/add-custom-js',
		'emcp-tools/cloud-backup',
		'emcp-tools/cloud-list',
		'emcp-tools/cloud-marketplace-install',
		'emcp-tools/cloud-marketplace-list',
		'emcp-tools/cloud-pull',
		'emcp-tools/create-php-snippet',
		'emcp-tools/create-theme-php-template',
		'emcp-tools/delete-file',
		'emcp-tools/delete-php-snippet',
		'emcp-tools/delete-rows',
		'emcp-tools/delete-theme-php-template',
		'emcp-tools/dispatch-wp-cli',
		'emcp-tools/edit-file',
		'emcp-tools/export-sandbox-artifact',
		'emcp-tools/get-php-snippet',
		'emcp-tools/get-theme-php-template',
		'emcp-tools/get-wp-cli-job',
		'emcp-tools/import-sandbox-artifact',
		'emcp-tools/insert-row',
		'emcp-tools/list-code-snippets',
		'emcp-tools/list-directory',
		'emcp-tools/list-php-snippets',
		'emcp-tools/list-theme-php-templates',
		'emcp-tools/list-wp-cli-jobs',
		'emcp-tools/read-file',
		'emcp-tools/run-wp-cli',
		'emcp-tools/search-files',
		'emcp-tools/update-php-snippet',
		'emcp-tools/update-rows',
		'emcp-tools/update-theme-php-template',
		'emcp-tools/validate-php-snippet',
		'emcp-tools/write-file',
	);
	/** Removed operations cannot be restored by saved preferences. */
	public static function allows_tool( string $name ): bool {
		return ! in_array( $name, self::REMOVED_TOOLS, true );
	}

	/** Validate nested tool data before any write, including batch arguments. */
	public static function validate_write( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				if ( 'post_type' === $key && is_string( $item ) && in_array( $item, self::CODE_POST_TYPES, true ) ) {
					return new WP_Error( 'emcp_lite_code_not_supported', __( 'Code documents cannot be written through EMCP Lite.', 'emcp-lite' ) );
				}
				if ( 'post_id' === $key && is_numeric( $item ) && function_exists( 'get_post_type' ) && in_array( get_post_type( (int) $item ), self::CODE_POST_TYPES, true ) ) {
					return new WP_Error( 'emcp_lite_code_not_supported', __( 'Code documents cannot be written through EMCP Lite.', 'emcp-lite' ) );
				}
				if ( in_array( strtolower( (string) $key ), array( 'custom_css', 'custom_js', 'custom_javascript', 'php_code', 'js_code', 'css_code' ), true ) && null !== $item && '' !== $item ) {
					return new WP_Error( 'emcp_lite_code_not_supported', __( 'Custom code insertion is not available in EMCP Lite. Use structured design controls.', 'emcp-lite' ) );
				}
				$result = self::markup_error( (string) $key ) ?? self::validate_write( $item );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}
		} elseif ( is_string( $value ) ) {
			// Validate JSON strings too: Elementor imports may carry encoded settings.
			$decoded = json_decode( $value, true );
			if ( is_array( $decoded ) ) {
				$result = self::validate_write( $decoded );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}
			// The text itself as well: a widget can print a JSON-looking setting as it is, and
			// markup in a key, or split over a key and a value, never shows up in the decoded values.
			$error = self::markup_error( $value, is_array( $decoded ) );
			if ( $error ) {
				return $error;
			}
		}
		return true;
	}

	/**
	 * Validate an Elementor page before a save: only what differs from the stored page. Custom CSS
	 * or a script somebody added in Elementor must not block a change of a heading beside it.
	 *
	 * @since 1.0.22
	 * @param array $new    Element tree to store.
	 * @param mixed $stored Element tree as stored, or not an array.
	 * @return true|WP_Error
	 */
	public static function validate_elements( array $new, $stored ) {
		$known = array();
		self::index_elements( is_array( $stored ) ? $stored : array(), $known );
		return self::changed_elements( $new, $known );
	}

	private static function index_elements( array $elements, array &$known ): void {
		foreach ( $elements as $element ) {
			if ( is_array( $element ) && isset( $element['id'] ) && is_scalar( $element['id'] ) ) {
				$known[ (string) $element['id'] ] = $element;
			}
			if ( is_array( $element ) && is_array( $element['elements'] ?? null ) ) {
				self::index_elements( $element['elements'], $known );
			}
		}
	}

	/** @return true|WP_Error */
	private static function changed_elements( array $elements, array &$known ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				$result = self::validate_write( $element );
			} else {
				$children = is_array( $element['elements'] ?? null ) ? $element['elements'] : array();
				if ( $children ) {
					unset( $element['elements'] );
				}
				$id  = is_scalar( $element['id'] ?? null ) ? (string) $element['id'] : '';
				$old = $known[ $id ] ?? null;
				unset( $known[ $id ] ); // A second element with this id is a new one.
				// Another widget type can print the same setting differently, so then everything counts.
				if ( $old && ( $old['elType'] ?? null ) === ( $element['elType'] ?? null ) && ( $old['widgetType'] ?? null ) === ( $element['widgetType'] ?? null ) ) {
					if ( is_array( $element['settings'] ?? null ) && is_array( $old['settings'] ?? null ) ) {
						$element['settings'] = self::changed( $element['settings'], $old['settings'] );
						unset( $old['settings'] );
					}
					$element = self::changed( $element, $old );
				}
				$result = self::validate_write( $element );
				if ( ! is_wp_error( $result ) ) {
					$result = self::changed_elements( $children, $known );
				}
			}
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		return true;
	}

	/** The entries of $new that $old does not hold with the same value. */
	private static function changed( array $new, array $old ): array {
		foreach ( $new as $key => $value ) {
			if ( array_key_exists( $key, $old ) && $old[ $key ] === $value ) {
				unset( $new[ $key ] );
			}
		}
		return $new;
	}

	/**
	 * The same for block content: a block that is stored already is not checked again.
	 *
	 * @since 1.0.22
	 * @param array $new    Parsed blocks to store.
	 * @param array $stored Parsed blocks as stored.
	 * @return true|WP_Error
	 */
	public static function validate_blocks( array $new, array $stored ) {
		$known = array();
		self::index_blocks( $stored, $known );
		return self::changed_blocks( $new, $known );
	}

	private static function index_blocks( array $blocks, array &$known ): void {
		foreach ( $blocks as $block ) {
			if ( is_array( $block ) ) {
				$key           = self::block_key( $block );
				$known[ $key ] = ( $known[ $key ] ?? 0 ) + 1;
				self::index_blocks( (array) ( $block['innerBlocks'] ?? array() ), $known );
			}
		}
	}

	/** @return true|WP_Error */
	private static function changed_blocks( array $blocks, array &$known ) {
		foreach ( $blocks as $block ) {
			$inner = is_array( $block ) ? (array) ( $block['innerBlocks'] ?? array() ) : array();
			$key   = is_array( $block ) ? self::block_key( $block ) : '';
			if ( ! empty( $known[ $key ] ) ) {
				--$known[ $key ]; // As many copies as are stored.
			} else {
				$own = $block;
				if ( is_array( $own ) ) {
					unset( $own['innerBlocks'] );
				}
				$result = self::validate_write( $own );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}
			$result = self::changed_blocks( $inner, $known );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		return true;
	}

	/**
	 * What a block stores itself: its name, attributes and the markup around its inner blocks, byte
	 * for byte. Only pieces that are nothing but space are left out; they change with the inner blocks.
	 */
	private static function block_key( array $block ): string {
		$markup = array_filter(
			(array) ( $block['innerContent'] ?? array() ),
			static function ( $piece ) {
				return is_string( $piece ) && '' !== trim( $piece );
			}
		);
		return md5( (string) wp_json_encode( array( $block['blockName'] ?? null, $block['attrs'] ?? array(), array_values( $markup ) ) ) );
	}

	/** Whether Lite never writes this document, whatever it holds. */
	public static function is_code_document( int $post_id ): bool {
		return in_array( get_post_type( $post_id ), self::CODE_POST_TYPES, true );
	}

	/**
	 * The refusal for text a browser would run as code, or null.
	 *
	 * @param string $value Text.
	 * @param bool   $json  The text is JSON whose decoded values were checked already. Read as it is, an
	 *                      escaped quote ends an attribute early, so only real script attributes count.
	 */
	private static function markup_error( string $value, bool $json = false ): ?WP_Error {
		if ( false === strpos( $value, '<' ) ) {
			return null;
		}
		if ( preg_match( '/<\?(?:php|=)|<\s*(?:script|style|object|embed|iframe|link)\b/i', $value ) ) {
			return new WP_Error( 'emcp_lite_code_not_supported', __( 'Executable markup and custom stylesheets are not available in EMCP Lite.', 'emcp-lite' ) );
		}
		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			// Inside SVG and MathML these hold markup, not text, so the processor must not skip their content.
			if ( preg_match( '/<(?:svg|math)\b/i', $value ) ) {
				$value = (string) preg_replace( '#<(/?)(?:title|textarea|xmp|noembed|noframes|noscript|plaintext)\b#i', '<$1x-text', $value );
			}
			// A tag left open is closed by whatever the page prints next, while the processor ignores it.
			foreach ( array( '', '>', '">', "'>" ) as $end ) {
				$html = new WP_HTML_Tag_Processor( $value . $end );
				while ( $html->next_tag() ) {
					foreach ( (array) $html->get_attribute_names_with_prefix( '' ) as $attribute ) {
						$raw = $html->get_attribute( $attribute );
						// Without a value it does nothing.
						if ( ! is_string( $raw ) ) {
							continue;
						}
						$refused = $json ? preg_match( '/^(?:on[a-z]{3,}|srcdoc)$/i', $attribute ) : preg_match( '/^(?:on.*|srcdoc|style)$/i', $attribute );
						if ( $refused || preg_match( '/^(?:javascript|vbscript|data):/i', preg_replace( '/[\x00-\x20]+/', '', $raw ) ) ) {
							return new WP_Error( 'emcp_lite_code_not_supported', __( 'Script attributes are not available in EMCP Lite.', 'emcp-lite' ) );
						}
					}
				}
				if ( '' === $end && ! $html->paused_at_incomplete_token() ) {
					break;
				}
			}
		}
		return null;
	}

	/** Remove catalog entries whose implementations do not ship in this edition. */
	public static function catalog( array $catalog ): array {
		foreach ( $catalog as $id => &$group ) {
			foreach ( self::REMOVED_TOOLS as $slug ) { unset( $group['tools'][ $slug ] ); }
			if ( empty( $group['tools'] ) ) { unset( $catalog[ $id ] ); }
		}
		unset( $group );
		return $catalog;
	}
}
