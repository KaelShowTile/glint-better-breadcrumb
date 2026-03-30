<?php
/**
 * Plugin Name: ST better Breadcrumb
 * Plugin URI: 
 * Description: Re-generate breadcrumb on single post page basing on browser flow。
 * Version: 1.0.0
 * Author: Kael
 * License: GPL v2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Dynamic_Breadcrumb_Builder {

    public function __construct() {
        // Register backend
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        // add frontend script
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_scripts' ) );
    }

    /**
     * Add backend setting page menu
     */
    public function add_settings_page() {
        add_options_page(
            'ST Breadcrumb setting',
            'ST Breadcrumb setting',
            'manage_options',
            'dynamic-breadcrumb-builder',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * register setting
     */
    public function register_settings() {
        register_setting( 'dbb_settings_group', 'dbb_breadcrumb_selector' );
        register_setting( 'dbb_settings_group', 'dbb_link_selector' );
        register_setting( 'dbb_settings_group', 'dbb_active_post_types' );
        register_setting( 'dbb_settings_group', 'dbb_active_archives' );
        register_setting( 'dbb_settings_group', 'dbb_active_templates' );
        register_setting( 'dbb_settings_group', 'dbb_active_archive_post_types' ); 
    }

    /**
     * render backend page
     */
    public function render_settings_page() {
        // get all public Post Types
        $post_types = get_post_types( array( 'public' => true ), 'objects' );
        // get all public Taxonomies
        $taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
        // get all page template
        $page_templates = wp_get_theme()->get_page_templates();

        $active_post_types = get_option( 'dbb_active_post_types', array( 'post', 'product' ) ) ?: array();
        $active_archives   = get_option( 'dbb_active_archives', array( 'category', 'product_cat' ) ) ?: array();
        $active_templates  = get_option( 'dbb_active_templates', array() ) ?: array();
        $active_archive_post_types = get_option( 'dbb_active_archive_post_types', array() ) ?: array();

        ?>
        <div class="wrap">
            <h1>Dynamic Breadcrumb Builder setting</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'dbb_settings_group' ); ?>
                <table class="form-table">
                    
                    <tr valign="top">
                        <th scope="row">Breadcrumb container CSS selector<br><small>(e.g. <code>.woocommerce-breadcrumb, #breadcrumbs</code>)</small></th>
                        <td>
                            <input type="text" name="dbb_breadcrumb_selector" value="<?php echo esc_attr( get_option('dbb_breadcrumb_selector', '.woocommerce-breadcrumb, #breadcrumbs, .yoast-breadcrumb') ); ?>" style="width: 400px;" />
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Archive Post/Product premalink CSS selector<br><small>(e.g. <code>.products a.woocommerce-LoopProduct-link, article .entry-title a</code>)</small></th>
                        <td>
                            <input type="text" name="dbb_link_selector" value="<?php echo esc_attr( get_option('dbb_link_selector', '.products a.woocommerce-LoopProduct-link, .site-main article a') ); ?>" style="width: 400px;" />
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Actived Post Types</th>
                        <td>
                            <?php foreach ( $post_types as $pt ) : ?>
                                <label style="margin-right: 15px;">
                                    <input type="checkbox" name="dbb_active_post_types[]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( in_array( $pt->name, $active_post_types ) ); ?> />
                                    <?php echo esc_html( $pt->label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Actived Archives</th>
                        <td>
                            <?php foreach ( $taxonomies as $tax ) : ?>
                                <label style="display:inline-block; width:200px; margin-bottom:5px;">
                                    <input type="checkbox" name="dbb_active_archives[]" value="<?php echo esc_attr( $tax->name ); ?>" <?php checked( in_array( $tax->name, $active_archives ) ); ?> />
                                    <?php echo esc_html( $tax->label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Actived Page Templates</th>
                        <td>
                            <?php if ( empty($page_templates) ) : ?>
                                <p>No page template found.</p>
                            <?php else : ?>
                                <?php foreach ( $page_templates as $file => $name ) : ?>
                                    <label style="display:block; margin-bottom:5px;">
                                        <input type="checkbox" name="dbb_active_templates[]" value="<?php echo esc_attr( $file ); ?>" <?php checked( in_array( $file, $active_templates ) ); ?> />
                                        <?php echo esc_html( $name ); ?> (<?php echo esc_html( $file ); ?>)
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Actived Page Templates</th>
                        <td>
                            <?php if ( empty($page_templates) ) : ?>
                                <p>No post template found</p>
                            <?php else : ?>
                                <?php foreach ( $page_templates as $file => $name ) : ?>
                                    <label style="display:block; margin-bottom:5px;">
                                        <input type="checkbox" name="dbb_active_templates[]" value="<?php echo esc_attr( $file ); ?>" <?php checked( in_array( $file, $active_templates ) ); ?> />
                                        <?php echo esc_html( $name ); ?> (<?php echo esc_html( $file ); ?>)
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                    </tr>

                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Load JS in frontend
     */
    public function enqueue_frontend_scripts() {
        $active_post_types = get_option( 'dbb_active_post_types', array( 'post', 'product' ) ) ?: array();
        $active_archives   = get_option( 'dbb_active_archives', array( 'category', 'product_cat' ) ) ?: array();
        $active_templates  = get_option( 'dbb_active_templates', array() ) ?: array();
        $active_archive_post_types = get_option( 'dbb_active_archive_post_types', array() ) ?: array();

        $is_target_archive = false;
        $is_target_singular = false;

        // Check if the Archive/Page Template is actived
        if ( is_archive() || is_category() || is_tax() || is_tag() ) {
            $queried_obj = get_queried_object();
            if ( isset( $queried_obj->taxonomy ) && in_array( $queried_obj->taxonomy, $active_archives ) ) {
                $is_target_archive = true;
            }
        } elseif ( is_page() && ! empty( $active_templates ) ) {
            $current_template = get_page_template_slug();
            if ( in_array( $current_template, $active_templates ) ) {
                $is_target_archive = true;
            }
        }elseif ( is_singular( $active_archive_post_types ) ) {
            $is_target_archive = true;
        }

        // Check iof the Singular is actived
        if ( is_singular( $active_post_types ) && ! is_singular( $active_archive_post_types ) ) {
            $is_target_singular = true;
        }

        if ( ! $is_target_archive && ! $is_target_singular ) {
            return;
        }

        wp_enqueue_script(
            'dbb-frontend-script',
            plugin_dir_url( __FILE__ ) . 'assets/js/dbb-frontend.js',
            array(),
            '1.0.0',
            true
        );

        // localize JS
        wp_localize_script( 'dbb-frontend-script', 'dbbData', array(
            'breadcrumbSelector' => get_option( 'dbb_breadcrumb_selector', '.woocommerce-breadcrumb, #breadcrumbs' ),
            'linkSelector'       => get_option( 'dbb_link_selector', '.products a.woocommerce-LoopProduct-link' ),
            'isArchive'          => $is_target_archive,
            'isSingular'         => $is_target_singular,
            'currentUrl'         => home_url( $_SERVER['REQUEST_URI'] )
        ));
    }
}

new Dynamic_Breadcrumb_Builder();
