<?php
namespace MET;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Admin {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );

		// Obsługa formularzy
		add_action( 'admin_post_met_save_property', [ $this, 'handle_save' ] );
		add_action( 'admin_post_met_delete_property', [ $this, 'handle_delete' ] );
	}

	public function menu() {
		add_menu_page(
			__( 'Nieruchomości', 'modern-estates-table' ),
			__( 'Nieruchomości', 'modern-estates-table' ),
			'manage_options',
			'met_properties',
			[ $this, 'render_list' ],
			'dashicons-building', 26
		);

		add_submenu_page(
			'met_properties',
			__( 'Dodaj / Edytuj', 'modern-estates-table' ),
			__( 'Dodaj / Edytuj', 'modern-estates-table' ),
			'manage_options',
			'met_property_edit',
			[ $this, 'render_form' ]
		);
	}

	public function assets( $hook ) {
		if ( strpos( $hook, 'met_properties' ) !== false || strpos( $hook, 'met_property_edit' ) !== false ) {
			wp_enqueue_style( 'met-admin', MET_PLUGIN_URL . 'assets/css/admin.css', [], MET_VERSION );
			wp_enqueue_script( 'met-admin', MET_PLUGIN_URL . 'assets/js/admin.js', [ 'jquery' ], MET_VERSION, true );
		}
	}

	private function get_property( $id ) {
		global $wpdb; DB::init_names();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM ".DB::$table_properties." WHERE id=%d", $id ) );
	}

	public function render_list() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		global $wpdb; DB::init_names();

		$items = $wpdb->get_results( "SELECT * FROM " . DB::$table_properties . " ORDER BY created_at DESC" );

		echo '<div class="wrap"><h1>'.esc_html__( 'Nieruchomości', 'modern-estates-table' ).' <a href="'.esc_url( admin_url( 'admin.php?page=met_property_edit' ) ).'" class="page-title-action">'.esc_html__( 'Dodaj nową', 'modern-estates-table' ).'</a></h1>';

		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>'.esc_html__( 'Zapisano.', 'modern-estates-table' ).'</p></div>';
		}

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>
				<th>ID</th><th>Numer domu</th><th>Powierzchnia</th><th>Balkon</th><th>Ogród</th>
				<th>Pokoje</th><th>Cena</th><th>Cena/m2</th><th>Status</th><th>Karta</th><th>Akcje</th>
			  </tr></thead><tbody>';

		if ( $items ) {
			foreach ( $items as $it ) {
				$edit = admin_url( 'admin.php?page=met_property_edit&id=' . absint( $it->id ) );
				$del_url = wp_nonce_url( admin_url( 'admin-post.php?action=met_delete_property&id=' . absint( $it->id ) ), 'met_delete_property' );
				echo '<tr>';
				echo '<td>'.esc_html( $it->id ).'</td>';
				echo '<td>'.esc_html( $it->house_number ).'</td>';
				echo '<td>'.esc_html( number_format_i18n( $it->area, 2 ) ).'</td>';
				echo '<td>'.esc_html( number_format_i18n( $it->balcony_area, 2 ) ).'</td>';
				echo '<td>'.esc_html( number_format_i18n( $it->garden_area, 2 ) ).'</td>';
				echo '<td>'.esc_html( $it->rooms ).'</td>';
				echo '<td>'.esc_html( number_format_i18n( $it->price, 2 ) ).'</td>';
				echo '<td>'.esc_html( number_format_i18n( $it->price_per_m2, 2 ) ).'</td>';
				echo '<td>'.esc_html( $it->status ).'</td>';
				echo '<td>'.( $it->card_url ? '<a target="_blank" href="'.esc_url( $it->card_url ).'">PDF</a>' : '-' ).'</td>';
				echo '<td><a class="button button-primary" href="'.esc_url( $edit ).'">'.esc_html__( 'Edytuj', 'modern-estates-table' ).'</a> ';
				echo '<a class="button button-link-delete" href="'.esc_url( $del_url ).'" onclick="return confirm(\'Usunąć?\')">'.esc_html__( 'Usuń', 'modern-estates-table' ).'</a></td>';
				echo '</tr>';
			}
		} else {
			echo '<tr><td colspan="11">'.esc_html__( 'Brak danych', 'modern-estates-table' ).'</td></tr>';
		}

		echo '</tbody></table></div>';
	}

	public function render_form() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }

		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$item = $id ? $this->get_property( $id ) : null;

		$defaults = (object) [
			'house_number' => '',
			'area' => '',
			'balcony_area' => '',
			'garden_area' => '',
			'rooms' => '',
			'price' => '',
			'price_per_m2' => '',
			'offer_info' => '',
			'status' => 'Dostepna',
			'card_url' => '',
		];
		if ( ! $item ) { $item = $defaults; }

		echo '<div class="wrap"><h1>'. ( $id ? esc_html__( 'Edytuj', 'modern-estates-table' ) : esc_html__( 'Dodaj', 'modern-estates-table' ) ) .'</h1>';

		echo '<form method="post" action="'.esc_url( admin_url( 'admin-post.php' ) ).'">';
		wp_nonce_field( 'met_save_property', 'met_nonce' );
		echo '<input type="hidden" name="action" value="met_save_property">';
		echo '<input type="hidden" name="id" value="'.esc_attr( $id ).'">';

		echo '<table class="form-table" role="presentation"><tbody>';

		$this->field_text( 'house_number', __( 'Numer domu (ID)', 'modern-estates-table' ), $item->house_number, true );
		$this->field_number( 'area', __( 'Powierzchnia', 'modern-estates-table' ), $item->area );
		$this->field_number( 'balcony_area', __( 'Powierzchnia balkonu', 'modern-estates-table' ), $item->balcony_area );
		$this->field_number( 'garden_area', __( 'Ogród', 'modern-estates-table' ), $item->garden_area );
		$this->field_number( 'rooms', __( 'Ilość pokoi', 'modern-estates-table' ), $item->rooms, 0, 20, 1 );
		$this->field_number( 'price', __( 'Cena', 'modern-estates-table' ), $item->price, 0, 999999999 );
		$this->field_number( 'price_per_m2', __( 'Cena za m2', 'modern-estates-table' ), $item->price_per_m2, 0, 999999999 );
		$this->field_textarea( 'offer_info', __( 'Oferta (szczegóły do pop-upu)', 'modern-estates-table' ), $item->offer_info );
		$this->field_select( 'status', __( 'Status', 'modern-estates-table' ), [ 'Dostepna', 'Zarezerwowana' ], $item->status );
		$this->field_text( 'card_url', __( 'Karta mieszkania (URL PDF)', 'modern-estates-table' ), $item->card_url );

		echo '</tbody></table>';

		submit_button( $id ? __( 'Zapisz', 'modern-estates-table' ) : __( 'Dodaj', 'modern-estates-table' ) );
		echo '</form></div>';
	}

	private function field_text( $name, $label, $value, $required = false ) {
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input name="%1$s" id="%1$s" type="text" class="regular-text" value="%3$s" %4$s></td></tr>',
			esc_attr( $name ), esc_html( $label ), esc_attr( $value ), $required ? 'required' : ''
		);
	}
	private function field_textarea( $name, $label, $value ) {
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><textarea name="%1$s" id="%1$s" rows="5" class="large-text">%3$s</textarea></td></tr>',
			esc_attr( $name ), esc_html( $label ), esc_textarea( $value )
		);
	}
	private function field_number( $name, $label, $value, $min = 0, $max = 999999, $step = '0.01' ) {
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input name="%1$s" id="%1$s" type="number" step="%5$s" min="%3$s" max="%4$s" value="%6$s" class="regular-text"></td></tr>',
			esc_attr( $name ), esc_html( $label ), esc_attr( $min ), esc_attr( $max ), esc_attr( $step ), esc_attr( $value )
		);
	}
	private function field_select( $name, $label, $options, $selected ) {
		echo '<tr><th scope="row"><label for="'.esc_attr( $name ).'">'.esc_html( $label ).'</label></th><td><select name="'.esc_attr( $name ).'" id="'.esc_attr( $name ).'">';
		foreach ( $options as $opt ) {
			printf( '<option value="%1$s" %2$s>%1$s</option>', esc_attr( $opt ), selected( $selected, $opt, false ) );
		}
		echo '</select></td></tr>';
	}

	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Forbidden' ); }
		check_admin_referer( 'met_save_property', 'met_nonce' );

		global $wpdb; DB::init_names();

		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		$data = [
			'house_number' => sanitize_text_field( $_POST['house_number'] ?? '' ),
			'area'         => isset( $_POST['area'] ) ? (float) $_POST['area'] : 0,
			'balcony_area' => isset( $_POST['balcony_area'] ) ? (float) $_POST['balcony_area'] : 0,
			'garden_area'  => isset( $_POST['garden_area'] ) ? (float) $_POST['garden_area'] : 0,
			'rooms'        => isset( $_POST['rooms'] ) ? absint( $_POST['rooms'] ) : 0,
			'price'        => isset( $_POST['price'] ) ? (float) $_POST['price'] : 0,
			'price_per_m2' => isset( $_POST['price_per_m2'] ) ? (float) $_POST['price_per_m2'] : 0,
			'offer_info'   => wp_kses_post( $_POST['offer_info'] ?? '' ),
			'status'       => in_array( $_POST['status'] ?? 'Dostepna', [ 'Dostepna', 'Zarezerwowana' ], true ) ? $_POST['status'] : 'Dostepna',
			'card_url'     => esc_url_raw( $_POST['card_url'] ?? '' ),
		];

		if ( $id ) {
			// Sprawdź wcześniejszą cenę dla historii
			$prev_price = (float) $wpdb->get_var( $wpdb->prepare( "SELECT price FROM ".DB::$table_properties." WHERE id=%d", $id ) );
			$wpdb->update( DB::$table_properties, $data, [ 'id' => $id ] );
			if ( (float) $data['price'] !== $prev_price ) {
				$wpdb->insert( DB::$table_price_history, [
					'property_id' => $id,
					'price'       => (float) $data['price'],
					'changed_at'  => current_time( 'mysql' ),
				] );
			}
		} else {
			$wpdb->insert( DB::$table_properties, $data );
			$new_id = (int) $wpdb->insert_id;
			if ( $new_id && (float) $data['price'] > 0 ) {
				$wpdb->insert( DB::$table_price_history, [
					'property_id' => $new_id,
					'price'       => (float) $data['price'],
					'changed_at'  => current_time( 'mysql' ),
				] );
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=met_properties&updated=1' ) );
		exit;
	}

	public function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Forbidden' ); }
		check_admin_referer( 'met_delete_property' );
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( $id ) {
			global $wpdb; DB::init_names();
			$wpdb->delete( DB::$table_properties, [ 'id' => $id ] );
			$wpdb->delete( DB::$table_price_history, [ 'property_id' => $id ] );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=met_properties&updated=1' ) );
		exit;
	}
}
