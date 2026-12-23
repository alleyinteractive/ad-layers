<?php

class Ad_Layers_Post_Type_Tests extends Ad_Layers_UnitTestCase {

	public function tearDown() {
		parent::tearDown();

		// Registered post types outlive a test, so restore the default.
		$this->register_post_type();
	}

	protected function register_post_type() {
		Ad_Layers_Post_Type::instance()->setup();
		Ad_Layers_Post_Type::instance()->create_post_type();
	}

	protected function get_user( $role ) {
		return $this->factory->user->create_and_get( array( 'role' => $role ) );
	}

	protected function get_layer_ids() {
		return wp_list_pluck( get_option( 'ad_layers', array() ), 'post_id' );
	}

	protected function assert_can_manage_layers( $expected, $user ) {
		$caps = get_post_type_object( 'ad-layer' )->cap;
		foreach ( array( 'create_posts', 'edit_posts', 'edit_others_posts', 'publish_posts', 'delete_posts' ) as $cap ) {
			$this->assertSame( $expected, $user->has_cap( $caps->$cap ), $cap );
		}
		$this->assertSame( $expected, $user->has_cap( 'edit_post', $this->ad_layer ), 'edit_post' );
		$this->assertSame( $expected, $user->has_cap( 'delete_post', $this->ad_layer ), 'delete_post' );
	}

	public function test_administrators_can_manage_layers() {
		$this->assert_can_manage_layers( true, $this->get_user( 'administrator' ) );
	}

	/**
	 * @dataProvider data_other_roles
	 */
	public function test_other_roles_cannot_manage_layers( $role ) {
		$this->assert_can_manage_layers( false, $this->get_user( $role ) );
	}

	public function data_other_roles() {
		return array(
			array( 'editor' ),
			array( 'author' ),
			array( 'contributor' ),
			array( 'subscriber' ),
		);
	}

	public function test_layer_capabilities_can_be_granted() {
		$user = $this->get_user( 'editor' );
		foreach ( array( 'edit', 'edit_others', 'edit_published', 'publish', 'delete', 'delete_others', 'delete_published' ) as $action ) {
			$user->add_cap( $action . '_ad_layers' );
		}
		$this->assert_can_manage_layers( true, $user );
	}

	public function test_capability_type_filter_is_respected() {
		add_filter( 'ad_layers_post_type_capability', function() {
			return 'post';
		} );
		$this->register_post_type();

		$this->assert_can_manage_layers( true, $this->get_user( 'administrator' ) );
		$this->assert_can_manage_layers( true, $this->get_user( 'editor' ) );
	}

	/**
	 * @dataProvider data_unpublished_statuses
	 */
	public function test_new_unpublished_layer_is_not_listed( $status ) {
		$layer = $this->factory->post->create( array(
			'post_type' => 'ad-layer',
			'post_status' => $status,
			'post_date' => 'future' === $status ? '2099-01-01 00:00:00' : '',
		) );

		$this->assertSame( $status, get_post_status( $layer ) );
		$this->assertNotContains( $layer, $this->get_layer_ids() );
		$this->assertContains( $this->ad_layer, $this->get_layer_ids() );
	}

	public function data_unpublished_statuses() {
		return array(
			array( 'draft' ),
			array( 'pending' ),
			array( 'private' ),
			array( 'future' ),
		);
	}

	public function test_layer_is_listed_while_published() {
		$layer = $this->factory->post->create( array( 'post_type' => 'ad-layer', 'post_status' => 'draft' ) );

		wp_publish_post( $layer );
		$this->assertContains( $layer, $this->get_layer_ids() );

		wp_update_post( array( 'ID' => $layer, 'post_status' => 'draft' ) );
		$this->assertNotContains( $layer, $this->get_layer_ids() );
	}
}
