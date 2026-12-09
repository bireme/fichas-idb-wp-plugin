<?php
/**
 * Página de categoria (template único para as 7 categorias).
 *
 * Carregado por IDB_Router::template_include(); a categoria (item de idb_get_categorias(), já validada)
 * vem do roteador.
 *
 * @package Fichas_IDB
 */

defined( 'ABSPATH' ) || exit;

$idb_categoria      = IDB_Plugin::instance()->router()->categoria();
$idb_categoria_slug = IDB_Plugin::instance()->router()->categoria_slug();

$indicadores = IDB_Plugin::instance()->api()->lista_indicadores( $idb_categoria['api_label'] );

// API fora do ar: 503 antes de qualquer saída.
if ( is_wp_error( $indicadores ) ) {
    IDB_Plugin::instance()->render_unavailable();
    return;
}

$grupos = idb_agrupar_por_dimensao( $indicadores, $idb_categoria['prefixo'] );

get_header();
?>

<div class="header-banner"><?php echo esc_html( $idb_categoria['nome'] ); ?></div>

<div class="container-bread-indicadores">
    <div class="breadcrumb">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo esc_url( home_url() ); ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?php echo esc_url( site_url( $idb_plugin_slug ) ); ?>">Fichas IDB</a></li>
                <li class="breadcrumb-item active" aria-current="page"><a><?php echo esc_html( $idb_categoria['nome'] ); ?></a></li>
            </ol>
        </nav>
    </div>
</div>

<div class="dem-container">
    <div class="left-column">
        <div class="indicator-circle">
            <img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'images/icons/' . $idb_categoria['icone'] ); ?>" alt="<?php echo esc_attr( $idb_categoria['nome'] ); ?>" class="dem-icon">
        </div>
        <div class="dem-label"><?php echo esc_html( $idb_categoria['nome'] ); ?></div>
        <div class="vertical-line"></div>
    </div>
    <div class="right-column">
        <ul type="none" class="title-fqi"><?php dynamic_sidebar('fqi') ?></ul>
        <div class="accordion-container">
             <?php foreach ( $grupos as $numero => $fichas ) : ?>
                <div class="accordion-item">
                    <button class="accordion-toggle">
                        <span class="circle">+</span>
                        <strong>Dimensão <?php echo esc_html( $numero ); ?>:</strong> <?php echo esc_html( $idb_categoria['dimensoes'][ $numero ] ?? '' ); ?>
                    </button>
                    <div class="accordion-content">
                        <?php foreach ($fichas as $indicador): ?>
                        <?php
                            $titulo = $indicador['tituloCompleto'];
                            $codigo_api = $indicador['codigo'];
                            $codigo_indicador = $indicador['prefixo'];
                            $urlprefixo = idb_categoria_por_prefixo( $codigo_indicador ) ?? $idb_categoria_slug;

                            // Obtenha o código diretamente da query string da URL
                            $param_code = isset($indicador['link']) ? explode('code=', $indicador['link'])[1] : '';

                            // Construa o link da página ou utilize o código padrão
                            $link = isset($indicador['link']) ? $indicador['link'] : '#';
                        ?>
                        <a href="<?php echo esc_url( add_query_arg( 'code', rawurlencode( $codigo_api ), site_url( $idb_plugin_slug . '/' . $urlprefixo . '/ficha' ) ) ); ?>" class="btn-indicator">
                            <div class="indicator-code"><?php echo esc_html( $codigo_indicador ); ?></div>
                            <div class="indicator-name"><?php echo esc_html( $titulo ); ?></div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<style>
body { font-family: 'Inter', sans-serif; }
.header-banner {
    text-align: center; font-size: 28px; font-weight: 700;
    margin: 40px 0 10px; color: #2e318f;
}
.container-bread-indicadores {
    max-width: 1100px; margin: 0 auto 30px; padding: 0 20px;
}
.dem-container {
    display: flex; flex-direction: row; align-items: flex-start;
    max-width: 1100px; margin: 0 auto 40px; padding: 0 20px;
}
.left-column {
    text-align: center; margin-right: 40px;
}
.indicator-circle {
    width: 120px; height: 120px; background-color: white;
    border: 4px solid #2e7d32; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto;
}
.dem-icon {
    width: 100%; height: 100%;
}
.dem-label {
    background-color: #2e7d32; color: white; font-weight: bold;
    border-radius: 20px; padding: 6px 16px; margin-top: 10px;
    display: inline-block; font-size: 18px;
}
.vertical-line {
    width: 4px; height: 100%; background-color: #2e7d32;
    margin: 10px auto;
}
.right-column { flex: 1; }
.accordion-toggle {
    background-color: #2e318f; color: white; font-size: 16px;
    font-weight: bold; padding: 12px 20px; margin: 10px 0;
    border: none; border-radius: 30px; width: 100%;
    text-align: left; position: relative; cursor: pointer;
    transition: background-color 0.3s ease;
}
.accordion-toggle:hover,
.accordion-item.active .accordion-toggle,
.accordion-toggle:focus {
    background-color: #2e7d32; color: white; outline: none;
}
.accordion-toggle .circle {
    background-color: #2e7d32; border-radius: 50%;
    width: 24px; height: 24px; display: inline-block;
    color: white; font-size: 18px;
    text-align: center; line-height: 24px;
    margin-right: 10px;
}
.accordion-content { display: none; padding-left: 20px; }
.accordion-item.active .accordion-content { display: block; }
.btn-indicator {
    background-color: #ffffff; border: 1px solid #ccc;
    border-radius: 12px; padding: 10px; margin: 6px 0;
    width: 100%; text-align: left; cursor: pointer;
    transition: background-color 0.3s ease;
}
.btn-indicator:hover,
.btn-indicator:focus {
    background-color: #eee;
}
.btn-indicator.disabled {
    opacity: 0.5; cursor: not-allowed;
}
</style>

<script>
document.querySelectorAll('.accordion-toggle').forEach(button => {
    button.addEventListener('click', () => {
        const item = button.parentElement;
        item.classList.toggle('active');

        const icon = button.querySelector('.circle');
        icon.textContent = item.classList.contains('active') ? '−' : '+';
    });
});


document.addEventListener("DOMContentLoaded", function() {
  // Pega a última parte da URL (depois da última "/")
  let url = window.location.href;
  let lastPart = url.substring(url.lastIndexOf("/") + 1);

  // Tenta encontrar um elemento com o id igual à última parte da URL
  let targetDiv = document.getElementById(lastPart);

  if (targetDiv) {
    targetDiv.classList.remove("d-none");
  }
});

</script>
<?php
include __DIR__ . '/remover-links.php';

get_footer();
