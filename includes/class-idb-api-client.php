<?php
/**
 * Cliente da API MGDI: cache, timeout curto, verificação de status e disjuntor.
 *
 * Sem hooks nem efeitos colaterais no construtor. Obtido por IDB_Plugin::instance()->api().
 *
 * @package Fichas_IDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cliente da API MGDI.
 */
final class IDB_Api_Client {

    /** Tempo de cache de uma ficha encontrada e da lista de indicadores. */
    const TTL = 12 * HOUR_IN_SECONDS;

    /** Tempo em que a API é dada como fora do ar após uma falha (disjuntor). */
    const DOWN_TTL = 5 * MINUTE_IN_SECONDS;

    /** Transient do disjuntor (único para todas as requisições). */
    const DOWN_KEY = 'idb_api_down';

    /** Opção com a geração do cache; incrementá-la invalida todas as chaves. */
    const GEN_OPTION = 'idb_cache_generation';

    /** Transient usado antes da Fase 3 (apagado na limpeza do cache). */
    const LEGACY_LIST_KEY = 'api_lista_indicadores';

    /** Timeout das requisições, em segundos. */
    const TIMEOUT = 8;

    /** Código da tag RIPSA no MGDI. */
    const RIPSA_TAG = '21';

    /**
     * URL base da API, com barra final.
     *
     * @var string
     */
    private $base_url;

    /**
     * Guarda a URL base; não registra hooks.
     *
     * @param string $base_url URL base da API MGDI.
     */
    public function __construct( $base_url ) {
        $this->base_url = trailingslashit( (string) $base_url );
    }

    /**
     * Dados de uma ficha.
     *
     * @param string $code Código da ficha (já validado pelo template).
     * @return array|null|WP_Error Dados; null se a ficha não existe; WP_Error se a API falhou.
     */
    public function indicador( $code ) {
        return $this->request(
            'indicador/' . rawurlencode( $code ) . '?format=html',
            function ( $data ) {
                return ! empty( $data['tituloCompleto'] ) ? true : null;
            }
        );
    }

    /**
     * Indicadores de uma categoria (lista inteira da tag RIPSA em cache, filtrada por descrição).
     *
     * @param string $api_label Descrição da categoria na API (ex.: 'RIPSA - Mortalidade').
     * @return array|WP_Error Indicadores (talvez vazio); WP_Error se a API falhou ou a resposta veio sem 'Tags'.
     */
    public function lista_indicadores( $api_label ) {
        $data = $this->request(
            'tag-categoria/' . self::RIPSA_TAG . '?ativo=true',
            function ( $data ) {
                return isset( $data['Tags'] ) && is_array( $data['Tags'] );
            }
        );

        if ( ! is_array( $data ) ) {
            // A lista sempre existe: "não existe" (404) também é falha aqui.
            return is_wp_error( $data ) ? $data : $this->unavailable();
        }

        foreach ( $data['Tags'] as $tag ) {
            if ( isset( $tag['descricao'] ) && trim( $tag['descricao'] ) === trim( $api_label )
                && isset( $tag['Indicadores'] ) && is_array( $tag['Indicadores'] ) ) {
                return $tag['Indicadores'];
            }
        }
        return array();
    }

    /**
     * Invalida todo o cache da API (nova geração), desliga o disjuntor e apaga o transient legado.
     */
    public static function flush_cache() {
        update_option( self::GEN_OPTION, self::generation() + 1, true );
        delete_transient( self::DOWN_KEY );
        delete_transient( self::LEGACY_LIST_KEY );
    }

    /**
     * Faz a requisição com cache.
     *
     * @param string   $path     Caminho relativo à URL base.
     * @param callable $validate Recebe os dados decodificados; true = válidos (cacheia),
     *                           null = "não existe" (sem cache), false = resposta inválida (falha).
     * @return array|null|WP_Error
     */
    private function request( $path, $validate ) {
        $url = $this->base_url . $path;
        $key = 'idb_' . self::generation() . '_' . md5( $url );

        $cached = get_transient( $key );
        if ( is_array( $cached ) ) {
            return $cached;
        }

        // Disjuntor: a API falhou há pouco; não tenta de novo até expirar.
        if ( false !== get_transient( self::DOWN_KEY ) ) {
            return $this->unavailable();
        }

        $response = wp_remote_get( $url, array( 'timeout' => self::TIMEOUT ) );
        $status   = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

        if ( 404 === $status ) {
            return null;
        }

        $data  = 200 === $status ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
        $valid = is_array( $data ) ? call_user_func( $validate, $data ) : false;

        if ( null === $valid ) {
            return null;
        }

        if ( true !== $valid ) {
            set_transient( self::DOWN_KEY, 1, self::DOWN_TTL );
            return $this->unavailable();
        }

        set_transient( $key, $data, self::TTL );
        return $data;
    }

    /**
     * Erro padrão de API indisponível.
     *
     * @return WP_Error
     */
    private function unavailable() {
        return new WP_Error( 'idb_api_unavailable', 'A API de fichas está temporariamente indisponível.' );
    }

    /**
     * Geração atual do cache.
     *
     * @return int
     */
    private static function generation() {
        return max( 1, (int) get_option( self::GEN_OPTION, 1 ) );
    }
}
