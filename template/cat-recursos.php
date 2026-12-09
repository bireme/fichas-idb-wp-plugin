<?php
defined( 'ABSPATH' ) || exit;

$indicadores = IDB_Plugin::instance()->api()->lista_indicadores( 'RIPSA - Recursos' );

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
    'REC.1' => 'Recursos humanos',
    'REC.2' => 'Capacidade instalada',
    'REC.3' => 'Recursos financeiros - assistência à saúde',
    'REC.4' => 'Recursos financeiros - despesas em saúde',
    'REC.5' => 'Recursos financeiros - gasto com saneamento',
    'REC.6' => 'Recursos financeiros - bens e serviços'
];

$grupos = [];
foreach ($indicadores as $indicador) {
    $titulo = $indicador['titulo'];
    $prefixo = $indicador['prefixo'];

    if (preg_match('/^(REC\.\d)/', $prefixo, $match_dim)) {
        $dimensao = $match_dim[1] ?? 'Outros';
        $grupos[$dimensao][] = $indicador;
    }
}
$category_name = "Recursos";
$category_image = "recursos.png";

include('category-page.php');
include('remover-links.php');

get_footer();
?>