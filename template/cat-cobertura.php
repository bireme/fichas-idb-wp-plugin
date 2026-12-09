<?php
defined( 'ABSPATH' ) || exit;

$indicadores = IDB_Plugin::instance()->api()->lista_indicadores( 'RIPSA - Cobertura' );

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
    'COB.1' => 'Consultas médicas e odontológicas',
    'COB.2' => 'Internações Hospitalares',
    'COB.3' => 'Saúde da mulher',
    'COB.4' => 'Assistência ao parto e saúde reprodutiva',
    'COB.5' => 'Cobertura por planos de saúde'
];

$grupos = [];
foreach ($indicadores as $indicador) {
    $titulo = $indicador['titulo'];
    $prefixo = $indicador['prefixo'];

    if (preg_match('/^(COB\.\d)/', $prefixo, $match_dim)) {
        $dimensao = $match_dim[1] ?? 'Outros';
        $grupos[$dimensao][] = $indicador;
    }
}
$category_name = "Cobertura";
$category_image = "cobertura.png";

include('category-page.php');
include('remover-links.php');

get_footer();
?>