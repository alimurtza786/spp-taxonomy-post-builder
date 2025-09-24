<?php
defined( 'ABSPATH' ) || exit;

class SPP_Taxonomy {
	/**
	 * Register taxonomy from saved definition
	 *
	 * @param string $id
	 * @param array  $def
	 */
	public static function spp_register_from_definition( $id, $def ) {
		$slug = sanitize_key( $def['slug'] ?? $id );

		$labels = [
			'name'           => $def['labels']['plural'] ?? ucfirst( $slug ),
			'singular_name'  => $def['labels']['singular'] ?? ucfirst( $slug ),

			/* translators: %s: plural taxonomy label */
			'search_items'   => sprintf( __( 'Search %s', 'spp-taxonomy-post-builder' ), $def['labels']['plural'] ?? '' ),

			/* translators: %s: plural taxonomy label */
			'all_items'      => sprintf( __( 'All %s', 'spp-taxonomy-post-builder' ), $def['labels']['plural'] ?? '' ),

			/* translators: %s: singular taxonomy label */
			'edit_item'      => sprintf( __( 'Edit %s', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),

			/* translators: %s: singular taxonomy label */
			'update_item'    => sprintf( __( 'Update %s', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),

			/* translators: %s: singular taxonomy label */
			'add_new_item'   => sprintf( __( 'Add New %s', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),

			/* translators: %s: singular taxonomy label */
			'new_item_name'  => sprintf( __( 'New %s Name', 'spp-taxonomy-post-builder' ), $def['labels']['singular'] ?? '' ),
		];

		$object_type = array_map( 'sanitize_key', (array) ( $def['object_type'] ?? [] ) );

		$args = [
			'labels'       => $labels,
			'hierarchical' => ! empty( $def['hierarchical'] ),
			'rewrite'      => [ 'slug' => $slug ],
			'show_in_rest' => ! empty( $def['show_in_rest'] ),
		];

		if ( empty( $object_type ) ) {
			$object_type = [ 'post' ];
		}

		register_taxonomy( $slug, $object_type, $args );
	}
}
