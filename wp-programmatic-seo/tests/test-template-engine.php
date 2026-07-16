<?php
/**
 * Template engine unit tests.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WP_Programmatic_SEO\Template\Template_Engine;
use WP_Programmatic_SEO\Template\Template_Validator;

class Template_Engine_Test extends TestCase {

	private Template_Engine $engine;

	protected function setUp(): void {
		$this->engine = new Template_Engine();
	}

	public function test_simple_token_replacement(): void {
		$result = $this->engine->render(
			'Best {{service}} in {{city}}',
			array( 'service' => 'plumber', 'city' => 'Austin' )
		);
		$this->assertSame( 'Best plumber in Austin', $result );
	}

	public function test_nested_field_access(): void {
		$result = $this->engine->render(
			'{{location.city}}, {{location.state}}',
			array( 'location' => array( 'city' => 'Dallas', 'state' => 'TX' ) )
		);
		$this->assertSame( 'Dallas, TX', $result );
	}

	public function test_default_filter(): void {
		$result = $this->engine->render(
			'{{rating|default:"N/A"}}',
			array()
		);
		$this->assertSame( 'N/A', $result );
	}

	public function test_upper_and_title_filters(): void {
		$result = $this->engine->render(
			'{{service|upper}} - {{city|title}}',
			array( 'service' => 'plumber', 'city' => 'san antonio' )
		);
		$this->assertSame( 'PLUMBER - San Antonio', $result );
	}

	public function test_truncate_filter(): void {
		$result = $this->engine->render(
			'{{desc|truncate:20}}',
			array( 'desc' => 'This is a very long description that should be truncated.' )
		);
		$this->assertSame( 'This is a very lo...', $result );
	}

	public function test_currency_filter(): void {
		$result = $this->engine->render(
			'From {{price|currency}}',
			array( 'price' => 1500 )
		);
		$this->assertSame( 'From $1,500.00', $result );
	}

	public function test_if_conditional_true(): void {
		$result = $this->engine->render(
			'{{#if price_range}}Price: {{price_range}}{{/if}}',
			array( 'price_range' => '$100-$200' )
		);
		$this->assertSame( 'Price: $100-$200', $result );
	}

	public function test_if_conditional_false(): void {
		$result = $this->engine->render(
			'{{#if price_range}}Price: {{price_range}}{{/if}}',
			array()
		);
		$this->assertSame( '', $result );
	}

	public function test_if_else_conditional(): void {
		$result = $this->engine->render(
			'{{#if reviews}}Has reviews{{else}}No reviews yet{{/if}}',
			array()
		);
		$this->assertSame( 'No reviews yet', $result );
	}

	public function test_comparison_operator(): void {
		$result = $this->engine->render(
			'{{#if rating > 4}}Top rated{{/if}}',
			array( 'rating' => 5 )
		);
		$this->assertSame( 'Top rated', $result );
	}

	public function test_each_loop(): void {
		$template = '{{#each faqs}}<p>{{question}}: {{answer}}</p>{{/each}}';
		$result   = $this->engine->render( $template, array(
			'faqs' => array(
				array( 'question' => 'Q1', 'answer' => 'A1' ),
				array( 'question' => 'Q2', 'answer' => 'A2' ),
			),
		) );
		$this->assertSame( '<p>Q1: A1</p><p>Q2: A2</p>', $result );
	}

	public function test_word_count(): void {
		$count = $this->engine->word_count( '<p>Hello world from pSEO</p>' );
		$this->assertSame( 4, $count );
	}

	public function test_count_unique_blocks(): void {
		$template = 'Best {{service}} in {{city}} with {{rating}} stars and {{price_range}} pricing.';
		$count    = $this->engine->count_unique_blocks( $template, array(
			'service'     => 'plumber',
			'city'        => 'Austin',
			'rating'      => 4.5,
			'price_range' => '$100-$200',
		) );
		$this->assertSame( 4, $count );
	}

	public function test_validator_mismatched_blocks(): void {
		$validator = new Template_Validator();
		$result    = $validator->validate( '{{#if city}}Hello' );
		$this->assertFalse( $result['valid'] );
		$this->assertNotEmpty( $result['errors'] );
	}

	public function test_validator_extract_fields(): void {
		$validator = new Template_Validator();
		$fields    = $validator->extract_fields( 'Best {{service}} in {{city}}{{#if rating}}{{rating}}{{/if}}' );
		$this->assertContains( 'service', $fields );
		$this->assertContains( 'city', $fields );
		$this->assertContains( 'rating', $fields );
	}

	public function test_case_insensitive_tokens(): void {
		$result = $this->engine->render(
			'{{City}} - {{SERVICE}}',
			array( 'city' => 'Austin', 'service' => 'plumber' )
		);
		$this->assertSame( 'Austin - plumber', $result );
	}
}
