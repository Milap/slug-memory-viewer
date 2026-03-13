<?php
/**
 * Plugin Name: Slug Memory Viewer
 * Plugin URI: https://patelmilap.wordpress.com/
 * Description: Displays a history of previous URLs for the current Posts, Pages and Custom Post Types.
 * Author: Milap Patel
 * Author URI: https://youtube.com/c/codecanvas
 * Requires PHP: 7.4
 * Requires at least: 5.0
 * Text Domain: slug-memory-viewer
 * Version: 1.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 1. UNIVERSAL: Save old slugs for ALL post types.
 */
add_action( 'post_updated', 'usm_save_old_slug_universally', 10, 3 );
function usm_save_old_slug_universally( $post_ID, $post_after, $post_before ) {
    if ( $post_before->post_name !== $post_after->post_name ) {
        $post_type = get_post_type_object( $post_after->post_type );
        if ( $post_type && $post_type->public ) {
            // Only add if the old slug isn't empty
            if ( ! empty( $post_before->post_name ) ) {
                add_post_meta( $post_ID, '_wp_old_slug', $post_before->post_name );
            }
        }
    }
}

/**
 * 2. DYNAMIC REGISTRATION: Add the meta box to all public post types.
 */
add_action( 'add_meta_boxes', function() {
    $post_types = get_post_types( array( 'public' => true ), 'names' );
    foreach ( $post_types as $post_type ) {
        add_meta_box(
            'slug_history_box',
            __( 'Slug History', 'slug-memory-viewer' ),
            'usm_render_slug_history_box',
            $post_type,
            'side',
            'high'
        );
    }
});

/**
 * 3. RENDER: The sidebar box content.
 */
function usm_render_slug_history_box( $post ) {
    $status = get_post_status( $post->ID );
    if ( $status === 'auto-draft' || $status === 'draft' ) {
        echo '<p style="color: #666; font-size: 12px; font-style: italic;">' . esc_html__( 'History starts after the first publish.', 'slug-memory-viewer' ) . '</p>';
        return;
    }

    // Fetch all meta values
    $raw_slugs = get_post_meta( $post->ID, '_wp_old_slug', false );

    // Remove empty strings, nulls, and duplicates
    $old_slugs = array_unique( array_filter( array_map( 'trim', $raw_slugs ) ) );

    if ( ! empty( $old_slugs ) ) {
        echo '<ul style="margin: 0 0 0 18px; padding: 0; list-style-type: disc;">';
        foreach ( $old_slugs as $slug ) {
            echo '<li style="margin-bottom: 4px;"><code style="background: #f0f0f1; padding: 2px 4px; border-radius: 3px;">' . esc_html( $slug ) . '</code></li>';
        }
        echo '</ul>';
    } else {
        echo '<p style="color: #666; font-size: 13px; font-style: italic;">' . esc_html__( 'No previous slugs found.', 'slug-memory-viewer' ) . '</p>';
    }
}