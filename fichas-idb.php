<?php
/*
Plugin Name: Fichas de Qualificação do Indicador (FQI)
Plugin URI: https://github.com/bireme/fichas-idb-wp-plugin/
Description: FQI RIPSA WordPress plugin
Author: BIREME/OPAS/OMS
Version: 2.0
*/

defined( 'ABSPATH' ) || exit;

define('IDB_VERSION', '2.0' );
define('IDB_PLUGIN_FILE', __FILE__ );
define('IDB_PLUGIN_PATH',  plugin_dir_path(__FILE__) );
define('IDB_PLUGIN_URL',   plugin_dir_url(__FILE__) );
define('IDB_PLUGIN_DIR',   plugin_basename( IDB_PLUGIN_PATH ) );

require_once(IDB_PLUGIN_PATH . '/settings.php');
require_once(IDB_PLUGIN_PATH . '/template-functions.php');
require_once IDB_PLUGIN_PATH . 'includes/categorias.php';
require_once IDB_PLUGIN_PATH . 'includes/class-idb-api-client.php';
require_once IDB_PLUGIN_PATH . 'includes/class-idb-router.php';
require_once IDB_PLUGIN_PATH . 'includes/class-idb-plugin.php';

// Instalação e desinstalação.
register_activation_hook( __FILE__, array( 'IDB_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'IDB_Plugin', 'deactivate' ) );

// Instância única, criada já no carregamento do plugin: registra os hooks (rotas em init,
// template em template_include) e fica disponível para o hook de ativação.
IDB_Plugin::instance();
