<?php
defined( 'ABSPATH' ) || exit;

$indicadores = IDB_Plugin::instance()->api()->lista_indicadores( 'RIPSA - Demográfico' );

// API fora do ar: 503 antes de qualquer saída.
if ( is_wp_error( $indicadores ) ) {
    IDB_Plugin::instance()->render_unavailable();
    return;
}

get_header();

if ($indicadores) {
    usort($indicadores, function ($a, $b) {
        return strnatcmp($a['prefixo'], $b['prefixo']);
    });
}

$dimensoes = [
    'DEM.1' => 'População',
    'DEM.2' => 'Fecundidade e natalidade',
    'DEM.3' => 'Mortalidade',
    'DEM.4' => 'Cobertura dos sistemas de informações de nascidos vivos e de mortalidade do Ministério da Saúde'
];

$grupos = [];
foreach ($indicadores as $indicador) {
    $titulo = $indicador['titulo'];
    $prefixo = $indicador['prefixo'];

    if (preg_match('/^(DEM\.\d)/', $prefixo, $match_dim)) {
        $dimensao = $match_dim[1] ?? 'Outros';
        $grupos[$dimensao][] = $indicador;
    }
}
$category_name = "Demográfico";
$category_image = "demografico.png";

include('category-page.php');
include('remover-links.php');

get_footer();
?>