<?php
/**
 * Plugin Name:       WP Hash Permalink – Random Short URL
 * Plugin URI:        https://wordpress.org/plugins/wp-hash-permalink/
 * Description:       Automatically generate random hash-based short permalinks for new posts. 自动为新文章生成随机哈希短链接，提升 URL 安全性与美观度。
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            WP Hash Permalink Team
 * Author URI:        https://wordpress.org/plugins/wp-hash-permalink/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-hash-permalink
 * Domain Path:       /languages
 */

// 安全检查：禁止直接访问
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 插件版本号常量
 */
define( 'WPHP_VERSION', '1.0.0' );

/**
 * 插件主文件路径常量
 */
define( 'WPHP_PLUGIN_FILE', __FILE__ );

/**
 * 插件目录路径常量
 */
define( 'WPHP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * 插件 URL 路径常量
 */
define( 'WPHP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * 简易自动加载器
 * 将类名映射到 includes/ 目录下对应的文件
 *
 * 例如：WP_Hash_Permalink\Hash_Generator → includes/class-hash-generator.php
 */
spl_autoload_register(
	function ( string $class_name ): void {
		// 仅处理本插件命名空间下的类
		$namespace = 'WP_Hash_Permalink\\';
		if ( 0 !== strpos( $class_name, $namespace ) ) {
			return;
		}

		// 移除命名空间前缀，转换类名为文件名
		$relative_class = substr( $class_name, strlen( $namespace ) );
		$file_name      = 'class-' . str_replace( '_', '-', strtolower( $relative_class ) ) . '.php';
		$file_path      = WPHP_PLUGIN_DIR . 'includes/' . $file_name;

		if ( file_exists( $file_path ) ) {
			require_once $file_path;
		}
	}
);

/**
 * 插件激活钩子
 */
register_activation_hook(
	__FILE__,
	function (): void {
		WP_Hash_Permalink\Activator::activate();
	}
);

/**
 * 插件停用钩子
 */
register_deactivation_hook(
	__FILE__,
	function (): void {
		WP_Hash_Permalink\Activator::deactivate();
	}
);

/**
 * 初始化插件主实例
 * 在 plugins_loaded 钩子上执行，确保所有依赖已就绪
 */
add_action(
	'plugins_loaded',
	function (): void {
		WP_Hash_Permalink\Plugin::get_instance()->init();
	}
);
