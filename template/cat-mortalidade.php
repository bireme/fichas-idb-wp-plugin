<?php
defined( 'ABSPATH' ) || exit;

$indicadores = IDB_Plugin::instance()->api()->lista_indicadores( 'RIPSA - Mortalidade' );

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
    'MRT.1' => 'Mortalidade infantil e na infância',
    'MRT.2' => 'Mortalidade materna',
    'MRT.3' => 'Mortalidade geral',
    'MRT.4' => 'Mortalidade por causas externas',
    'MRT.5' => 'Mortalidade por doenças crônicas não transmissíveis',
    'MRT.6' => 'Mortalidade por doenças transmissíveis'
];

$grupos = [];
foreach ($indicadores as $indicador) {
    $titulo = $indicador['titulo'];
    $prefixo = $indicador['prefixo'];

    if (preg_match('/^(MRT\.\d)/', $prefixo, $match_dim)) {
        $dimensao = $match_dim[1] ?? 'Outros';
        $grupos[$dimensao][] = $indicador;
    }
}
$category_name = "Mortalidade";
$category_image = "mortalidade.png";

include('category-page.php');
include('remover-links.php');

get_footer();
?>