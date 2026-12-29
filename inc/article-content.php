<?php
/**
 * Normalize headings and featured images in rendered post content.
 */

defined( 'ABSPATH' ) || exit;

function ranked_magazine_supports_featured_image_layout() {
	if ( ranked_magazine_is_article_view() ) {
		return true;
	}
	$type = is_singular() ? get_post_type_object( get_post_type( get_queried_object_id() ) ) : null;
	return $type && ! $type->_builtin && is_post_type_viewable( $type );
}

function ranked_magazine_article_lightbox_enabled() {
	return ranked_magazine_supports_featured_image_layout() && ! post_password_required( get_queried_object_id() )
		&& ( has_post_thumbnail( get_queried_object_id() ) || ranked_magazine_continuous_reading() || ranked_magazine_appearance()['linked_image_lightbox'] );
}

if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
	class Ranked_Magazine_Article_Tags extends WP_HTML_Tag_Processor {
		protected function current_span() {
			if ( ! $this->set_bookmark( 'article_tag' ) ) {
				return null;
			}
			$span = $this->bookmarks['article_tag'];
			$this->release_bookmark( 'article_tag' );
			return $span;
		}
	}

	class Ranked_Magazine_Article_Headings extends Ranked_Magazine_Article_Tags {
		private function heading_text( $html ) {
			$html = preg_replace( '~<br\b[^>]*>~i', ' ', $html ) ?? $html;
			$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			return trim( preg_replace( '/[\p{Z}\s]+/u', ' ', $text ) ?? $text );
		}

		public function normalize( $content, $title ) {
			$title   = $this->heading_text( $title );
			$edits   = array();
			$heading = null;
			$inert   = 0;
			$inline  = array( 'A', 'ABBR', 'B', 'BDI', 'BDO', 'BR', 'CITE', 'CODE', 'DEL', 'DFN', 'EM', 'I', 'INS', 'MARK', 'Q', 'S', 'SMALL', 'SPAN', 'STRONG', 'SUB', 'SUP', 'U', 'WBR' );

			while ( $this->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
				$tag     = $this->get_tag();
				$closing = $this->is_tag_closer();

				if ( in_array( $tag, array( 'TEMPLATE', 'SVG', 'MATH' ), true ) ) {
					if ( $heading ) {
						$heading['text_only'] = false;
					}
					$inert = max( 0, $inert + ( $closing ? -1 : 1 ) );
					continue;
				}
				if ( $inert ) {
					continue;
				}
				if ( 'H1' !== $tag ) {
					if ( $heading && ! in_array( $tag, $inline, true ) ) {
						$heading['text_only'] = false;
					}
					if ( ! $closing && in_array( $tag, array( 'H2', 'H3', 'H4', 'H5', 'H6' ), true ) ) {
						$heading = null;
					}
					continue;
				}
				$span = $this->current_span();
				if ( ! $span ) {
					continue;
				}

				if ( ! $closing ) {
					$heading = array( 'span' => $span, 'id' => $this->get_attribute( 'id' ), 'text_only' => true );
					$edits[] = array( $span->start + 2, 1, '2' );
					continue;
				}
				if ( ! $heading ) {
					continue;
				}

				$start = $heading['span']->start;
				$inner = $start + $heading['span']->length;
				$text  = $heading['text_only'] ? $this->heading_text( substr( $content, $inner, $span->start - $inner ) ) : '';
				if ( '' !== $title && 1 === preg_match( '~\A' . preg_quote( $title, '~' ) . '\z~iu', $text ) ) {
					array_pop( $edits );
					$id      = $heading['id'];
					$anchor  = is_string( $id ) && '' !== $id ? '<span id="' . esc_attr( $id ) . '"></span>' : '';
					$edits[] = array( $start, $span->start + $span->length - $start, $anchor );
				} else {
					$edits[] = array( $span->start + 3, 1, '2' );
				}
				$heading = null;
			}

			if ( ! $edits ) {
				return $content;
			}

			$html   = '';
			$offset = 0;
			foreach ( $edits as list( $start, $length, $replacement ) ) {
				$html  .= substr( $content, $offset, $start - $offset ) . $replacement;
				$offset = $start + $length;
			}
			return $html . substr( $content, $offset );
		}
	}

	class Ranked_Magazine_Article_Images extends Ranked_Magazine_Article_Tags {
		/**
		 * Read the attachment ID from a legacy image link. Zero means an attachment link without a resolved ID.
		 */
		private function linked_attachment( $resolve_permalink = false ) {
			$href = $this->get_attribute( 'href' );
			$rel  = (string) $this->get_attribute( 'rel' );
			if ( ! is_string( $href ) || '' === $href ) {
				return null;
			}

			$parts  = wp_parse_url( $href );
			$scheme = strtolower( $parts['scheme'] ?? '' );
			if ( ! $parts || ! in_array( $scheme, array( '', 'http', 'https' ), true ) ) {
				return null;
			}
			if ( preg_match( '/(?:^|\s)wp-att-([0-9]+)(?=\s|$)/i', $rel, $matches ) ) {
				return (int) $matches[1];
			}

			$explicit = (bool) preg_match( '/(?:^|\s)attachment(?=\s|$)/i', $rel );
			$host     = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
			$local    = empty( $parts['host'] ) || 0 === strcasecmp( $parts['host'], (string) $host );
			if ( ! $local ) {
				return $explicit ? 0 : null;
			}

			parse_str( $parts['query'] ?? '', $query );
			$id = $query['attachment_id'] ?? '';
			if ( is_string( $id ) && preg_match( '/\A[0-9]+\z/', $id ) ) {
				return (int) $id;
			}
			if ( $explicit || preg_match( '~(?:^|/)attachment/[^/]+/?$~i', $parts['path'] ?? '' ) ) {
				return (int) url_to_postid( $href );
			}
			if ( $resolve_permalink && ( ! empty( $parts['query'] ) || ! empty( $parts['path'] ) )
				&& ! pathinfo( $parts['path'] ?? '', PATHINFO_EXTENSION )
			) {
				$id = url_to_postid( $href );
				if ( $id && 'attachment' === get_post_type( $id ) ) {
					return $id;
				}
			}
			return null;
		}

		private function linked_image_file( $attachment_id ) {
			if ( $attachment_id && 'attachment' === get_post_type( $attachment_id ) ) {
				if ( ! wp_attachment_is_image( $attachment_id ) ) {
					return '';
				}
				$url = wp_get_attachment_image_url( $attachment_id, 'full' );
				if ( $url ) {
					return $url;
				}
			}

			// Imported posts can still have a usable image after their old attachment ID has been lost.
			foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attribute ) {
				$url   = $this->get_attribute( $attribute );
				$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
				if ( $parts && in_array( strtolower( $parts['scheme'] ?? '' ), array( '', 'http', 'https' ), true )
					&& preg_match( '/\.(?:avif|apng|bmp|gif|heic|heif|ico|jpe?g|jfif|png|svgz?|tiff?|webp)$/i', $parts['path'] ?? '' )
				) {
					return $url;
				}
			}
			return '';
		}

		// A format conversion can leave the old file extension in saved post HTML.
		private function refresh_converted_preview( $id, $full ) {
			if ( ! $id || ! $this->has_class( 'wp-image-' . $id ) ) {
				return;
			}
			$path = (string) wp_parse_url( $full, PHP_URL_PATH );
			$stem = pathinfo( $path, PATHINFO_FILENAME );
			$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			foreach ( array( 'src', 'data-src', 'data-lazy-src' ) as $attribute ) {
				$url = $this->get_attribute( $attribute );
				if ( ! is_string( $url ) || 0 === strpos( $url, 'data:' ) ) {
					continue;
				}
				$old = (string) wp_parse_url( $url, PHP_URL_PATH );
				if ( $ext === strtolower( pathinfo( $old, PATHINFO_EXTENSION ) )
					|| ! preg_match( '~^' . preg_quote( $stem, '~' ) . '(?:-([0-9]+)x([0-9]+))?$~', pathinfo( $old, PATHINFO_FILENAME ), $size )
				) {
					continue;
				}
				$preview = isset( $size[1] ) ? wp_get_attachment_image_url( $id, array( (int) $size[1], (int) $size[2] ) ) : $full;
				$this->set_attribute( $attribute, $preview && $preview !== $url ? $preview : $full );
				$this->remove_attribute( 'srcset' );
				$this->remove_attribute( 'data-srcset' );
				$this->remove_attribute( 'data-lazy-srcset' );
			}
		}

		public function link_to_image_files() {
			$in_link = false;
			while ( $this->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
				if ( 'A' === $this->get_tag() ) {
					$this->release_bookmark( 'attachment_link' );
					$in_link = ! $this->is_tag_closer() && $this->set_bookmark( 'attachment_link' );
					continue;
				}
				if ( ! $in_link || 'IMG' !== $this->get_tag() || $this->is_tag_closer() || ! $this->set_bookmark( 'attachment_image' ) ) {
					continue;
				}

				$attachment_id = $this->seek( 'attachment_link' ) ? $this->linked_attachment( true ) : null;
				$this->seek( 'attachment_image' );
				$file = null !== $attachment_id ? $this->linked_image_file( $attachment_id ) : '';
				if ( $file && $this->seek( 'attachment_link' ) ) {
					$this->set_attribute( 'href', $file );
					$this->set_attribute( 'data-magazine-attachment-image', true );
					$in_link = false;
				}
				if ( $this->seek( 'attachment_image' ) && ! $in_link ) {
					$this->refresh_converted_preview( $attachment_id, $file );
				}
				$this->release_bookmark( 'attachment_image' );
				if ( ! $in_link ) {
					$this->release_bookmark( 'attachment_link' );
				}
			}
			return $this->get_updated_html();
		}

		public function without_featured_image( $content, $image_id, $full_url ) {
			$urls     = array( $full_url, wp_get_attachment_url( $image_id ), wp_get_original_image_url( $image_id ) );
			$metadata = wp_get_attachment_metadata( $image_id );
			// WordPress creates intermediate sizes alongside the full attachment.
			$attachment_url = $urls[1] ?: $full_url;
			$url_path       = strtok( $attachment_url, '?#' );
			$directory      = substr( $url_path, 0, strrpos( $url_path, '/' ) + 1 );
			foreach ( $metadata['sizes'] ?? array() as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$urls[] = $directory . $size['file'];
				}
			}

			$known_urls  = array();
			$known_paths = array();
			foreach ( array_filter( $urls ) as $url ) {
				$parts = wp_parse_url( $url );
				if ( ! empty( $parts['path'] ) ) {
					$path                 = rawurldecode( $parts['path'] );
					$known_paths[ $path ] = true;
					$known_urls[ strtolower( $parts['host'] ?? '' ) . $path ] = true;
				}
			}

			$edits         = array();
			$attachment_id = null;
			while ( $this->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
				if ( 'A' === $this->get_tag() ) {
					$attachment_id = $this->is_tag_closer() ? null : $this->linked_attachment();
				}
				if ( 'IMG' !== $this->get_tag() || $this->is_tag_closer() ) {
					continue;
				}
				$declared = $this->get_attribute( 'data-attachment-id' );
				$matches  = $this->has_class( 'wp-image-' . $image_id ) || (string) $image_id === $declared;
				if ( ! $matches && $image_id === $attachment_id && ! $declared ) {
					$matches = ! preg_match( '/(?:^|\s)wp-image-[0-9]+(?=\s|$)/i', (string) $this->get_attribute( 'class' ) );
				}
				$sources = array( $this->get_attribute( 'src' ), $this->get_attribute( 'data-src' ), $this->get_attribute( 'data-lazy-src' ) );
				foreach ( array( 'srcset', 'data-srcset', 'data-lazy-srcset' ) as $attribute ) {
					$srcset = $this->get_attribute( $attribute );
					if ( is_string( $srcset ) ) {
						foreach ( explode( ',', $srcset ) as $candidate ) {
							$sources[] = preg_split( '/\s+/', trim( $candidate ), 2 )[0];
						}
					}
				}
				foreach ( $sources as $source ) {
					if ( $matches || ! is_string( $source ) || '' === $source || 0 === strpos( $source, 'data:' ) ) {
						continue;
					}
					$parts = wp_parse_url( $source );
					if ( ! empty( $parts['path'] ) ) {
						$path    = rawurldecode( $parts['path'] );
						$matches = isset( $parts['host'] )
							? isset( $known_urls[ strtolower( $parts['host'] ) . $path ] )
							: isset( $known_paths[ '/' . ltrim( $path, '/' ) ] );
					}
				}
				if ( $matches ) {
					$span = $this->current_span();
					if ( $span ) {
						$edits[] = $span;
					}
				}
			}

			if ( ! $edits ) {
				return $content;
			}

			// Collapse only wrappers emptied by a duplicate, keeping captions and other images intact.
			$marker = '<!-- ranked-magazine-duplicate-cover -->';
			while ( false !== strpos( $content, $marker ) ) {
				$marker = str_replace( ' -->', '- -->', $marker );
			}
			foreach ( array_reverse( $edits ) as $span ) {
				$content = substr_replace( $content, $marker, $span->start, $span->length );
			}
			$needle = preg_quote( $marker, '~' );
			$attrs  = '(?:[^<>"\']++|"[^"]*"|\'[^\']*\')*';
			$sources = '(?:\s|<source\b' . $attrs . '>)*';
			do {
				$content   = preg_replace( '~<picture\b' . $attrs . '>' . $sources . '(?:' . $needle . $sources . ')+</picture\s*>~i', $marker, $content ) ?? $content;
				$collapsed = preg_replace( '~<(a|p|figure|noscript)\b' . $attrs . '>(?:\s*' . $needle . ')+\s*</\1\s*>~i', $marker, $content, -1, $count );
				$content = $collapsed ?? $content;
			} while ( $collapsed !== null && $count );

			return str_replace( $marker, '', $content );
		}
	}
}
