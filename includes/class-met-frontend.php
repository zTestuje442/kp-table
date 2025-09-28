<?php
namespace MET;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Frontend {

    public function __construct() {
        add_shortcode( 'estates_table', [ $this, 'shortcode' ] );
        // wyższy priorytet, by CSS/JS wtyczki ładowały się po motywie/Elementorze
        add_action( 'wp_enqueue_scripts', [ $this, 'assets' ], 99 );

        // AJAX: historia ceny
        add_action( 'wp_ajax_met_get_price_history', [ $this, 'ajax_price_history' ] );
        add_action( 'wp_ajax_nopriv_met_get_price_history', [ $this, 'ajax_price_history' ] );

        // AJAX: oferta
        add_action( 'wp_ajax_met_get_offer_info', [ $this, 'ajax_offer_info' ] );
        add_action( 'wp_ajax_nopriv_met_get_offer_info', [ $this, 'ajax_offer_info' ] );
    }

    public function assets() {
        wp_enqueue_style( 'met-frontend', MET_PLUGIN_URL . 'assets/css/frontend.css', [], MET_VERSION );
        wp_enqueue_script( 'met-frontend', MET_PLUGIN_URL . 'assets/js/frontend.js', [ 'jquery' ], MET_VERSION, true );
        wp_localize_script( 'met-frontend', 'MET_AJAX', [
            'url'   => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'met_frontend_nonce' ),
        ] );
    }

    public function shortcode( $atts = [] ) {
        global $wpdb; DB::init_names();

        // Dane do tabeli
        $items = $wpdb->get_results( "SELECT * FROM " . DB::$table_properties . " ORDER BY created_at DESC" );

        // Statystyki do suwaków ceny
        $stats = $wpdb->get_row( "SELECT MIN(price) AS min_price, MAX(price) AS max_price FROM " . DB::$table_properties );
        $min_price = isset( $stats->min_price ) ? (float) $stats->min_price : 0;
        $max_price = isset( $stats->max_price ) ? (float) $stats->max_price : 0;

        ob_start();
        ?>
        <div class="met-table-wrap">

            <!-- FILTRY -->
            <div class="met-filters">
  <div class="met-filter met-filter--price">
    <label><?php esc_html_e('Cena do:', 'modern-estates-table'); ?>
      <span id="met-price-max-label"><?php echo esc_html( number_format_i18n( $max_price, 2 ) ); ?> zł</span>
    </label>
    <input id="met-price-max" type="range"
           min="<?php echo esc_attr( $min_price ); ?>"
           max="<?php echo esc_attr( $max_price ); ?>"
           step="1"
           value="<?php echo esc_attr( $max_price ); ?>">
  </div>

  <div class="met-filter met-filter--cols">
    <input id="met-filter-house" type="text" placeholder="<?php esc_attr_e('Numer domu', 'modern-estates-table'); ?>">
    <input id="met-filter-rooms" type="text" placeholder="<?php esc_attr_e('Liczba pokoi', 'modern-estates-table'); ?>">
  </div>

  <div class="met-filter met-filter--status">
    <label for="met-filter-status"><?php esc_html_e('Dostępność:', 'modern-estates-table'); ?></label>
    <select id="met-filter-status">
      <option value="all"><?php esc_html_e('Wszystkie', 'modern-estates-table'); ?></option>
      <option value="Dostepna"><?php esc_html_e('Dostępna', 'modern-estates-table'); ?></option>
      <option value="Zarezerwowana"><?php esc_html_e('Zarezerwowana', 'modern-estates-table'); ?></option>
    </select>
  </div>
</div>

            <!-- TABELA -->
            <table class="met-table" id="met-estates-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Numer domu', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Powierzchnia', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Pow. balkonu', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Ogród', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Ilość pokoi', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Cena', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Cena/m2', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Oferta', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Status', 'modern-estates-table'); ?></th>
                        <th><?php esc_html_e('Karta mieszkania', 'modern-estates-table'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( $items ) :
                    foreach ( $items as $it ) : ?>
                        <tr
                            data-price="<?php echo esc_attr( (float) $it->price ); ?>"
                            data-price-m2="<?php echo esc_attr( (float) $it->price_per_m2 ); ?>"
                            data-status="<?php echo esc_attr( $it->status ); ?>"
                            data-house="<?php echo esc_attr( $it->house_number ); ?>"
                            data-rooms="<?php echo esc_attr( $it->rooms ); ?>"
                        >
                            <td data-col="<?php esc_attr_e('Numer domu', 'modern-estates-table'); ?>"><?php echo esc_html( $it->house_number ); ?></td>
                            <td data-col="<?php esc_attr_e('Powierzchnia', 'modern-estates-table'); ?>"><?php echo esc_html( number_format_i18n( $it->area, 2 ) ); ?> m2</td>
                            <td data-col="<?php esc_attr_e('Pow. balkonu', 'modern-estates-table'); ?>"><?php echo esc_html( number_format_i18n( $it->balcony_area, 2 ) ); ?> m2</td>
                            <td data-col="<?php esc_attr_e('Ogród', 'modern-estates-table'); ?>"><?php echo esc_html( number_format_i18n( $it->garden_area, 2 ) ); ?> m2</td>
                            <td data-col="<?php esc_attr_e('Ilość pokoi', 'modern-estates-table'); ?>"><?php echo esc_html( $it->rooms ); ?></td>
                            <td data-col="<?php esc_attr_e('Cena', 'modern-estates-table'); ?>">
                                <span class="met-price"><?php echo esc_html( number_format_i18n( $it->price, 2 ) ); ?> zł</span>
                                <button class="met-btn" data-met-price-history data-id="<?php echo esc_attr( $it->id ); ?>">
                                    <?php esc_html_e('Zobacz historię', 'modern-estates-table'); ?>
                                </button>
                            </td>
                            <td data-col="<?php esc_attr_e('Cena/m2', 'modern-estates-table'); ?>"><?php echo esc_html( number_format_i18n( $it->price_per_m2, 2 ) ); ?> zł</td>
                            <td data-col="<?php esc_attr_e('Oferta', 'modern-estates-table'); ?>">
                                <button class="met-btn" data-met-offer data-id="<?php echo esc_attr( $it->id ); ?>"><?php esc_html_e('Szczegóły', 'modern-estates-table'); ?></button>
                            </td>
                            <td data-col="<?php esc_attr_e('Status', 'modern-estates-table'); ?>">
                                <span class="met-status <?php echo $it->status === 'Dostepna' ? 'is-available' : 'is-reserved'; ?>">
                                    <?php echo esc_html( $it->status ); ?>
                                </span>
                            </td>
                            <td data-col="<?php esc_attr_e('Karta', 'modern-estates-table'); ?>">
                                <?php if ( $it->card_url ) : ?>
                                    <a class="met-card" href="<?php echo esc_url( $it->card_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e('Pobierz', 'modern-estates-table'); ?></a>
                                <?php else : ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach;
                else : ?>
                    <tr><td colspan="10"><?php esc_html_e('Brak danych', 'modern-estates-table'); ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <div class="met-modal" id="met-modal" aria-hidden="true">
                <div class="met-modal__overlay" data-met-close></div>
                <div class="met-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="met-modal-title">
                    <button class="met-modal__close" type="button" data-met-close>&times;</button>
                    <h3 id="met-modal-title"></h3>
                    <div class="met-modal__content"></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function ajax_price_history() {
        check_ajax_referer( 'met_frontend_nonce', 'nonce' );

        $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
        if ( ! $id ) { wp_send_json_error( [ 'message' => 'Brak ID' ], 400 ); }

        global $wpdb; DB::init_names();
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT price, changed_at FROM ".DB::$table_price_history." WHERE property_id=%d ORDER BY changed_at DESC", $id
        ), ARRAY_A );

        wp_send_json_success( [
            'title' => 'Historia ceny',
            'rows'  => $rows,
        ] );
    }

    public function ajax_offer_info() {
        check_ajax_referer( 'met_frontend_nonce', 'nonce' );

        $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
        if ( ! $id ) { wp_send_json_error( [ 'message' => 'Brak ID' ], 400 ); }

        global $wpdb; DB::init_names();
        $offer = $wpdb->get_var( $wpdb->prepare(
            "SELECT offer_info FROM ".DB::$table_properties." WHERE id=%d", $id
        ) );

        wp_send_json_success( [
            'title' => 'Szczegóły oferty',
            'html'  => wpautop( wp_kses_post( $offer ) ),
        ] );
    }
}
