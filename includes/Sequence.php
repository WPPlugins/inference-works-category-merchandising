<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;

final class Sequence {
    /** Move a selection together, preserving its current relative order. Position is one-based in the final list. */
    public static function move( array $ids, array $selected, int $position ): array {
        $selected = array_values( array_intersect( $ids, $selected ) );
        if ( ! $selected ) { throw new \InvalidArgumentException( esc_html__( 'Select products.', 'inference-works-category-merchandising' ) ); }
        $rest = array_values( array_diff( $ids, $selected ) );
        $position = max( 1, min( count( $rest ) + 1, $position ) );
        array_splice( $rest, $position - 1, 0, $selected );
        return $rest;
    }
}
