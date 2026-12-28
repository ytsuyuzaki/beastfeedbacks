<?php
/**
 * Class-file doc-compliant header for feedback capability tests.
 *
 * @package BeastFeedbacks
 */

/**
 * Tests for BeastFeedbacks feedback administration capabilities.
 */
class BeastFeedbacks_Admin_Menu_Feedback_Capability_Test extends BeastFeedbacks_TestCase {

	/**
	 * Created user IDs to delete in tear down.
	 *
	 * @var int[]
	 */
	private $user_ids = array();

	/**
	 * Create a user with the given role and track it for cleanup.
	 *
	 * @param string $role WordPress role.
	 * @return int User ID.
	 */
	private function create_user_with_role( string $role ): int {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'test_' . $role . '_' . uniqid(),
				'user_pass'  => 'password',
				'role'       => $role,
			)
		);

		$this->assertIsInt( $user_id );
		$this->user_ids[] = $user_id;

		return $user_id;
	}

	/**
	 * Tear down test users and current user state.
	 */
	protected function tear_down(): void {
		wp_set_current_user( 0 );
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( $this->user_ids as $user_id ) {
			wp_delete_user( $user_id );
		}
		$this->user_ids = array();

		parent::tear_down();
	}

	/**
	 * Verify the feedback post type and menu require manage_options.
	 *
	 * @test
	 */
	public function feedback_post_type_and_menu_require_manage_options(): void {
		global $menu;

		BeastFeedbacks_Admin_Menu::get_instance()->add_menu_page();

		$post_type_obj = get_post_type_object( 'beastfeedbacks' );
		$this->assertNotNull( $post_type_obj );
		$this->assertSame( 'manage_options', $post_type_obj->cap->edit_posts );
		$this->assertSame( 'manage_options', $post_type_obj->cap->edit_others_posts );
		$this->assertSame( 'manage_options', $post_type_obj->cap->delete_posts );
		$this->assertSame( 'manage_options', $post_type_obj->cap->delete_others_posts );
		$this->assertSame( 'manage_options', $post_type_obj->cap->publish_posts );
		$this->assertSame( 'do_not_allow', $post_type_obj->cap->create_posts );

		$found_menu = false;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && 'edit.php?post_type=beastfeedbacks' === $item[2] ) {
					$found_menu = true;
					$this->assertSame( 'manage_options', $item[1] );
					break;
				}
			}
		}
		$this->assertTrue( $found_menu, 'Admin menu item for beastfeedbacks should require manage_options.' );
	}

	/**
	 * Verify editors cannot view or modify feedback responses.
	 *
	 * @test
	 */
	public function editor_cannot_view_or_modify_feedback_responses(): void {
		BeastFeedbacks_Admin_Menu::get_instance()->add_menu_page();

		$feedback_id   = $this->create_like_post();
		$post_type_obj = get_post_type_object( 'beastfeedbacks' );

		$editor_id = $this->create_user_with_role( 'editor' );
		wp_set_current_user( $editor_id );

		$this->assertFalse( current_user_can( $post_type_obj->cap->edit_posts ) );
		$this->assertFalse( current_user_can( $post_type_obj->cap->delete_posts ) );
		$this->assertFalse( current_user_can( 'edit_post', $feedback_id ) );
		$this->assertFalse( current_user_can( 'delete_post', $feedback_id ) );
		$this->assertFalse( current_user_can( 'read_post', $feedback_id ) );

		$admin_id = $this->create_user_with_role( 'administrator' );
		wp_set_current_user( $admin_id );

		$this->assertTrue( current_user_can( $post_type_obj->cap->edit_posts ) );
		$this->assertTrue( current_user_can( $post_type_obj->cap->delete_posts ) );
		$this->assertTrue( current_user_can( 'edit_post', $feedback_id ) );
		$this->assertTrue( current_user_can( 'delete_post', $feedback_id ) );
		$this->assertTrue( current_user_can( 'read_post', $feedback_id ) );
	}
}
