<?php
/**
 * 插件主控类
 *
 * 使用单例模式统一管理所有子模块的初始化与生命周期。
 *
 * @package WP_Hash_Permalink
 */

namespace WP_Hash_Permalink;

// 安全检查
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Plugin
 *
 * 插件核心入口，负责：
 * 1. 加载国际化翻译文件
 * 2. 实例化哈希生成器、文章处理器、后台设置等模块
 */
class Plugin {

	/**
	 * 单例实例
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * 哈希生成器实例
	 *
	 * @var Hash_Generator|null
	 */
	private ?Hash_Generator $hash_generator = null;

	/**
	 * 文章处理器实例
	 *
	 * @var Post_Handler|null
	 */
	private ?Post_Handler $post_handler = null;

	/**
	 * 后台设置实例
	 *
	 * @var Admin_Settings|null
	 */
	private ?Admin_Settings $admin_settings = null;

	/**
	 * 私有构造函数，防止外部实例化
	 */
	private function __construct() {}

	/**
	 * 获取单例实例
	 *
	 * @return Plugin
	 */
	public static function get_instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * 初始化插件
	 *
	 * 加载翻译文件并实例化所有功能模块。
	 */
	public function init(): void {
		// 加载国际化翻译文件
		$this->load_textdomain();

		// 初始化哈希生成器
		$this->hash_generator = new Hash_Generator();

		// 初始化文章处理器，注入哈希生成器依赖
		$this->post_handler = new Post_Handler( $this->hash_generator );
		$this->post_handler->register_hooks();

		// 仅在后台加载设置页面
		if ( is_admin() ) {
			$this->admin_settings = new Admin_Settings();
			$this->admin_settings->register_hooks();
		}

		/**
		 * 插件初始化完成后触发
		 *
		 * Pro 版或第三方可在此钩子上挂载额外功能模块。
		 *
		 * @param Plugin $plugin 当前插件实例
		 */
		do_action( 'wphp_loaded', $this );
	}

	/**
	 * 加载国际化翻译文件
	 */
	private function load_textdomain(): void {
		load_plugin_textdomain(
			'wp-hash-permalink',
			false,
			dirname( plugin_basename( WPHP_PLUGIN_FILE ) ) . '/languages'
		);
	}

	/**
	 * 获取插件设置
	 *
	 * 统一的设置读取入口，合并默认值。
	 *
	 * @return array<string, mixed> 插件设置数组
	 */
	public static function get_settings(): array {
		$defaults = array(
			'hash_length'   => 12,
			'charset'       => 'alphanumeric_lower',
			'post_types'    => array( 'post' ),
			'url_prefix'    => '',
			'url_suffix'    => '',
		);

		$settings = get_option( 'wphp_settings', array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * 获取哈希生成器实例
	 *
	 * @return Hash_Generator|null
	 */
	public function get_hash_generator(): ?Hash_Generator {
		return $this->hash_generator;
	}
}
