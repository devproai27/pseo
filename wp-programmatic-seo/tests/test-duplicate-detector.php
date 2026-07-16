<?php
/**
 * Duplicate detector unit tests.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WP_Programmatic_SEO\SEO\Duplicate_Detector;

class Duplicate_Detector_Test extends TestCase {

	private Duplicate_Detector $detector;

	protected function setUp(): void {
		$this->detector = new Duplicate_Detector();
		Duplicate_Detector::clear_registry();
	}

	public function test_identical_content_is_duplicate(): void {
		$content = 'Best plumber in Austin Texas with great reviews and affordable pricing for all residents.';
		$this->detector->register( $content, 1, 100 );

		$result = $this->detector->check( $content, 1 );
		$this->assertTrue( $result['is_duplicate'] );
		$this->assertGreaterThan( 0.85, $result['similarity'] );
	}

	public function test_different_content_is_not_duplicate(): void {
		$a = 'Best plumber in Austin Texas with emergency services available twenty four seven for all residents.';
		$b = 'Top rated electrician in Denver Colorado specializing in commercial wiring and panel upgrades.';

		$this->detector->register( $a, 1, 100 );
		$result = $this->detector->check( $b, 1 );

		$this->assertFalse( $result['is_duplicate'] );
	}

	public function test_jaccard_similarity_identical(): void {
		$shingles = $this->detector->get_shingles( 'the quick brown fox jumps over the lazy dog' );
		$sim      = $this->detector->jaccard_similarity( $shingles, $shingles );
		$this->assertSame( 1.0, $sim );
	}

	public function test_jaccard_similarity_different(): void {
		$a   = $this->detector->get_shingles( 'plumber austin texas reviews pricing' );
		$b   = $this->detector->get_shingles( 'electrician denver colorado commercial wiring' );
		$sim = $this->detector->jaccard_similarity( $a, $b );
		$this->assertLessThan( 0.5, $sim );
	}

	public function test_cosine_similarity(): void {
		$a   = 'best plumber in austin with great reviews';
		$b   = 'best plumber in austin with excellent reviews';
		$sim = $this->detector->cosine_similarity( $a, $b );
		$this->assertGreaterThan( 0.7, $sim );
	}

	public function test_near_duplicate_with_minor_changes(): void {
		$original = 'Looking for the best plumber in Austin? Our directory lists top rated plumbing services with verified reviews competitive pricing and same day availability.';
		$variant  = 'Looking for the best plumber in Austin? Our directory lists top rated plumbing services with verified reviews competitive pricing and next day availability.';

		$this->detector->register( $original, 1, 100 );
		$result = $this->detector->check( $variant, 1 );

		$this->assertTrue( $result['is_duplicate'] );
	}
}
