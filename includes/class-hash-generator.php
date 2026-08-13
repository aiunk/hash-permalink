<?php
/**
 * 哈希生成器类
 *
 * 负责生成随机哈希字符串，并通过数据库查询确保全局唯一性。
 * 预留了丰富的 Filter/Action 钩子，供 Pro 版扩展。
 *
 * @package WP_Hash_Permalink
 */

namespace WP_Hash_Permalink;

// 安全检查
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Hash_Generator
 *
 * 核心哈希生成逻辑：
 * - 支持四种字符集（纯数字 / 小写字母+数字 / 大小写混合 / 十六进制）
 * - 使用 random_int() 生成密码学安全的随机数
 * - 通过 $wpdb 精确查询确保唯一性
 * - 冲突时递归重试（最多 10 次）
 */
class Hash_Generator {

	/**
	 * 字符集映射表
	 *
	 * @var array<string, string>
	 */
	private const CHARSETS = array(
		'numeric'            => '0123456789',
		'alphanumeric_lower' => 'abcdefghijklmnopqrstuvwxyz0123456789',
		'alphanumeric_mixed' => 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
		'hexadecimal'        => '0123456789abcdef',
	);

	/**
	 * 生成随机哈希字符串
	 *
	 * 使用 PHP 的 random_int()（密码学安全）从指定字符集中逐位取值。
	 *
	 * @param int    $length       哈希长度（8 / 12 / 16）
	 * @param string $charset_type 字符集类型
	 *
	 * @return string 生成的随机哈希字符串
	 */
	public function generate( int $length, string $charset_type ): string {
		/**
		 * 哈希生成前的参数过滤
		 *
		 * 允许 Pro 版或第三方在生成前修改哈希长度和字符集。
		 *
		 * @param array{length: int, charset_type: string} $params 生成参数
		 */
		$params = apply_filters(
			'hashpe_before_generate_hash',
			array(
				'length'       => $length,
				'charset_type' => $charset_type,
			)
		);

		$length       = absint( $params['length'] );
		$charset_type = sanitize_key( $params['charset_type'] );

		// 获取字符集，如类型无效则回退到小写字母+数字
		$charset = self::CHARSETS[ $charset_type ] ?? self::CHARSETS['alphanumeric_lower'];
		$max     = strlen( $charset ) - 1;
		$hash    = '';

		// 逐位随机生成
		for ( $i = 0; $i < $length; $i++ ) {
			$hash .= $charset[ random_int( 0, $max ) ];
		}

		/**
		 * 过滤生成的原始哈希值
		 *
		 * 允许修改最终的哈希字符串（不包含前缀/后缀）。
		 *
		 * @param string $hash         生成的哈希字符串
		 * @param int    $length       哈希长度
		 * @param string $charset_type 字符集类型
		 */
		$hash = apply_filters( 'hashpe_generated_hash', $hash, $length, $charset_type );

		return $hash;
	}

	/**
	 * 检查哈希值在数据库中是否唯一
	 *
	 * 查询 wp_posts 表的 post_name 字段，确保无重复。
	 * 使用 $wpdb->prepare() 防御 SQL 注入。
	 *
	 * @param string $post_name 待检查的完整 post_name（含前缀/后缀）
	 *
	 * @return bool 如果唯一则返回 true
	 */
	public function is_unique( string $post_name ): bool {
		global $wpdb;

		// 使用 prepare() 防 SQL 注入，精确匹配 post_name
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_name = %s LIMIT 1",
				$post_name
			)
		);

		return null === $existing;
	}

	/**
	 * 生成唯一的哈希值
	 *
	 * 如果生成的哈希已存在于数据库中，则递归重试。
	 * 达到最大重试次数后抛出异常（理论上极难触发）。
	 *
	 * @param int    $length       哈希长度
	 * @param string $charset_type 字符集类型
	 * @param string $prefix       URL 前缀
	 * @param string $suffix       URL 后缀
	 * @param int    $max_retries  最大重试次数，默认 10
	 *
	 * @return string 唯一的完整 post_name（前缀 + 哈希 + 后缀）
	 *
	 * @throws \RuntimeException 当重试次数耗尽仍无法生成唯一值时
	 */
	public function generate_unique(
		int $length,
		string $charset_type,
		string $prefix = '',
		string $suffix = '',
		int $max_retries = 10
	): string {
		for ( $attempt = 0; $attempt < $max_retries; $attempt++ ) {
			$hash      = $this->generate( $length, $charset_type );
			$post_name = $prefix . $hash . $suffix;

			// 清洗 post_name，确保符合 WordPress slug 规范
			$post_name = sanitize_title( $post_name );

			if ( $this->is_unique( $post_name ) ) {
				/**
				 * 唯一哈希生成成功后触发
				 *
				 * Pro 版可在此挂载统计计数、日志记录等逻辑。
				 *
				 * @param string $post_name    最终的 post_name
				 * @param string $hash         原始哈希值（不含前缀/后缀）
				 * @param int    $length       哈希长度
				 * @param string $charset_type 字符集类型
				 * @param int    $attempt      实际尝试次数（从 0 开始）
				 */
				do_action( 'hashpe_hash_generated', $post_name, $hash, $length, $charset_type, $attempt );

				return $post_name;
			}
		}

		// 极端情况：重试次数耗尽（例如 8 位纯数字可能更容易冲突）
		// 此处不会静默失败，而是抛出异常让上层捕获
		throw new \RuntimeException(
			sprintf(
				/* translators: %d: maximum retry attempts */
				esc_html__( 'Failed to generate a unique hash after %d attempts.', 'hash-permalink' ),
				$max_retries
			)
		);
	}
}
