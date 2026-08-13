<?php
/**
 * 插件激活与停用处理类
 *
 * @package WP_Hash_Permalink
 */

namespace WP_Hash_Permalink;

// 安全检查
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Activator
 *
 * 处理插件的激活和停用操作：
 * - 激活时写入默认设置
 * - 激活/停用时刷新 rewrite rules
 */
class Activator {

	/**
	 * 插件激活时执行
	 *
	 * 1. 如果尚未保存过设置，则写入默认值
	 * 2. 刷新固定链接重写规则
	 */
	public static function activate(): void {
		// 仅在首次激活时写入默认设置，避免覆盖用户已修改的配置
		if ( false === get_option( 'hashpe_settings' ) ) {
			$defaults = array(
				'hash_length' => 12,
				'charset'     => 'alphanumeric_lower',
				'post_types'  => array( 'post' ),
				'url_prefix'  => '',
				'url_suffix'  => '',
			);

			add_option( 'hashpe_settings', $defaults );
		}

		// 刷新重写规则，确保固定链接结构生效
		flush_rewrite_rules();
	}

	/**
	 * 插件停用时执行
	 *
	 * 刷新重写规则，清理插件可能添加的自定义规则。
	 * 注意：停用时不删除设置数据，以便用户重新激活后恢复配置。
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
