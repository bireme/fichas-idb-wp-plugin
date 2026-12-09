<?php
/**
 * Roteamento das páginas do plugin por rewrite rules.
 *
 * @package Fichas_IDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rotas do plugin: home ({slug}), categoria ({slug}/{categoria}) e ficha ({slug}/{categoria}/ficha?code=…).
 *
 * As regras gravam as query vars idb_page e idb_cat; a categoria é validada contra idb_get_categorias()
 * (desconhecida → 404 do tema) e o template é escolhido em template_include.
 */
final class IDB_Router {

    /**
     * Página (idb_page) → arquivo em template/.
     */
    const PAGES = array(
        'home'      => 'indicadores.php',
        'categoria' => 'categoria.php',
        'ficha'     => 'ficha.php',
    );

    /**
     * Slug configurado (primeiro segmento das URLs do plugin).
     *
     * @var string
     */
    private $slug;

    /**
     * Página do plugin na requisição atual (chave de PAGES) ou '' se não for página do plugin.
     *
     * @var string
     */
    private $page = '';

    /**
     * Requisição com idb_page, mas categoria desconhecida (vai para o 404).
     *
     * @var bool
     */
    private $invalid = false;

    /**
     * Categoria da requisição (item de idb_get_categorias()) ou null.
     *
     * @var array|null
     */
    private $categoria = null;

    /**
     * Slug da categoria da requisição.
     *
     * @var string
     */
    private $categoria_slug = '';

    /**
     * Construtor.
     *
     * @param string $slug Slug do plugin (já sanitizado nas configurações).
     */
    public function __construct( $slug ) {
        $this->slug = (string) $slug;
    }

    /**
     * Registra os hooks do roteamento.
     */
    public function hooks() {
        add_action( 'init', array( $this, 'add_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
        add_action( 'parse_query', array( $this, 'parse_query' ) );
        add_filter( 'posts_pre_query', array( $this, 'posts_pre_query' ), 10, 2 );
        add_filter( 'pre_handle_404', array( $this, 'pre_handle_404' ) );
        add_filter( 'redirect_canonical', array( $this, 'redirect_canonical' ) );
        add_filter( 'template_include', array( $this, 'template_include' ), 99 );
    }

    /**
     * Slug do plugin.
     *
     * @return string
     */
    public function slug() {
        return $this->slug;
    }

    /**
     * Página do plugin na requisição atual ('home', 'categoria', 'ficha' ou '').
     *
     * @return string
     */
    public function page() {
        return $this->page;
    }

    /**
     * Categoria da requisição atual (item de idb_get_categorias()) ou null.
     *
     * @return array|null
     */
    public function categoria() {
        return $this->categoria;
    }

    /**
     * Slug da categoria da requisição atual ('' na home).
     *
     * @return string
     */
    public function categoria_slug() {
        return $this->categoria_slug;
    }

    /**
     * Se a requisição atual é uma página válida do plugin (disponível a partir de parse_query).
     *
     * @return bool
     */
    public function is_plugin_request() {
        return '' !== $this->page;
    }

    /**
     * Regras de reescrita (no topo, antes das regras de posts e páginas).
     * A regra da ficha vem antes da regra de categoria.
     */
    public function add_rewrite_rules() {
        $slug = preg_quote( $this->slug, '#' );

        add_rewrite_rule( '^' . $slug . '/?$', 'index.php?idb_page=home', 'top' );
        add_rewrite_rule( '^' . $slug . '/([^/]+)/ficha/?$', 'index.php?idb_page=ficha&idb_cat=$matches[1]', 'top' );
        add_rewrite_rule( '^' . $slug . '/([^/]+)/?$', 'index.php?idb_page=categoria&idb_cat=$matches[1]', 'top' );
    }

    /**
     * Registra as query vars do plugin.
     *
     * @param array $vars Query vars públicas.
     * @return array
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'idb_page';
        $vars[] = 'idb_cat';
        return $vars;
    }

    /**
     * Identifica a página do plugin na consulta principal e valida a categoria.
     *
     * @param WP_Query $query Consulta.
     */
    public function parse_query( $query ) {
        global $wp;

        if ( ! $query->is_main_query() ) {
            return;
        }

        // Só URLs que casaram com uma regra do plugin: ?idb_page=… na query string de outra URL é ignorado.
        if ( ! isset( $wp->matched_query ) || 0 !== strpos( (string) $wp->matched_query, 'idb_page=' ) ) {
            return;
        }

        $page = $query->get( 'idb_page' );
        if ( ! is_string( $page ) || ! isset( self::PAGES[ $page ] ) ) {
            return;
        }

        // Não é a listagem de posts do blog (senão o WordPress trataria como home/blog).
        $query->is_home = false;

        if ( 'home' !== $page ) {
            $slug      = $query->get( 'idb_cat' );
            $categoria = is_string( $slug ) ? idb_get_categoria( $slug ) : null;
            if ( ! $categoria ) {
                // Categoria desconhecida: sem posts e sem is_home, WP::handle_404() responde 404 com o template do tema.
                $this->invalid = true;
                return;
            }
            $this->categoria      = $categoria;
            $this->categoria_slug = $slug;
        }

        $this->page    = $page;
        $query->is_404 = false;
    }

    /**
     * Evita a consulta de posts da consulta principal nas URLs do plugin.
     *
     * @param array|null $posts Posts (null = consultar o banco).
     * @param WP_Query   $query Consulta.
     * @return array|null
     */
    public function posts_pre_query( $posts, $query ) {
        if ( $query->is_main_query() && ( $this->is_plugin_request() || $this->invalid ) ) {
            return array();
        }
        return $posts;
    }

    /**
     * Nas páginas do plugin, impede o 404 por falta de posts (status 200; a ficha e o 503 ajustam no template).
     *
     * @param bool $preempt Valor do filtro.
     * @return bool
     */
    public function pre_handle_404( $preempt ) {
        return $this->is_plugin_request() ? true : $preempt;
    }

    /**
     * Sem redirecionamento canônico nas URLs do plugin: com e sem barra final respondem como estão,
     * e o 404 de categoria desconhecida não "adivinha" um post parecido.
     *
     * @param string|false $redirect_url URL de destino.
     * @return string|false
     */
    public function redirect_canonical( $redirect_url ) {
        return ( $this->is_plugin_request() || $this->invalid ) ? false : $redirect_url;
    }

    /**
     * Template do plugin para a página atual.
     *
     * @param string $template Template escolhido pelo tema.
     * @return string
     */
    public function template_include( $template ) {
        if ( ! $this->is_plugin_request() ) {
            return $template;
        }
        return IDB_PLUGIN_PATH . 'template/' . self::PAGES[ $this->page ];
    }
}
