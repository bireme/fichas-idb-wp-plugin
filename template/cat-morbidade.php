<?php
defined( 'ABSPATH' ) || exit;

$indicadores = IDB_Plugin::instance()->api()->lista_indicadores( 'RIPSA - Morbidade' );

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
    'MRB.1' => 'Incidência de doenças transmissíveis',
    'MRB.2' => 'Taxa de incidência de doenças transmissíveis',
    'MRB.3' => 'Prevalência de exposição em doenças transmissíveis',
    'MRB.4' => 'Morbidade hospitalar'
];

$grupos = [];
foreach ($indicadores as $indicador) {
    $titulo = $indicador['titulo'];
    $prefixo = $indicador['prefixo'];

    if (preg_match('/^(MRB\.\d)/', $prefixo, $match_dim)) {
        $dimensao = $match_dim[1] ?? 'Outros';
        $grupos[$dimensao][] = $indicador;
    }
}
$category_name = "Morbidade";
$category_image = "morbidade.png";

include('category-page.php');
include('remover-links.php');

get_footer();
?>