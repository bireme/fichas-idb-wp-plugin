<?php
/*
Plugin Name: Fichas de Qualificação do Indicador (FQI)
Plugin URI: https://github.com/bireme/fichas-idb-wp-plugin/
Description: FQI RIPSA WordPress plugin
Author: BIREME/OPAS/OMS
Version: 2.0
*/

defined( 'ABSPATH' ) || exit;

define('IDB_VERSION', '2.0' );
define('IDB_PLUGIN_PATH',  plugin_dir_path(__FILE__) );
define('IDB_PLUGIN_URL',   plugin_dir_url(__FILE__) );
define('IDB_PLUGIN_DIR',   plugin_basename( IDB_PLUGIN_PATH ) );

require_once(IDB_PLUGIN_PATH . '/settings.php');
require_once(IDB_PLUGIN_PATH . '/template-functions.php');

if(!class_exists('IDB_Plugin')) {
    class IDB_Plugin {

        private $plugin_slug = 'fichas-idb';
        private $default_api_url = 'http://mgdi-api:8001/api/';
        private $ripsa_tag_code = '21'; // Código da categoria Ripsa

        /**
         * Folhas de estilo de terceiros servidas pelo jsDelivr, com hash SRI (sha384) do arquivo exato.
         * A versão fica na URL; ao trocar a versão, recalcular o hash.
         */
        const CDN_STYLES = array(
            'idb-bootstrap'   => array(
                'src'       => 'https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css',
                'integrity' => 'sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm',
            ),
            'idb-katex'       => array(
                'src'       => 'https://cdn.jsdelivr.net/npm/katex@0.16.22/dist/katex.min.css',
                'integrity' => 'sha384-5TcZemv2l/9On385z///+d7MSYlvIEw9FuZTIdZ14vJLqWphw7e7ZPuOiCHJcFCP',
            ),
            'idb-fontawesome' => array(
                'src'       => 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css',
                'integrity' => 'sha384-nRgPTkuX86pH8yjPJUAFuASXQSSl2/bBUiNV47vSYpKFxHJhbcrGnmlYpYJMeD7a',
            ),
        );

        /**
         * Construct the plugin object
         */
        public function __construct() {
            // register actions

            add_action( 'init', array(&$this, 'load_translation'));
            add_action( 'init', array(&$this, 'register_cdn_styles'));
            add_filter( 'style_loader_tag', array(&$this, 'add_sri_attributes'), 10, 2 );
            add_action( 'admin_menu', array(&$this, 'admin_menu'));
            add_action( 'plugins_loaded', array(&$this, 'plugin_init'));
            add_action( 'template_redirect', array(&$this, 'theme_redirect'));
            add_action( 'widgets_init', array(&$this, 'register_sidebars'));
            add_action( 'after_setup_theme', array(&$this, 'title_tag_setup'));
            add_filter( 'get_search_form', array(&$this, 'search_form'));
            add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), array(&$this, 'settings_link') );
            add_filter( 'document_title_separator', array(&$this, 'title_tag_sep') );
            add_filter( 'document_title_parts', array(&$this, 'theme_slug_render_title'));
            add_filter( 'wp_title', array(&$this, 'theme_slug_render_wp_title'));

        } // END public function __construct

        /**
         * Activate the plugin
         */
        public static function activate()
        {
            // Do nothing
        } // END public static function activate

        /**
         * Deactivate the plugin
         */
        public static function deactivate()
        {
            // Do nothing
        } // END public static function deactivate


        function load_translation(){
            // load internal plugin translations
            load_plugin_textdomain('idb', false,  IDB_PLUGIN_DIR . '/languages');
            // load plugin translations
            $site_language = strtolower(get_bloginfo('language'));
            $lang = substr($site_language,0,2);
        }

        function plugin_init() {
            $idb_config = get_option('idb_config');

            if ( $idb_config && $idb_config['plugin_slug'] != ''){
                $this->plugin_slug = $idb_config['plugin_slug'];
            }
        }

        /**
         * Get the current API URL from settings
         */
        private function get_api_url() {
            $idb_config = get_option('idb_config');
            return (!empty($idb_config['mgdi_api_url'])) ? $idb_config['mgdi_api_url'] : $this->default_api_url;
        }


        function admin_menu() {

            add_submenu_page( 'options-general.php', __('IDB Settings', 'idb'), __('IDB', 'idb'), 'manage_options', 'idb', 'IDB_page_admin');

            //call register settings function
            add_action( 'admin_init', array(&$this, 'register_settings') );

        }

        function theme_redirect() {
            global $wp, $idb_plugin_slug;
            $pagename = '';

            // Check if request contains plugin slug string
            $pos_slug = strpos($wp->request, $this->plugin_slug);
            if ($pos_slug !== false) {
                $pagename = substr($wp->request, $pos_slug);
            }

            if (is_404() && $pos_slug !== false) {
                $idb_plugin_slug = $this->plugin_slug;

                add_action('wp_enqueue_scripts', array(&$this, 'page_template_styles_scripts'));
                // Prioridade alta: roda depois que tema e outros plugins enfileiraram seus estilos.
                add_action('wp_enqueue_scripts', array(&$this, 'enqueue_fontawesome_fallback'), 100);

                if ($this->startsWith($pagename, $this->plugin_slug)) {
                    if ($pagename == $this->plugin_slug) {
                        $template = IDB_PLUGIN_PATH . '/template/indicadores.php'; // Mude isso para a página inicial desejada
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-listas') {
                        $template = IDB_PLUGIN_PATH . '/template/listas.php';
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-demografico') {
                        $template = IDB_PLUGIN_PATH . '/template/cat-demografico.php';
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-socioeconomicos') {
                        $template = IDB_PLUGIN_PATH . '/template/cat-socioeconomicos.php';
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-mortalidade') {
                        $template = IDB_PLUGIN_PATH . '/template/cat-mortalidade.php';
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-morbidade') {
                        $template = IDB_PLUGIN_PATH . '/template/cat-morbidade.php';
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-cobertura') {
                        $template = IDB_PLUGIN_PATH . '/template/cat-cobertura.php';
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-recursos') {
                        $template = IDB_PLUGIN_PATH . '/template/cat-recursos.php';
                    } elseif ($pagename == $this->plugin_slug . '/indicadores-fatores-risco-protecao') {
                        $template = IDB_PLUGIN_PATH . '/template/cat-fatores-risco-protecao.php';
                    // Verifica se a pagina termina com a string 'ficha'
                    } elseif ( substr($pagename, -strlen('ficha')) === 'ficha') {
                        $template = IDB_PLUGIN_PATH . '/template/ficha.php';
                    } else {
                        $template = IDB_PLUGIN_PATH . '/template/detail.php';
                    }
                    // Force status to 200 - OK
                    status_header(200);

                    // Redirect to page and finish execution
                    include($template);
                    die();
                }
            }
        }

        function register_sidebars(){
            $args = array(
                'name' => 'IDB Sidebar',
                'id'   => 'idb-home',
                'description' => __('IDB Area', 'idb'),
                'before_widget' => '<section id="%1$s" class="row-fluid widget %2$s">',
                'after_widget'  => '</section>',
                'before_title'  => '<h2 class="widgettitle">',
                'after_title'   => '</h2>',
            );
            register_sidebar( $args );

            $args2 = array(
                'name' => 'IDB Header',
                'id'   => 'idb-header',
                'description' => __('IDB Header', 'idb'),
                'before_widget' => '<section id="%1$s" class="row-fluid widget %2$s">',
                'after_widget'  => '</section>',
                'before_title'  => '<header class="row-fluid border-bottom marginbottom15"><h1 class="h1-header">',
                'after_title'   => '</h1></header>',
            );
            register_sidebar( $args2 );
        }

        function title_tag_sep(){
            return '|';
        }

        function theme_slug_render_title($title) {
            global $wp, $idb_plugin_title;
            $pagename = '';

            // check if request contains plugin slug string
            $pos_slug = strpos($wp->request, $this->plugin_slug);
            if ( $pos_slug !== false ){
                $pagename = substr($wp->request, $pos_slug);
            }

            if ( is_404() && $pos_slug !== false ){
                $idb_config = get_option('idb_config');

                if ( function_exists( 'pll_the_languages' ) ) {
                    $current_lang = pll_current_language();
                    $idb_plugin_title = $idb_config['plugin_title_' . $current_lang];
                }else{
                    $idb_plugin_title = $idb_config['plugin_title'];
                }
                $title['title'] = $idb_plugin_title . " | " . get_bloginfo('name');
            }

            return $title;
        }

        function theme_slug_render_wp_title($title) {
            global $wp, $idb_plugin_title;
            $pagename = '';

            // check if request contains plugin slug string
            $pos_slug = strpos($wp->request, $this->plugin_slug);
            if ( $pos_slug !== false ){
                $pagename = substr($wp->request, $pos_slug);
            }

            if ( is_404() && $pos_slug !== false ){
                $idb_config = get_option('idb_config');

                if ( function_exists( 'pll_the_languages' ) ) {
                    $current_lang = pll_current_language();
                    $idb_plugin_title = $idb_config['plugin_title_' . $current_lang];
                }else{
                    $idb_plugin_title = $idb_config['plugin_title'];
                }

                if ( $idb_plugin_title )
                    $title = $idb_plugin_title . ' | ';
                else
                    $title = '';
            }

            return $title;
        }

        function title_tag_setup() {
            add_theme_support('title-tag');
        }

        function page_title(){
            global $wp;
            $pagename = $wp->query_vars["pagename"];

            if ( strpos($pagename, $this->plugin_slug) === 0 ) { //pagename starts with plugin slug
                return __('IDB', 'idb') . ' | ';
            }
        }

        function search_form( $form ) {
            global $wp;
            $pagename = $wp->query_vars["pagename"];

            if ($pagename == $this->plugin_slug || preg_match('/detail\//', $pagename)) {
                $form = preg_replace('/action="([^"]*)"(.*)/','action="' . home_url($this->plugin_slug) . '"',$form);
            }

            return $form;
        }

        function page_template_styles_scripts(){
            $style_css         = 'template/css/style.css';
            $accessibility_css = 'template/css/accessibility.css';
            $functions_js      = 'template/js/functions.js';

            wp_enqueue_style( 'idb-bootstrap' );
            wp_enqueue_style( 'idb-style', IDB_PLUGIN_URL . $style_css, array( 'idb-bootstrap' ), filemtime( IDB_PLUGIN_PATH . $style_css ) );
            wp_enqueue_style( 'idb-accessibility', IDB_PLUGIN_URL . $accessibility_css, array(), filemtime( IDB_PLUGIN_PATH . $accessibility_css ) );
            wp_enqueue_style( 'idb-fonts', 'https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,900&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- fonte externa, sem versão.

            wp_enqueue_script( 'idb-functions', IDB_PLUGIN_URL . $functions_js, array( 'jquery' ), filemtime( IDB_PLUGIN_PATH . $functions_js ), true );
        }

        /**
         * Enfileira o Font Awesome do plugin só se o site ainda não carrega um.
         *
         * Em produção o tema/plugins (Font Awesome oficial, Elementor, accessibility-wp-plugin)
         * já fornecem o Font Awesome; carregar outro duplicaria o download.
         */
        function enqueue_fontawesome_fallback() {
            $site_handles = array( 'font-awesome-official', 'fontawesome', 'font-awesome', 'font-awesome-5-all', 'elementor-icons-fa-solid' );
            $site_has_fa  = false;
            foreach ( $site_handles as $handle ) {
                if ( wp_style_is( $handle, 'enqueued' ) ) {
                    $site_has_fa = true;
                    break;
                }
            }

            /**
             * Filtra se o plugin deve carregar o próprio Font Awesome (idb-fontawesome).
             *
             * @param bool $load Padrão: true se nenhum Font Awesome conhecido estiver enfileirado.
             */
            if ( apply_filters( 'idb_load_fontawesome', ! $site_has_fa ) ) {
                wp_enqueue_style( 'idb-fontawesome' );
            }
        }

        /**
         * Registra as folhas de estilo do jsDelivr (enfileiradas só nas páginas do plugin).
         */
        function register_cdn_styles() {
            foreach ( self::CDN_STYLES as $handle => $asset ) {
                wp_register_style( $handle, $asset['src'], array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- versão na URL do CDN.
            }
        }

        /**
         * Adiciona integrity (SRI) e crossorigin às tags <link> das folhas de estilo do jsDelivr.
         *
         * @param string $html   Tag <link> gerada pelo WordPress.
         * @param string $handle Handle da folha de estilo.
         * @return string
         */
        function add_sri_attributes( $html, $handle ) {
            if ( ! isset( self::CDN_STYLES[ $handle ] ) || false !== strpos( $html, 'integrity=' ) ) {
                return $html;
            }
            $attributes = sprintf( '<link integrity="%s" crossorigin="anonymous" ', esc_attr( self::CDN_STYLES[ $handle ]['integrity'] ) );
            return preg_replace( '/<link /', $attributes, $html, 1 );
        }

        function register_settings(){
            register_setting(
                'idb-settings-group',
                'idb_config',
                array(
                    'type'              => 'array',
                    'sanitize_callback' => array( $this, 'sanitize_settings' ),
                )
            );
        }

        /**
         * Sanitiza a opção idb_config: aceita apenas as chaves conhecidas e descarta o resto.
         *
         * @param mixed $input Valores enviados pelo formulário de configurações.
         * @return array Configuração sanitizada.
         */
        public function sanitize_settings( $input ) {
            if ( ! is_array( $input ) ) {
                return array();
            }

            $output = array();

            $slug                   = isset( $input['plugin_slug'] ) && is_scalar( $input['plugin_slug'] ) ? sanitize_title( $input['plugin_slug'] ) : '';
            $output['plugin_slug']  = '' !== $slug ? $slug : 'fichas-idb';

            $api_url                = isset( $input['mgdi_api_url'] ) && is_scalar( $input['mgdi_api_url'] ) ? trim( (string) $input['mgdi_api_url'] ) : '';
            $output['mgdi_api_url'] = '' !== $api_url ? esc_url_raw( trailingslashit( $api_url ) ) : '';

            foreach ( $input as $key => $value ) {
                if ( ! is_string( $key ) || ! is_scalar( $value ) ) {
                    continue;
                }
                if ( preg_match( '/^plugin_title(_[a-z]{2}(_[A-Za-z]{2})?)?$/', $key ) ) {
                    $output[ $key ] = sanitize_text_field( $value );
                } elseif ( preg_match( '/^home_url(_[a-z]{2}(_[A-Za-z]{2})?)?$/', $key ) ) {
                    $output[ $key ] = esc_url_raw( $value );
                }
            }

            return $output;
        }

        function settings_link($links) {
            $settings_link = '<a href="options-general.php?page=idb.php">Settings</a>';
            array_unshift($links, $settings_link);
            return $links;
        }

        function startsWith ($string, $startString) {
            $len = strlen($startString);
            return (substr($string, 0, $len) === $startString);
        }

        function fetch_api_indicador($indicator) {
            $api_url = $this->get_api_url() . 'indicador/' . rawurlencode( $indicator ) . '?format=html';
            $response = wp_remote_get($api_url, array('timeout' => 20));

            if (is_wp_error($response)) {
                return false;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return false;
            }

            return $data;
        }

        function fetch_api_lista_indicadores($categoria) {
            $cache_key = 'api_lista_indicadores'; // Gera uma chave única para o cache
            $cache_duration = 12 * HOUR_IN_SECONDS; // Define o tempo de cache em 12 horas
            $indicadores = [];

            // Verifica se os dados já estão no cache
            $data = get_transient($cache_key);

            if ($data === false) {
                // Se não houver dados no cache, faz a requisição à API
                $api_url = $this->get_api_url() . 'tag-categoria/' . $this->ripsa_tag_code . '?ativo=true';
                $response = wp_remote_get($api_url, array('timeout' => 20));

                if (!is_wp_error($response)) {

                    $body = wp_remote_retrieve_body($response);
                    $data = json_decode($body, true);

                    if (!empty($data) && isset($data['Tags'])) {
                        // Armazena os dados no cache
                        set_transient($cache_key, $data, $cache_duration);
                    }else{
                        // Se a resposta não contiver dados válidos, retorna um array vazio
                        return [];
                    }
               }
            }

            $tags = $data['Tags'] ?? [];
            foreach ($tags as $tag) {
                if (trim($tag['descricao']) == trim($categoria)) {
                    if (isset($tag['Indicadores']) && is_array($tag['Indicadores'])) {
                        $indicadores = $tag['Indicadores'];
                        break; // Encerra o loop após encontrar a categoria desejada
                    }
                }
            }
            return $indicadores;
        }

    } // END class IDB_Plugin
} // END if(!class_exists('IDB_Plugin'))

if(class_exists('IDB_Plugin'))
{
    // Installation and uninstallation hooks
    register_activation_hook(__FILE__, array('IDB_Plugin', 'activate'));
    register_deactivation_hook(__FILE__, array('IDB_Plugin', 'deactivate'));

    // Instantiate the plugin class
    $wp_plugin_template = new IDB_Plugin();
}

?>
