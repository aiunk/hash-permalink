<?php
/**
 * 文章处理器类
 *
 * 负责拦截 WordPress 的文章保存流程，在新文章写入数据库前
 * 将 post_name 替换为随机哈希值。
 *
 * @package WP_Hash_Permalink
 */

namespace WP_Hash_Permalink;

// 安全检查
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Post_Handler
 *
 * 核心处理逻辑：
 * - 挂钩 wp_insert_post_data，在数据写入数据库前拦截
 * - 严格判断"新文章"条件，绝不覆盖已有文章的 URL
 * - 根据插件设置生成哈希并替换 post_name
 */
class Post_Handler {

	/**
	 * 哈希生成器实例
	 *
	 * @var Hash_Generator
	 */
	private Hash_Generator $hash_generator;

	/**
	 * 本次请求中已处理的文章 slug 列表
	 *
	 * 用于在 save_post 钩子中标记已处理的文章。
	 * 因为 wp_insert_post_data 在数据写入前触发，
	 * 无法直接 update_post_meta，所以需要在 save_post 中补充标记。
	 *
	 * @var array<int|string, string>
	 */
	private array $processed_posts = array();

	/**
	 * 构造函数
	 *
	 * @param Hash_Generator $hash_generator 哈希生成器依赖注入
	 */
	public function __construct( Hash_Generator $hash_generator ) {
		$this->hash_generator = $hash_generator;
	}

	/**
	 * 注册 WordPress 钩子
	 */
	public function register_hooks(): void {
		// wp_insert_post_data 在数据写入数据库前触发，比 save_post 更高效
		add_filter( 'wp_insert_post_data', array( $this, 'maybe_replace_slug' ), 10, 2 );

		// save_post 在数据库写入后触发，用于标记已处理的文章
		add_action( 'save_post', array( $this, 'mark_post_as_hashed' ), 10, 1 );
	}

	/**
	 * 在文章保存后标记为已处理
	 *
	 * 写入 _hashpe_hash_generated 元数据，防止后续编辑时再次替换 slug。
	 *
	 * @param int $post_id 文章 ID
	 */
	public function mark_post_as_hashed( int $post_id ): void {
		// 检查此文章是否在本次请求中被处理过
		if ( ! isset( $this->processed_posts[ $post_id ] ) ) {
			// 也检查 ID 为 0 的情况（新文章，save_post 时 ID 已分配）
			// 通过 post_name 匹配
			$post = get_post( $post_id );
			if ( ! $post instanceof \WP_Post ) {
				return;
			}

			$found = false;
			foreach ( $this->processed_posts as $key => $slug ) {
				if ( $slug === $post->post_name ) {
					$found = true;
					unset( $this->processed_posts[ $key ] );
					break;
				}
			}

			if ( ! $found ) {
				return;
			}
		} else {
			unset( $this->processed_posts[ $post_id ] );
		}

		update_post_meta( $post_id, '_hashpe_hash_generated', '1' );
	}

	/**
	 * 条件性替换文章的 post_name 为哈希值
	 *
	 * 此方法是整个插件的核心逻辑：
	 * 1. 检查文章类型是否在生效范围内
	 * 2. 判断是否为"新文章"（严禁修改已有文章的 slug）
	 * 3. 生成唯一哈希并替换 post_name
	 *
	 * @param array<string, mixed> $data    即将写入数据库的文章数据
	 * @param array<string, mixed> $postarr 原始文章参数数组（包含 ID 等元信息）
	 *
	 * @return array<string, mixed> 处理后的文章数据
	 */
	public function maybe_replace_slug( array $data, array $postarr ): array {
		// 读取插件设置
		$settings = Plugin::get_settings();

		// ── 条件检查 1：文章类型是否在生效范围内 ──
		$allowed_types = (array) $settings['post_types'];
		if ( ! in_array( $data['post_type'], $allowed_types, true ) ) {
			return $data;
		}

		// ── 条件检查 2：仅处理新文章 ──
		// 判断逻辑：
		//   a) ID 为 0 → 全新创建的文章
		//   b) 已有 ID 但 post_status 从 auto-draft 变为其他状态 → 首次发布
		if ( ! $this->is_new_post( $data, $postarr ) ) {
			return $data;
		}

		// ── 条件检查 3：仅在文章即将发布时处理 ──
		// 排除自动保存草稿（auto-draft）和修订版本（revision）
		$processable_statuses = array( 'publish', 'draft', 'pending', 'future', 'private' );

		/**
		 * 过滤可处理的文章状态列表
		 *
		 * @param string[] $processable_statuses 可处理的状态数组
		 */
		$processable_statuses = apply_filters( 'hashpe_processable_statuses', $processable_statuses );

		if ( ! in_array( $data['post_status'], $processable_statuses, true ) ) {
			return $data;
		}

		// ── 条件检查 4：跳过 WordPress 自动保存（autosave）和修订版本 ──
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return $data;
		}

		if ( 'revision' === $data['post_type'] ) {
			return $data;
		}

		// ── 生成唯一哈希 ──
		try {
			$hash_length  = absint( $settings['hash_length'] );
			$charset      = sanitize_key( $settings['charset'] );
			$prefix       = sanitize_title( $settings['url_prefix'] );
			$suffix       = sanitize_title( $settings['url_suffix'] );

			// 如果前缀非空，添加分隔符
			if ( '' !== $prefix ) {
				$prefix .= '-';
			}

			// 如果后缀非空，添加分隔符
			if ( '' !== $suffix ) {
				$suffix = '-' . $suffix;
			}

			/**
			 * 哈希 slug 替换前触发
			 *
			 * 允许 Pro 版或第三方在替换前执行检查或中止操作。
			 * 返回 false 可阻止本次哈希替换。
			 *
			 * @param array<string, mixed> $data     文章数据
			 * @param array<string, mixed> $postarr  文章参数
			 * @param array<string, mixed> $settings 插件设置
			 */
			$should_proceed = apply_filters( 'hashpe_should_replace_slug', true, $data, $postarr, $settings );

			if ( false === $should_proceed ) {
				return $data;
			}

			$post_name = $this->hash_generator->generate_unique(
				$hash_length,
				$charset,
				$prefix,
				$suffix
			);

			// 替换 post_name
			$data['post_name'] = $post_name;

			// 记录本次处理的文章，供 save_post 钩子标记
			$post_id = absint( $postarr['ID'] ?? 0 );
			if ( $post_id > 0 ) {
				$this->processed_posts[ $post_id ] = $post_name;
			} else {
				// 新文章 ID 为 0，用 slug 作为 key 暂存
				$this->processed_posts[ 'new_' . $post_name ] = $post_name;
			}

			/**
			 * 文章 slug 替换完成后触发
			 *
			 * Pro 版可在此创建 301 重定向记录或记录日志。
			 *
			 * @param string               $post_name 新的 post_name
			 * @param array<string, mixed> $data      文章数据
			 * @param array<string, mixed> $postarr   文章参数
			 */
			do_action( 'hashpe_slug_replaced', $post_name, $data, $postarr );

		} catch ( \RuntimeException $e ) {
			// 哈希生成失败时不修改原始数据，让 WordPress 使用默认 slug
			// 同时记录错误日志供调试
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( '[Hash Permalink] ' . $e->getMessage() );
			}
		}

		return $data;
	}

	/**
	 * 判断当前操作是否为"新文章"
	 *
	 * 这是保护已有 SEO 的关键逻辑，必须严格判断：
	 * - ID 为 0：完全新建的文章
	 * - 已有 ID 但当前状态是 auto-draft：首次从草稿编辑器保存
	 * - 已有 ID 但 post_name 仍为自动生成的格式：尚未被手动或插件设置过 slug
	 *
	 * @param array<string, mixed> $data    文章数据
	 * @param array<string, mixed> $postarr 文章参数
	 *
	 * @return bool 是否为新文章
	 */
	private function is_new_post( array $data, array $postarr ): bool {
		$post_id = absint( $postarr['ID'] ?? 0 );

		// 全新文章（尚未插入数据库）
		if ( 0 === $post_id ) {
			return true;
		}

		// 已有 ID：检查数据库中该文章的当前状态
		$existing_post = get_post( $post_id );
		if ( ! $existing_post instanceof \WP_Post ) {
			return true;
		}

		// 如果文章当前在数据库中是 auto-draft 状态，说明是首次保存
		if ( 'auto-draft' === $existing_post->post_status ) {
			return true;
		}

		// 检查现有 post_name 是否为空或自动生成的格式
		// 自动生成的 slug 通常是标题的 sanitize 版本
		// 如果已经被本插件处理过（存在 meta 标记），则不再处理
		$already_hashed = get_post_meta( $post_id, '_hashpe_hash_generated', true );
		if ( '1' === $already_hashed ) {
			return false;
		}

		// 如果文章已经发布过（有非 auto-draft 的状态），不视为新文章
		if ( in_array( $existing_post->post_status, array( 'publish', 'draft', 'pending', 'future', 'private' ), true ) ) {
			return false;
		}

		return true;
	}
}
