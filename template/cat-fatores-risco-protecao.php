<?php
defined( 'ABSPATH' ) || exit;

$indicadores = IDB_Plugin::instance()->api()->lista_indicadores( 'RIPSA - Fatores de risco e proteção' );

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
    'FRP.1' => 'Doenças crônicas',
    'FRP.2' => 'Consumo de álcool',
    'FRP.3' => 'Tabagismo',
    'FRP.4' => 'Atividade física',
    'FRP.5' => 'Estado nutricional',
    'FRP.6' => 'Consumo alimentar',
    'FRP.7' => 'Parto',
    'FRP.8' => 'Violência',
    'FRP.9' => 'Saúde bucal'
];

$grupos = [];
foreach ($indicadores as $indicador) {
    $titulo = $indicador['titulo'];
    $prefixo = $indicador['prefixo'];

    if (preg_match('/^(FRP\.\d)/', $prefixo, $match_dim)) {
        $dimensao = $match_dim[1] ?? 'Outros';
        $grupos[$dimensao][] = $indicador;
    }
}
$category_name = "Fatores de risco e proteção";
$category_image = "fatores_de_risco.png";

include('category-page.php');
include('remover-links.php');

get_footer();
?>