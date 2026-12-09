<?php
/**
 * Fonte única das categorias de indicadores (home, páginas de categoria, links das fichas e citação).
 *
 * @package Fichas_IDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categorias de indicadores, na ordem em que aparecem na home.
 *
 * Chave: slug da URL da categoria (depois do slug do plugin). Cada item tem:
 * - prefixo:   prefixo dos códigos dos indicadores (ex.: DEM em DEM.1.01);
 * - api_label: descrição da categoria na API MGDI (filtro da lista de indicadores);
 * - nome:      nome exibido;
 * - icone:     arquivo em template/images/icons/;
 * - dimensoes: número da dimensão => nome.
 *
 * @return array
 */
function idb_get_categorias() {
    $categorias = array(
        'indicadores-demografico'            => array(
            'prefixo'   => 'DEM',
            'api_label' => 'RIPSA - Demográfico',
            'nome'      => 'Demográfico',
            'icone'     => 'demografico.png',
            'dimensoes' => array(
                1 => 'População',
                2 => 'Fecundidade e natalidade',
                3 => 'Mortalidade',
                4 => 'Cobertura dos sistemas de informações de nascidos vivos e de mortalidade do Ministério da Saúde',
            ),
        ),
        'indicadores-socioeconomicos'        => array(
            'prefixo'   => 'SOC',
            'api_label' => 'RIPSA - Socioeconômico',
            'nome'      => 'Socioeconômico',
            'icone'     => 'socioeconomico.png',
            'dimensoes' => array(
                1 => 'Educação',
                2 => 'Ocupação da força de trabalho',
                3 => 'Renda',
                4 => 'Saneamento',
                5 => 'Segurança alimentar',
            ),
        ),
        'indicadores-mortalidade'            => array(
            'prefixo'   => 'MRT',
            'api_label' => 'RIPSA - Mortalidade',
            'nome'      => 'Mortalidade',
            'icone'     => 'mortalidade.png',
            'dimensoes' => array(
                1 => 'Mortalidade infantil e na infância',
                2 => 'Mortalidade materna',
                3 => 'Mortalidade geral',
                4 => 'Mortalidade por causas externas',
                5 => 'Mortalidade por doenças crônicas não transmissíveis',
                6 => 'Mortalidade por doenças transmissíveis',
            ),
        ),
        'indicadores-morbidade'              => array(
            'prefixo'   => 'MRB',
            'api_label' => 'RIPSA - Morbidade',
            'nome'      => 'Morbidade',
            'icone'     => 'morbidade.png',
            'dimensoes' => array(
                1 => 'Incidência de doenças transmissíveis',
                2 => 'Taxa de incidência de doenças transmissíveis',
                3 => 'Prevalência de exposição em doenças transmissíveis',
                4 => 'Morbidade hospitalar',
            ),
        ),
        'indicadores-fatores-risco-protecao' => array(
            'prefixo'   => 'FRP',
            'api_label' => 'RIPSA - Fatores de risco e proteção',
            'nome'      => 'Fatores de risco e proteção',
            'icone'     => 'fatores_de_risco.png',
            'dimensoes' => array(
                1 => 'Doenças crônicas',
                2 => 'Consumo de álcool',
                3 => 'Tabagismo',
                4 => 'Atividade física',
                5 => 'Estado nutricional',
                6 => 'Consumo alimentar',
                7 => 'Parto',
                8 => 'Violência',
                9 => 'Saúde bucal',
            ),
        ),
        'indicadores-cobertura'              => array(
            'prefixo'   => 'COB',
            'api_label' => 'RIPSA - Cobertura',
            'nome'      => 'Cobertura',
            'icone'     => 'cobertura.png',
            'dimensoes' => array(
                1 => 'Consultas médicas e odontológicas',
                2 => 'Internações Hospitalares',
                3 => 'Saúde da mulher',
                4 => 'Assistência ao parto e saúde reprodutiva',
                5 => 'Cobertura por planos de saúde',
            ),
        ),
        'indicadores-recursos'               => array(
            'prefixo'   => 'REC',
            'api_label' => 'RIPSA - Recursos',
            'nome'      => 'Recursos',
            'icone'     => 'recursos.png',
            'dimensoes' => array(
                1 => 'Recursos humanos',
                2 => 'Capacidade instalada',
                3 => 'Recursos financeiros - assistência à saúde',
                4 => 'Recursos financeiros - despesas em saúde',
                5 => 'Recursos financeiros - gasto com saneamento',
                6 => 'Recursos financeiros - bens e serviços',
            ),
        ),
    );

    /**
     * Filtra as categorias de indicadores (mesmo formato de idb_get_categorias()).
     *
     * @param array $categorias Categorias indexadas pelo slug da URL.
     */
    $filtradas = apply_filters( 'idb_categorias', $categorias );

    return is_array( $filtradas ) ? $filtradas : $categorias;
}

/**
 * Categoria pelo slug da URL.
 *
 * @param string $slug Slug da categoria (ex.: indicadores-cobertura).
 * @return array|null Dados da categoria ou null se não existir.
 */
function idb_get_categoria( $slug ) {
    $categorias = idb_get_categorias();
    return isset( $categorias[ $slug ] ) ? $categorias[ $slug ] : null;
}

/**
 * Slug da categoria a que pertence um prefixo de indicador.
 *
 * Compara o início do prefixo (ex.: SOC.1.01 começa com "SOC."), ignorando espaços nas pontas.
 *
 * @param string $prefixo Prefixo do indicador (ex.: SOC.1.01).
 * @return string|null Slug da categoria ou null se nenhuma corresponder.
 */
function idb_categoria_por_prefixo( $prefixo ) {
    $prefixo = trim( (string) $prefixo );
    foreach ( idb_get_categorias() as $slug => $categoria ) {
        if ( 0 === strpos( $prefixo, $categoria['prefixo'] . '.' ) ) {
            return $slug;
        }
    }
    return null;
}

/**
 * Ordena os indicadores de uma categoria e os agrupa por dimensão.
 *
 * A dimensão é o número logo após o prefixo da categoria (COB.10.01 → 10). Indicadores cujo
 * prefixo não segue esse padrão ficam de fora. Os prefixos são devolvidos sem espaços nas pontas.
 *
 * @param array  $indicadores Indicadores da API (cada um com a chave prefixo).
 * @param string $prefixo     Prefixo da categoria (ex.: COB).
 * @return array Número da dimensão => lista de indicadores, em ordem numérica.
 */
function idb_agrupar_por_dimensao( $indicadores, $prefixo ) {
    $lista = array();
    foreach ( (array) $indicadores as $indicador ) {
        if ( ! is_array( $indicador ) || ! isset( $indicador['prefixo'] ) ) {
            continue;
        }
        $indicador['prefixo'] = trim( (string) $indicador['prefixo'] );
        $lista[]              = $indicador;
    }

    usort(
        $lista,
        function ( $a, $b ) {
            return strnatcmp( $a['prefixo'], $b['prefixo'] );
        }
    );

    $grupos = array();
    $padrao = '/^' . preg_quote( $prefixo, '/' ) . '\.(\d+)/';
    foreach ( $lista as $indicador ) {
        if ( preg_match( $padrao, $indicador['prefixo'], $match ) ) {
            $grupos[ (int) $match[1] ][] = $indicador;
        }
    }
    ksort( $grupos, SORT_NUMERIC );

    return $grupos;
}
