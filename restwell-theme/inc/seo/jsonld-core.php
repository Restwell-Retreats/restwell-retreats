<?php
/**
 * JSON-LD helpers: IDs, Organization, WebSite, breadcrumbs, Article.
 *
 * @package Restwell_Retreats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Skips an empty tagline or the legal-owner line ("from Homely Housing"), which says nothing about the business.
function restwell_organization_schema_description(): string {
	$tagline = trim( (string) get_bloginfo( 'description' ) );
	if ( '' === $tagline || preg_match( '/homely\s+housing/i', $tagline ) ) {
		return 'A private, adapted holiday bungalow in Whitstable, Kent, with optional home care from our sister company, Continuity of Care Services.';
	}
	return $tagline;
}

function restwell_get_organization_schema_id() {
	$base = trailingslashit( home_url( '/' ) );
	return apply_filters( 'restwell_organization_schema_id', $base . '#organization' );
}

function restwell_get_local_business_schema_id() {
	$base = trailingslashit( home_url( '/' ) );
	return apply_filters( 'restwell_local_business_schema_id', $base . '#local-business' );
}

function restwell_get_business_postal_address_parts() {
	$parts = array(
		'streetAddress'   => (string) get_option( 'restwell_business_street', 'Vinters Business Park' ),
		'addressLocality' => (string) get_option( 'restwell_business_locality', 'Maidstone' ),
		'addressRegion'   => (string) get_option( 'restwell_business_region', 'Kent' ),
		'postalCode'      => (string) get_option( 'restwell_business_postcode', 'ME14 5NZ' ),
		'addressCountry'  => 'GB',
	);

	return apply_filters( 'restwell_business_postal_address_parts', $parts );
}

function restwell_get_business_geo_coordinates() {
	$lat = (float) get_option( 'restwell_business_geo_lat', '51.2707' );
	$lon = (float) get_option( 'restwell_business_geo_lon', '0.5207' );

	return array(
		'@type'     => 'GeoCoordinates',
		'latitude'  => $lat,
		'longitude' => $lon,
	);
}

// Facts already on Our Story: Victoria Walker owns Restwell and is Continuity's CQC registered manager. Restwell is not a registered care provider.
function restwell_get_host_person_schema() {
	$base  = trailingslashit( home_url( '/' ) );
	$story = function_exists( 'restwell_nav_resolve_page_url' )
		? restwell_nav_resolve_page_url( 'our-story' )
		: home_url( '/our-story/' );

	return array(
		'@type'       => 'Person',
		'@id'         => $base . '#host',
		'name'        => 'Victoria Walker',
		'jobTitle'    => 'Owner',
		'url'         => $story,
		'description' => 'Owns Restwell Retreats, a private adapted bungalow in Whitstable. CQC registered manager of sister company Continuity of Care Services.',
		'telephone'   => restwell_get_public_phone_tel(),
		'worksFor'    => array(
			array(
				'@type' => 'Organization',
				'@id'   => restwell_get_organization_schema_id(),
				'name'  => restwell_get_schema_brand_name(),
			),
			array(
				'@type'  => 'Organization',
				'name'   => 'Continuity of Care Services',
				'url'    => 'https://www.continuitycareservices.co.uk/',
				'sameAs' => 'https://www.cqc.org.uk/location/1-2624556588',
			),
		),
	);
}

// Business address only; never the property street.
function restwell_build_jsonld_organization() {
	$site_name = restwell_get_schema_brand_name();
	$site_url  = home_url( '/' );
	$addr      = restwell_get_business_postal_address_parts();

	$organization = restwell_jsonld_with_same_as(
		array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Organization',
			'@id'         => restwell_get_organization_schema_id(),
			'name'        => $site_name,
			'url'         => $site_url,
			'telephone'   => restwell_get_public_phone_tel(),
			'description' => restwell_organization_schema_description(),
			'founder'     => restwell_get_host_person_schema(),
			'address'     => array_merge(
				array( '@type' => 'PostalAddress' ),
				$addr
			),
		)
	);

	return $organization;
}

function restwell_output_jsonld_organization_entity() {
	restwell_print_jsonld( restwell_build_jsonld_organization() );
}

function restwell_print_jsonld( $schema ) {
	$schema = array_filter(
		$schema,
		function ( $v ) {
			return $v !== null && $v !== '' && $v !== array();
		}
	);
	echo restwell_jsonld_script_tag( $schema ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON, with "</" neutralised.
}

// Returns a string for use inside output-buffer callbacks, where echo-and-capture is not allowed.
function restwell_jsonld_script_tag( $schema ) {
	// Titles arrive HTML-encoded ("Kent &amp; coast"); JSON-LD wants plain text.
	$schema = restwell_jsonld_decode_entities( $schema );
	$json   = (string) wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
	// Decoded text could now contain "</script>"; never let a string close the tag.
	$json = str_replace( '</', '<\/', $json );
	return '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>' . "\n";
}

function restwell_jsonld_decode_entities( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'restwell_jsonld_decode_entities', $value );
	}
	return is_string( $value ) ? html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $value;
}

// Back-compat: the old VacationRental @id now points at LocalBusiness.
function restwell_get_place_schema_id() {
	return apply_filters( 'restwell_place_schema_id', restwell_get_local_business_schema_id() );
}

function restwell_output_jsonld_website_only() {
	$site_name = restwell_get_schema_brand_name();
	$site_url  = home_url( '/' );
	$search_url_template = home_url( '/?s={search_term_string}' );

	$website = array(
		'@context' => 'https://schema.org',
		'@type'    => 'WebSite',
		'@id'      => trailingslashit( $site_url ) . '#website',
		'name'     => $site_name,
		'url'      => $site_url,
		'about'    => array( '@id' => restwell_get_local_business_schema_id() ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'        => 'EntryPoint',
				'urlTemplate'  => $search_url_template,
			),
			'query-input' => 'required name=search_term_string',
		),
	);

	restwell_print_jsonld( $website );
}

function restwell_output_jsonld_front_page_webpage() {
	$pid = (int) get_option( 'page_on_front', 0 );
	if ( $pid <= 0 ) {
		return;
	}
	$url      = get_permalink( $pid );
	$title    = get_the_title( $pid );
	$pub      = get_the_date( 'c', $pid );
	$mod      = function_exists( 'restwell_content_modified_iso' ) ? restwell_content_modified_iso( $pid ) : get_the_modified_date( 'c', $pid );
	$schema   = array(
		'@context'      => 'https://schema.org',
		'@type'         => 'WebPage',
		'@id'           => trailingslashit( $url ) . '#webpage',
		'url'           => $url,
		'name'          => $title,
		'datePublished' => $pub,
		'dateModified'  => $mod,
		'inLanguage'    => 'en-GB',
		'isPartOf'      => array(
			'@type' => 'WebSite',
			'url'   => home_url( '/' ),
			'name'  => restwell_get_schema_brand_name(),
		),
	);
	restwell_print_jsonld( $schema );
}

function restwell_output_jsonld_website_organization() {
	$site_name = restwell_get_schema_brand_name();
	$site_url  = home_url( '/' );

	$website = array(
		'@context'  => 'https://schema.org',
		'@type'     => 'WebSite',
		'@id'       => trailingslashit( $site_url ) . '#website',
		'name'      => $site_name,
		'url'       => $site_url,
		'publisher' => array( '@id' => restwell_get_organization_schema_id() ),
	);

	restwell_print_jsonld( $website );
	restwell_print_jsonld( restwell_build_jsonld_organization() );
}

// Posts: Home > Blog > primary category > title (category left out when only Uncategorized).
function restwell_output_jsonld_breadcrumb() {
	$posts_page_id  = (int) get_option( 'page_for_posts' );
	$archive_name   = $posts_page_id ? get_the_title( $posts_page_id ) : __( 'Blog', 'restwell-retreats' );
	$archive_url    = $posts_page_id ? (string) get_permalink( $posts_page_id ) : home_url( '/blog/' );

	$items = array(
		array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => __( 'Home', 'restwell-retreats' ),
			'item'     => home_url( '/' ),
		),
	);

	if ( is_home() ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => $archive_name,
		);
	} elseif ( is_category() ) {
		$cat     = get_queried_object();
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => $archive_name,
			'item'     => $archive_url,
		);
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 3,
			'name'     => $cat instanceof WP_Term ? $cat->name : '',
		);
	} elseif ( is_tag() ) {
		$tag     = get_queried_object();
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => $archive_name,
			'item'     => $archive_url,
		);
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 3,
			'name'     => $tag instanceof WP_Term ? $tag->name : '',
		);
	} elseif ( is_date() ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => $archive_name,
			'item'     => $archive_url,
		);
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 3,
			'name'     => get_the_archive_title(),
		);
	} elseif ( is_author() ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => get_the_author_meta( 'display_name', get_queried_object_id() ),
		);
	} elseif ( is_singular( 'post' ) ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => $archive_name,
			'item'     => $archive_url,
		);
		$position = 3;
		$post_categories = get_the_category();
		if ( ! empty( $post_categories ) ) {
			foreach ( $post_categories as $cat_obj ) {
				if ( 'uncategorized' === $cat_obj->slug ) {
					continue;
				}
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $position,
					'name'     => $cat_obj->name,
					'item'     => get_category_link( $cat_obj->term_id ),
				);
				++$position;
				break;
			}
		}
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $position,
			'name'     => get_the_title(),
			'item'     => (string) get_permalink(),
		);
	} else {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => get_the_title(),
			'item'     => (string) get_permalink(),
		);
	}

	$items = array_filter(
		$items,
		static function ( $item ) {
			return isset( $item['name'] ) && '' !== (string) $item['name'];
		}
	);

	restwell_print_jsonld(
		array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array_values( $items ),
		)
	);
}

function restwell_output_jsonld_article() {
	$pid = get_queried_object_id();
	if ( ! $pid ) {
		return;
	}

	$title       = get_the_title( $pid );
	$excerpt     = wp_strip_all_tags( get_the_excerpt( $pid ) );
	$date_pub    = get_the_date( 'c', $pid );
	$date_mod    = get_the_modified_date( 'c', $pid );
	$byline      = function_exists( 'restwell_get_post_byline' ) ? restwell_get_post_byline() : array();

	$image_url = '';
	$thumb_id  = get_post_thumbnail_id( $pid );
	if ( $thumb_id ) {
		$image_url = wp_get_attachment_image_url( $thumb_id, 'full' );
	}
	if ( ! $image_url ) {
		// No featured image: the share photo, then the photo on the blog card.
		$share_id = absint( get_post_meta( $pid, 'og_image_id', true ) );
		if ( $share_id ) {
			$image_url = wp_get_attachment_image_url( $share_id, 'full' );
		}
	}
	if ( ! $image_url && function_exists( 'restwell_get_post_card_thumb' ) ) {
		list( $image_url ) = restwell_get_post_card_thumb( $pid, 'full' );
	}

	$category = '';
	if ( function_exists( 'restwell_get_primary_category' ) ) {
		$category = restwell_get_primary_category( $pid );
	}

	$publisher_org = restwell_jsonld_with_same_as(
		array(
			'@type' => 'Organization',
			'name'  => restwell_get_schema_brand_name(),
			'url'   => home_url( '/' ),
		)
	);

	$schema = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'BlogPosting',
		'headline'         => $title,
		'url'              => get_permalink( $pid ),
		'datePublished'    => $date_pub,
		'dateModified'     => $date_mod,
		'description'      => $excerpt,
		// Named author, matching the visible byline.
		'author'           => ! empty( $byline['name'] )
			? array_filter(
				array(
					'@type'    => 'Person',
					'name'     => $byline['name'],
					'url'      => $byline['url'] ?? '',
					'sameAs'   => ! empty( $byline['url'] ) ? array( $byline['url'] ) : array(),
					'worksFor' => array(
						'@type' => 'Organization',
						'name'  => restwell_get_schema_brand_name(),
						'url'   => home_url( '/' ),
					),
				)
			)
			: array(
				'@type' => 'Organization',
				'name'  => restwell_get_schema_brand_name(),
				'url'   => home_url( '/' ),
			),
		'publisher'        => $publisher_org,
		'mainEntityOfPage' => array(
			'@type' => 'WebPage',
			'@id'   => get_permalink( $pid ),
		),
		'inLanguage'       => 'en-GB',
		'isPartOf'         => array(
			'@type' => 'WebSite',
			'url'   => home_url( '/' ),
			'name'  => restwell_get_schema_brand_name(),
		),
	);

	if ( $image_url ) {
		$schema['image'] = $image_url;
	}
	if ( $category !== '' ) {
		$schema['articleSection'] = $category;
	}

	restwell_print_jsonld( $schema );
}
