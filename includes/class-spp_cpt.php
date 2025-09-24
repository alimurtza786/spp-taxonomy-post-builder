<?php
defined( 'ABSPATH' ) || exit;

class SPP_CPT {
	/**
	 * Register CPT from saved definition
	 *
	 * @param string $id
	 * @param array  $def
	 */
	public static function spp_register_from_definition( $id, $def ) {
		$slug = sanitize_key( $def['slug'] ?? $id );

		$labels = [
			'name'          => $def['labels']['plural'] ?? ucfirst( $slug ),
			'singular_name' => $def['labels']['singular'] ?? ucfirst( $slug ),

			/* translators: %s: singular post type label */
			'add_new_item'  => sprintf( __( 'Add New %s', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),

			/* translators: %s: singular post type label */
			'edit_item'     => sprintf( __( 'Edit %s', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),

			/* translators: %s: singular post type label */
			'new_item'      => sprintf( __( 'New %s', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),

			/* translators: %s: singular post type label */
			'view_item'     => sprintf( __( 'View %s', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),

			/* translators: %s: plural post type label */
			'search_items'  => sprintf( __( 'Search %s', 'spp-taxonomy-post-builder' ), $def['labels']['plural'] ?? '' ),

			/* translators: %s: plural post type label */
			'not_found'     => sprintf( __( 'No %s found', 'spp-taxonomy-post-builder' ), $def['labels']['plural'] ?? '' ),

			/* translators: %s: plural post type label */
			'all_items'     => sprintf( __( 'All %s', 'spp-taxonomy-post-builder' ), $def['labels']['plural'] ?? '' ),
		];

		$supports = array_filter(
			array_map( 'sanitize_text_field', (array) ( $def['supports'] ?? [ 'title', 'editor' ] ) )
		);

		$args = array_merge( [
			'labels'       => $labels,
			'public'       => ! empty( $def['public'] ),
			'has_archive'  => ! empty( $def['has_archive'] ),
			'rewrite'      => [ 'slug' => $slug ],
			'supports'     => $supports,
			'show_in_rest' => ! empty( $def['show_in_rest'] ),
		], $def['extra_args'] ?? [] );

		register_post_type( $slug, $args );
	}
}
