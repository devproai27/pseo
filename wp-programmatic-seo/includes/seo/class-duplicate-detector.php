<?php
/**
 * Near-duplicate content detection using shingling.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\SEO;

/**
 * Class Duplicate_Detector
 */
class Duplicate_Detector {

	private const SHINGLE_SIZE  = 5;
	private const SIMILARITY_THRESHOLD = 0.85;

	/**
	 * In-memory shingles cache per template (cleared between requests).
	 *
	 * @var array<int, array<int, array<int, string>>>
	 */
	private static array $registry = array();

	/**
	 * Check if content is a near-duplicate of existing pages.
	 *
	 * @param string $content     Generated body text.
	 * @param int    $template_id Template ID.
	 * @return array{is_duplicate: bool, similarity: float, matched_post_id: int}
	 */
	public function check( string $content, int $template_id ): array {
		$shingles = $this->get_shingles( $content );

		if ( empty( $shingles ) ) {
			return array(
				'is_duplicate'    => false,
				'similarity'      => 0.0,
				'matched_post_id' => 0,
			);
		}

		$best_similarity = 0.0;
		$matched_post    = 0;

		foreach ( self::$registry[ $template_id ] ?? array() as $post_id => $existing_shingles ) {
			$similarity = $this->jaccard_similarity( $shingles, $existing_shingles );
			if ( $similarity > $best_similarity ) {
				$best_similarity = $similarity;
				$matched_post    = $post_id;
			}
		}

		return array(
			'is_duplicate'    => $best_similarity >= self::SIMILARITY_THRESHOLD,
			'similarity'      => round( $best_similarity, 4 ),
			'matched_post_id' => $matched_post,
		);
	}

	/**
	 * Register content shingles for future duplicate checks.
	 *
	 * @param string $content     Content.
	 * @param int    $template_id Template ID.
	 * @param int    $post_id     Post ID.
	 */
	public function register( string $content, int $template_id, int $post_id ): void {
		if ( ! isset( self::$registry[ $template_id ] ) ) {
			self::$registry[ $template_id ] = array();
		}
		self::$registry[ $template_id ][ $post_id ] = $this->get_shingles( $content );
	}

	/**
	 * Generate word shingles from text.
	 *
	 * @param string $content Content.
	 * @return array<int, string>
	 */
	public function get_shingles( string $content ): array {
		$text  = strtolower( wp_strip_all_tags( $content ) );
		$text  = preg_replace( '/[^a-z0-9\s]/', '', $text ) ?? '';
		$words = preg_split( '/\s+/', trim( $text ) ) ?: array();

		if ( count( $words ) < self::SHINGLE_SIZE ) {
			return array( implode( ' ', $words ) );
		}

		$shingles = array();
		for ( $i = 0; $i <= count( $words ) - self::SHINGLE_SIZE; $i++ ) {
			$shingles[] = implode( ' ', array_slice( $words, $i, self::SHINGLE_SIZE ) );
		}

		return $shingles;
	}

	/**
	 * Jaccard similarity between two shingle sets.
	 *
	 * @param array<int, string> $a First set.
	 * @param array<int, string> $b Second set.
	 */
	public function jaccard_similarity( array $a, array $b ): float {
		if ( empty( $a ) || empty( $b ) ) {
			return 0.0;
		}

		$set_a    = array_flip( $a );
		$set_b    = array_flip( $b );
		$intersect = count( array_intersect_key( $set_a, $set_b ) );
		$union     = count( $set_a ) + count( $set_b ) - $intersect;

		return $union > 0 ? $intersect / $union : 0.0;
	}

	/**
	 * Cosine similarity on term frequency vectors.
	 *
	 * @param string $a First text.
	 * @param string $b Second text.
	 */
	public function cosine_similarity( string $a, string $b ): float {
		$vec_a = $this->term_frequency( $a );
		$vec_b = $this->term_frequency( $b );

		$dot   = 0.0;
		$mag_a = 0.0;
		$mag_b = 0.0;

		$all_terms = array_unique( array_merge( array_keys( $vec_a ), array_keys( $vec_b ) ) );

		foreach ( $all_terms as $term ) {
			$va    = $vec_a[ $term ] ?? 0;
			$vb    = $vec_b[ $term ] ?? 0;
			$dot  += $va * $vb;
			$mag_a += $va * $va;
			$mag_b += $vb * $vb;
		}

		$denom = sqrt( $mag_a ) * sqrt( $mag_b );
		return $denom > 0 ? $dot / $denom : 0.0;
	}

	/**
	 * @param string $text Input text.
	 * @return array<string, int>
	 */
	private function term_frequency( string $text ): array {
		$words = preg_split( '/\s+/', strtolower( wp_strip_all_tags( $text ) ) ) ?: array();
		$freq  = array();
		foreach ( $words as $word ) {
			if ( strlen( $word ) > 2 ) {
				$freq[ $word ] = ( $freq[ $word ] ?? 0 ) + 1;
			}
		}
		return $freq;
	}

	/**
	 * Clear registry (for testing).
	 */
	public static function clear_registry(): void {
		self::$registry = array();
	}
}
