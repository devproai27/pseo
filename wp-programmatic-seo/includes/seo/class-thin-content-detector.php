<?php
/**
 * Thin content detection.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\SEO;

/**
 * Class Thin_Content_Detector
 */
class Thin_Content_Detector {

	/**
	 * Evaluate whether generated content is too thin.
	 *
	 * @param int $word_count        Word count.
	 * @param int $unique_blocks     Unique dynamic blocks used.
	 * @param int $min_words         Minimum word threshold.
	 * @param int $min_unique_blocks Minimum unique block threshold.
	 * @return array{is_thin: bool, reasons: array<int, string>}
	 */
	public function evaluate( int $word_count, int $unique_blocks, int $min_words, int $min_unique_blocks ): array {
		$reasons = array();

		if ( $word_count < $min_words ) {
			$reasons[] = sprintf(
				/* translators: 1: actual word count, 2: minimum required */
				__( 'Word count (%1$d) below minimum (%2$d).', 'wp-programmatic-seo' ),
				$word_count,
				$min_words
			);
		}

		if ( $unique_blocks < $min_unique_blocks ) {
			$reasons[] = sprintf(
				/* translators: 1: actual blocks, 2: minimum required */
				__( 'Unique dynamic blocks (%1$d) below minimum (%2$d).', 'wp-programmatic-seo' ),
				$unique_blocks,
				$min_unique_blocks
			);
		}

		return array(
			'is_thin' => ! empty( $reasons ),
			'reasons' => $reasons,
		);
	}
}
