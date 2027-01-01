<?php
/**
 * Tests for BeastFeedbacks_Admin_List delegation to collaborator classes.
 *
 * @package BeastFeedbacks
 */

/**
 * Verifies that deprecated wrapper methods on BeastFeedbacks_Admin_List forward
 * to their replacements without duplicating the collaborators' behavior tests.
 */
class BeastFeedbacks_Admin_List_Delegation_Test extends BeastFeedbacks_TestCase {

	/**
	 * Original singleton instances overridden during a test.
	 *
	 * @var array<int, array{0: class-string, 1: object|null}>
	 */
	private $singleton_overrides = array();

	/**
	 * Restore singleton instances before parent teardown runs its hooks.
	 */
	protected function tear_down(): void {
		foreach ( array_reverse( $this->singleton_overrides ) as $override ) {
			$this->set_singleton_instance( $override[0], $override[1] );
		}
		$this->singleton_overrides = array();

		parent::tear_down();
	}

	/**
	 * Replace a class singleton instance and remember the original value.
	 *
	 * @param class-string $class    Class holding a private static $instance property.
	 * @param object|null  $instance Replacement instance, or null to clear it.
	 * @return object|null Previous instance.
	 */
	private function replace_singleton_instance( string $class, $instance ) {
		$property = new ReflectionProperty( $class, 'instance' );
		$property->setAccessible( true );
		$original = $property->getValue();
		$property->setValue( null, $instance );
		$this->singleton_overrides[] = array( $class, $original );
		return $original;
	}

	/**
	 * Set a class singleton instance directly.
	 *
	 * @param class-string $class    Class holding a private static $instance property.
	 * @param object|null  $instance Instance to set.
	 */
	private function set_singleton_instance( string $class, $instance ): void {
		$property = new ReflectionProperty( $class, 'instance' );
		$property->setAccessible( true );
		$property->setValue( null, $instance );
	}

	/**
	 * Create a mock and install it as the singleton instance of the given class.
	 *
	 * @template T of object
	 * @param class-string<T> $class Class to mock.
	 * @return T&PHPUnit\Framework\MockObject\MockObject
	 */
	private function mock_collaborator( string $class ) {
		$mock = $this->createMock( $class );
		$this->replace_singleton_instance( $class, $mock );
		return $mock;
	}

	/** @test */
	public function is_filter_nonce_verified_delegates_to_filter(): void {
		$filter = $this->mock_collaborator( BeastFeedbacks_Admin_List_Filter::class );
		$filter->expects( $this->once() )->method( 'is_filter_nonce_verified' )->willReturn( true );

		$this->assertTrue( BeastFeedbacks_Admin_List::get_instance()->is_filter_nonce_verified() );
	}

	/** @test */
	public function add_type_filter_delegates_to_filter(): void {
		$filter = $this->mock_collaborator( BeastFeedbacks_Admin_List_Filter::class );
		$filter->expects( $this->once() )->method( 'add_type_filter' );

		BeastFeedbacks_Admin_List::get_instance()->add_type_filter();
	}

	/** @test */
	public function add_source_filter_delegates_to_filter(): void {
		$filter = $this->mock_collaborator( BeastFeedbacks_Admin_List_Filter::class );
		$filter->expects( $this->once() )->method( 'add_source_filter' );

		BeastFeedbacks_Admin_List::get_instance()->add_source_filter();
	}

	/** @test */
	public function clear_source_filter_cache_delegates_to_source_repository(): void {
		$post       = get_post( $this->create_post( array( 'post_type' => 'beastfeedbacks' ) ) );
		$repository = $this->mock_collaborator( BeastFeedbacks_Source_Repository::class );
		$repository->expects( $this->once() )->method( 'clear_cache' )->with( $post->ID, $post );

		BeastFeedbacks_Admin_List::get_instance()->clear_source_filter_cache( $post->ID, $post );
	}

	/** @test */
	public function type_filter_result_delegates_to_filter(): void {
		$filter = $this->mock_collaborator( BeastFeedbacks_Admin_List_Filter::class );
		$query  = new stdClass();
		$filter->expects( $this->once() )->method( 'type_filter_result' )->with( $query );

		BeastFeedbacks_Admin_List::get_instance()->type_filter_result( $query );
	}

	/** @test */
	public function source_filter_result_delegates_to_filter(): void {
		$filter = $this->mock_collaborator( BeastFeedbacks_Admin_List_Filter::class );
		$query  = new stdClass();
		$filter->expects( $this->once() )->method( 'source_filter_result' )->with( $query );

		BeastFeedbacks_Admin_List::get_instance()->source_filter_result( $query );
	}

	/** @test */
	public function prime_parent_post_caches_delegates_to_filter(): void {
		$filter = $this->mock_collaborator( BeastFeedbacks_Admin_List_Filter::class );
		$query  = new stdClass();
		$posts  = array( (object) array( 'ID' => 1 ) );
		$filter->expects( $this->once() )
			->method( 'prime_parent_post_caches' )
			->with( $posts, $query )
			->willReturn( $posts );

		$this->assertSame( $posts, BeastFeedbacks_Admin_List::get_instance()->prime_parent_post_caches( $posts, $query ) );
	}

	/**
	 * @test
	 * @dataProvider column_renderer_provider
	 * @param string $column_name Column name.
	 * @param string $method      Renderer method.
	 */
	public function manage_posts_custom_column_dispatches_to_renderer( string $column_name, string $method ): void {
		$renderer = $this->mock_collaborator( BeastFeedbacks_Admin_List_Table_Renderer::class );
		$renderer->expects( $this->once() )->method( $method )->with( 42 );

		BeastFeedbacks_Admin_List::get_instance()->manage_posts_custom_column( $column_name, 42 );
	}

	/**
	 * Data provider for column rendering dispatch.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function column_renderer_provider(): array {
		return array(
			'date'     => array( 'beastfeedbacks_date', 'render_date_column' ),
			'response' => array( 'beastfeedbacks_response', 'render_response_column' ),
			'source'   => array( 'beastfeedbacks_source', 'render_source_column' ),
			'type'     => array( 'beastfeedbacks_type', 'render_type_column' ),
		);
	}

	/** @test */
	public function render_date_column_delegates_to_renderer(): void {
		$renderer = $this->mock_collaborator( BeastFeedbacks_Admin_List_Table_Renderer::class );
		$renderer->expects( $this->once() )->method( 'render_date_column' )->with( 42 );

		BeastFeedbacks_Admin_List::get_instance()->render_date_column( 42 );
	}

	/** @test */
	public function get_post_for_column_delegates_to_renderer(): void {
		$post     = get_post( $this->create_post() );
		$renderer = $this->mock_collaborator( BeastFeedbacks_Admin_List_Table_Renderer::class );
		$renderer->expects( $this->once() )->method( 'get_post_for_column' )->with( $post->ID )->willReturn( $post );

		$this->assertSame( $post, BeastFeedbacks_Admin_List::get_instance()->get_post_for_column( $post->ID ) );
	}

	/** @test */
	public function render_response_column_delegates_to_renderer(): void {
		$renderer = $this->mock_collaborator( BeastFeedbacks_Admin_List_Table_Renderer::class );
		$renderer->expects( $this->once() )->method( 'render_response_column' )->with( 42 );

		BeastFeedbacks_Admin_List::get_instance()->render_response_column( 42 );
	}

	/** @test */
	public function render_source_column_delegates_to_renderer(): void {
		$renderer = $this->mock_collaborator( BeastFeedbacks_Admin_List_Table_Renderer::class );
		$renderer->expects( $this->once() )->method( 'render_source_column' )->with( 42 );

		BeastFeedbacks_Admin_List::get_instance()->render_source_column( 42 );
	}

	/** @test */
	public function render_type_column_delegates_to_renderer(): void {
		$renderer = $this->mock_collaborator( BeastFeedbacks_Admin_List_Table_Renderer::class );
		$renderer->expects( $this->once() )->method( 'render_type_column' )->with( 42 );

		BeastFeedbacks_Admin_List::get_instance()->render_type_column( 42 );
	}
}
