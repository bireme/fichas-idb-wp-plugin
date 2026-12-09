<?php
/**
 * Página exibida (com status 503) quando a API de fichas está fora do ar.
 * Incluída por IDB_Plugin::render_unavailable(); $idb_plugin_slug vem do global definido em IDB_Plugin::setup_plugin_page().
 *
 * @package Fichas_IDB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container-bread-indicadores">
    <div class="breadcrumb">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo esc_url( home_url() ); ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?php echo esc_url( site_url( $idb_plugin_slug ) ); ?>">Fichas IDB</a></li>
                <li class="breadcrumb-item active" aria-current="page">Indisponível</li>
            </ol>
        </nav>
    </div>
</div>
<main class="container">
    <div>
        <h2><b>Fichas temporariamente indisponíveis</b></h2>
        <p>Não foi possível consultar os dados das fichas agora. Tente novamente em alguns minutos.</p>
        <p><a href="<?php echo esc_url( site_url( $idb_plugin_slug ) ); ?>">Voltar às Fichas IDB</a></p>
    </div>
</main>
<?php
get_footer();
