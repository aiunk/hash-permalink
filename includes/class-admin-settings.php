<?php
/**
 * 后台设置页面类
 *
 * 使用 WordPress Settings API 构建插件的配置界面，
 * 包含 Pro 升级引导区块和完整的数据验证。
 *
 * @package WP_Hash_Permalink
 */

namespace WP_Hash_Permalink;

// 安全检查
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin_Settings
 *
 * 后台设置功能：
 * - 在"设置"菜单下注册子菜单
 * - 使用 Settings API 渲染表单
 * - 严格的输入验证与清洗
 * - Pro 版升级引导
 */
class Admin_Settings {

	/**
	 * 设置页面的 hook suffix
	 *
	 * @var string
	 */
	private string $page_hook = '';

	/**
	 * 选项组名称
	 *
	 * @var string
	 */
	private const OPTION_GROUP = 'wphp_settings_group';

	/**
	 * 选项名称
	 *
	 * @var string
	 */
	private const OPTION_NAME = 'wphp_settings';

	/**
	 * 页面 slug
	 *
	 * @var string
	 */
	private const PAGE_SLUG = 'wp-hash-permalink';

	/**
	 * 注册 WordPress 钩子
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPHP_PLUGIN_FILE ), array( $this, 'add_plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );
	}

	/**
	 * 添加插件列表页的额外链接
	 *
	 * @param array  $plugin_meta 现有的元数据链接数组
	 * @param string $plugin_file 插件文件路径
	 * @return array
	 */
	public function add_plugin_row_meta( array $plugin_meta, string $plugin_file ): array {
		if ( plugin_basename( WPHP_PLUGIN_FILE ) === $plugin_file ) {
			$details_link = sprintf(
				'<a href="%s" class="thickbox open-plugin-details-modal" aria-label="%s" data-title="%s">%s</a>',
				esc_url( network_admin_url( 'plugin-install.php?tab=plugin-information&plugin=wp-hash-permalink&TB_iframe=true&width=772&height=935' ) ),
				esc_attr__( 'More information about WP Hash Permalink', 'wp-hash-permalink' ),
				esc_attr__( 'WP Hash Permalink', 'wp-hash-permalink' ),
				esc_html__( 'View details', 'wp-hash-permalink' )
			);
			$plugin_meta[] = $details_link;
		}
		return $plugin_meta;
	}

	/**
	 * 在插件列表中添加"设置"链接
	 *
	 * @param array<string, string> $links 已有的插件操作链接数组
	 * @return array<string, string> 修改后的链接数组
	 */
	public function add_plugin_action_links( array $links ): array {
		$settings_url  = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		$settings_link = sprintf( '<a href="%s">%s</a>', esc_url( $settings_url ), esc_html__( 'Settings', 'wp-hash-permalink' ) );
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * 添加设置页面到 WordPress 后台菜单
	 */
	public function add_settings_page(): void {
		$this->page_hook = add_options_page(
			__( 'WP Hash Permalink Settings', 'wp-hash-permalink' ),
			__( 'WP Hash Permalink', 'wp-hash-permalink' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * 仅在插件设置页面加载后台样式
	 *
	 * @param string $hook_suffix 当前页面的 hook suffix
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->page_hook ) {
			return;
		}

		wp_enqueue_style(
			'wphp-admin',
			WPHP_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			WPHP_VERSION
		);
	}

	/**
	 * 使用 Settings API 注册所有设置项
	 */
	public function register_settings(): void {
		// 注册设置
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(
					'hash_length' => 12,
					'charset'     => 'alphanumeric_lower',
					'post_types'  => array( 'post' ),
					'url_prefix'  => '',
					'url_suffix'  => '',
				),
			)
		);

		// ── 主设置区块 ──
		add_settings_section(
			'wphp_main_section',
			__( 'Hash Generation Settings', 'wp-hash-permalink' ),
			array( $this, 'render_section_description' ),
			self::PAGE_SLUG
		);

		// 哈希长度
		add_settings_field(
			'wphp_hash_length',
			__( 'Hash Length', 'wp-hash-permalink' ),
			array( $this, 'render_hash_length_field' ),
			self::PAGE_SLUG,
			'wphp_main_section'
		);

		// 字符集规则
		add_settings_field(
			'wphp_charset',
			__( 'Character Set', 'wp-hash-permalink' ),
			array( $this, 'render_charset_field' ),
			self::PAGE_SLUG,
			'wphp_main_section'
		);

		// 生效范围
		add_settings_field(
			'wphp_post_types',
			__( 'Enabled Post Types', 'wp-hash-permalink' ),
			array( $this, 'render_post_types_field' ),
			self::PAGE_SLUG,
			'wphp_main_section'
		);

		// URL 前缀
		add_settings_field(
			'wphp_url_prefix',
			__( 'URL Prefix', 'wp-hash-permalink' ),
			array( $this, 'render_url_prefix_field' ),
			self::PAGE_SLUG,
			'wphp_main_section'
		);

		// URL 后缀
		add_settings_field(
			'wphp_url_suffix',
			__( 'URL Suffix', 'wp-hash-permalink' ),
			array( $this, 'render_url_suffix_field' ),
			self::PAGE_SLUG,
			'wphp_main_section'
		);
	}

	/**
	 * 渲染设置区块描述
	 */
	public function render_section_description(): void {
		echo '<p>' . esc_html__( 'Configure how hash permalinks are generated for new posts. Existing post URLs will never be modified.', 'wp-hash-permalink' ) . '</p>';
	}

	/**
	 * 渲染哈希长度下拉选择框
	 */
	public function render_hash_length_field(): void {
		$settings = Plugin::get_settings();
		$current  = absint( $settings['hash_length'] );
		$options  = array(
			8  => __( '8 characters', 'wp-hash-permalink' ),
			12 => __( '12 characters (recommended)', 'wp-hash-permalink' ),
			16 => __( '16 characters', 'wp-hash-permalink' ),
		);

		echo '<select id="wphp_hash_length" name="' . esc_attr( self::OPTION_NAME ) . '[hash_length]">';
		foreach ( $options as $value => $label ) {
			printf(
				'<option value="%d" %s>%s</option>',
				esc_attr( $value ),
				selected( $current, $value, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Longer hashes reduce collision probability. 12 characters provides an excellent balance.', 'wp-hash-permalink' ) . '</p>';
	}

	/**
	 * 渲染字符集单选按钮组
	 */
	public function render_charset_field(): void {
		$settings = Plugin::get_settings();
		$current  = sanitize_key( $settings['charset'] );
		$options  = array(
			'numeric'            => __( 'Numeric only (0-9)', 'wp-hash-permalink' ),
			'alphanumeric_lower' => __( 'Lowercase + Numbers (a-z, 0-9) — recommended', 'wp-hash-permalink' ),
			'alphanumeric_mixed' => __( 'Mixed case + Numbers (a-z, A-Z, 0-9)', 'wp-hash-permalink' ),
			'hexadecimal'        => __( 'Hexadecimal (0-9, a-f)', 'wp-hash-permalink' ),
		);

		echo '<fieldset>';
		foreach ( $options as $value => $label ) {
			printf(
				'<label><input type="radio" name="%s[charset]" value="%s" %s /> %s</label><br>',
				esc_attr( self::OPTION_NAME ),
				esc_attr( $value ),
				checked( $current, $value, false ),
				esc_html( $label )
			);
		}
		echo '</fieldset>';

		// 示例预览
		echo '<p class="description">';
		echo esc_html__( 'Example URLs:', 'wp-hash-permalink' ) . '<br>';
		echo '<code>numeric: /839201748362</code><br>';
		echo '<code>alphanumeric_lower: /a7k2m9x4b1n3</code><br>';
		echo '<code>alphanumeric_mixed: /aB7k2M9x4b1N</code><br>';
		echo '<code>hexadecimal: /6031e781c304</code>';
		echo '</p>';
	}

	/**
	 * 渲染文章类型多选框
	 *
	 * 动态列出所有已注册的 public 文章类型。
	 */
	public function render_post_types_field(): void {
		$settings      = Plugin::get_settings();
		$current_types = (array) $settings['post_types'];

		// 获取所有公开的文章类型
		$post_types = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);

		// 排除 attachment 类型
		unset( $post_types['attachment'] );

		echo '<fieldset>';
		foreach ( $post_types as $post_type ) {
			printf(
				'<label><input type="checkbox" name="%s[post_types][]" value="%s" %s /> %s</label><br>',
				esc_attr( self::OPTION_NAME ),
				esc_attr( $post_type->name ),
				checked( in_array( $post_type->name, $current_types, true ), true, false ),
				esc_html( $post_type->labels->name )
			);
		}
		echo '</fieldset>';
		echo '<p class="description">' . esc_html__( 'Select which post types should use hash permalinks.', 'wp-hash-permalink' ) . '</p>';

		// Pro 版功能提示（Pro 激活后可通过 filter 隐藏）
		$show_cpt_hint = apply_filters( 'wphp_show_cpt_pro_hint', true );
		if ( $show_cpt_hint ) {
			printf(
				'<p class="description" style="margin-top:8px;color:#ff9800;"><span class="dashicons dashicons-star-filled" style="font-size:14px;width:14px;height:14px;vertical-align:middle;margin-right:2px;"></span>%s</p>',
				esc_html__( 'Pro: Batch convert existing posts + auto 301 redirects to protect your SEO.', 'wp-hash-permalink' )
			);
		}
	}

	/**
	 * 渲染 URL 前缀输入框
	 */
	public function render_url_prefix_field(): void {
		$settings = Plugin::get_settings();
		$value    = $settings['url_prefix'];

		printf(
			'<input type="text" id="wphp_url_prefix" name="%s[url_prefix]" value="%s" class="regular-text" placeholder="%s" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $value ),
			esc_attr__( 'e.g. post', 'wp-hash-permalink' )
		);
		echo '<p class="description">' . esc_html__( 'Optional prefix prepended to the hash. Leave empty for no prefix.', 'wp-hash-permalink' ) . '</p>';
		echo '<p class="description">';
		printf(
			/* translators: %s: example URL */
			esc_html__( 'Example: with prefix "post", URL becomes: %s', 'wp-hash-permalink' ),
			'<code>site.com/post-a7k2m9x4b1n3</code>'
		);
		echo '</p>';
	}

	/**
	 * 渲染 URL 后缀输入框
	 */
	public function render_url_suffix_field(): void {
		$settings = Plugin::get_settings();
		$value    = $settings['url_suffix'];

		printf(
			'<input type="text" id="wphp_url_suffix" name="%s[url_suffix]" value="%s" class="regular-text" placeholder="%s" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $value ),
			esc_attr__( 'e.g. html', 'wp-hash-permalink' )
		);
		echo '<p class="description">' . esc_html__( 'Optional suffix appended to the hash. Leave empty for no suffix.', 'wp-hash-permalink' ) . '</p>';
	}

	/**
	 * 清洗与验证用户提交的设置数据
	 *
	 * 使用白名单策略确保所有输入值合法。
	 *
	 * @param array<string, mixed>|null $input 用户提交的原始数据
	 *
	 * @return array<string, mixed> 清洗后的设置数据
	 */
	public function sanitize_settings( ?array $input ): array {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$sanitized = array();

		// ── 哈希长度：白名单验证 ──
		$valid_lengths             = array( 8, 12, 16 );
		$hash_length               = absint( $input['hash_length'] ?? 12 );
		$sanitized['hash_length']  = in_array( $hash_length, $valid_lengths, true ) ? $hash_length : 12;

		// ── 字符集：白名单验证 ──
		$valid_charsets          = array( 'numeric', 'alphanumeric_lower', 'alphanumeric_mixed', 'hexadecimal' );
		$charset                 = sanitize_key( $input['charset'] ?? 'alphanumeric_lower' );
		$sanitized['charset']    = in_array( $charset, $valid_charsets, true ) ? $charset : 'alphanumeric_lower';

		// ── 生效文章类型：白名单验证 ──
		$submitted_types           = isset( $input['post_types'] ) && is_array( $input['post_types'] )
			? array_map( 'sanitize_key', $input['post_types'] )
			: array();
		$all_public_types          = array_keys( get_post_types( array( 'public' => true ), 'names' ) );
		$sanitized['post_types']   = array_values( array_intersect( $submitted_types, $all_public_types ) );

		// ── URL 前缀/后缀：清洗特殊字符 ──
		$sanitized['url_prefix'] = sanitize_text_field( $input['url_prefix'] ?? '' );
		$sanitized['url_suffix'] = sanitize_text_field( $input['url_suffix'] ?? '' );

		/**
		 * 过滤清洗后的设置数据
		 *
		 * Pro 版可在此添加额外的设置项验证。
		 *
		 * @param array<string, mixed> $sanitized 清洗后的数据
		 * @param array<string, mixed> $input     原始提交数据
		 */
		$sanitized = apply_filters( 'wphp_sanitize_settings', $sanitized, $input );

		return $sanitized;
	}

	/**
	 * 渲染完整的设置页面
	 *
	 * 包含 Pro 升级引导区块、设置表单和哈希预览。
	 */
	public function render_settings_page(): void {
		// 权限检查
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		?>
		<div class="wrap wphp-settings-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php
			// ── Pro 升级引导区块 ──
			$this->render_pro_upgrade_banner();

			// ── 固定链接结构兼容性提示 ──
			$this->render_permalink_structure_notice();
			?>

			<?php settings_errors(); ?>

			<form method="post" action="options.php">
				<?php
				// 输出安全字段（nonce + action + option_page）
				settings_fields( self::OPTION_GROUP );

				// 输出设置区块和字段
				do_settings_sections( self::PAGE_SLUG );

				// 提交按钮
				submit_button( __( 'Save Settings', 'wp-hash-permalink' ) );
				?>
			</form>

			<?php
			// ── 哈希预览区块 ──
			$this->render_preview_section();

			/**
			 * Pro 扩展注入点
			 *
			 * 专业版插件通过此钩子在设置页面底部注入
			 * License 选项卡、批量转换界面、重定向统计等。
			 */
			do_action( 'wphp_after_settings_form' );
			?>
		</div>
		<?php
	}

	/**
	 * 渲染固定链接结构兼容性提示
	 *
	 * 当 WordPress 的固定链接结构不是 /%postname%/ 时，
	 * 显示一个友好的提示通知，引导用户修改以获得最佳效果。
	 */
	private function render_permalink_structure_notice(): void {
		$permalink_structure = get_option( 'permalink_structure' );

		// 如果已经是 /%postname%/ 或包含 %postname% 且无其他标签，则无需提示
		// 理想结构：/%postname%/ 或自定义中仅含 %postname%
		if ( '/%postname%/' === $permalink_structure ) {
			return;
		}

		// 检查是否包含日期/分类等会在哈希前追加路径的标签
		$has_extra_tags = preg_match( '/%year%|%monthnum%|%day%|%category%|%author%/', $permalink_structure );

		// 如果结构中不包含干扰标签，也无需强提示（用户可能有自定义结构如 /blog/%postname%/）
		if ( ! $has_extra_tags && str_contains( $permalink_structure, '%postname%' ) ) {
			return;
		}

		$permalink_settings_url = admin_url( 'options-permalink.php' );

		?>
		<div class="wphp-permalink-notice">
			<div class="wphp-permalink-notice__icon">
				<span class="dashicons dashicons-warning"></span>
			</div>
			<div class="wphp-permalink-notice__content">
				<strong><?php esc_html_e( 'Permalink Structure Recommendation', 'wp-hash-permalink' ); ?></strong>
				<p>
					<?php
					esc_html_e(
						'Your current permalink structure includes date or category prefixes, which will be prepended to the hash URL (e.g. site.com/2026/08/11/a7k2m9x4b1n3). For the cleanest hash permalinks, we recommend using the "Post name" structure.',
						'wp-hash-permalink'
					);
					?>
				</p>
				<p>
					<?php
					printf(
						/* translators: 1: current structure, 2: recommended structure */
						esc_html__( 'Current: %1$s → Recommended: %2$s', 'wp-hash-permalink' ),
						'<code>' . esc_html( $permalink_structure ?: __( 'Plain (Default)', 'wp-hash-permalink' ) ) . '</code>',
						'<code>/%postname%/</code>'
					);
					?>
				</p>
			</div>
			<div class="wphp-permalink-notice__action">
				<a href="<?php echo esc_url( $permalink_settings_url ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Go to Permalink Settings →', 'wp-hash-permalink' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * 渲染 Pro 版升级引导横幅
	 *
	 * 硬编码的升级提示，展示 Pro 版的附加功能。
	 */
	private function render_pro_upgrade_banner(): void {
		/**
		 * 过滤是否显示 Pro 升级横幅
		 *
		 * Pro 版激活后可返回 false 隐藏此横幅。
		 *
		 * @param bool $show 是否显示
		 */
		$show_banner = apply_filters( 'wphp_show_pro_banner', true );

		if ( ! $show_banner ) {
			return;
		}

		?>
		<div class="wphp-pro-banner">
			<div class="wphp-pro-banner__content">
				<div class="wphp-pro-banner__icon">
					<span class="dashicons dashicons-star-filled"></span>
				</div>
				<div class="wphp-pro-banner__text">
					<h3><?php esc_html_e( 'Upgrade to WP Hash Permalink Pro', 'wp-hash-permalink' ); ?></h3>
					<p><?php esc_html_e( 'Unlock powerful features to take full control of your permalinks:', 'wp-hash-permalink' ); ?></p>
					<ul>
						<li>
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Batch Convert — One-click hash conversion for all existing posts', 'wp-hash-permalink' ); ?>
						</li>
						<li>
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Auto 301 Redirect — Seamless old-to-new URL redirection, zero SEO loss', 'wp-hash-permalink' ); ?>
						</li>
						<li>
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Click Analytics — Track permalink performance with built-in stats', 'wp-hash-permalink' ); ?>
						</li>
						<li>
							<span class="dashicons dashicons-yes-alt"></span>
							<?php esc_html_e( 'Priority Support — Get help from our expert team within 24 hours', 'wp-hash-permalink' ); ?>
						</li>
					</ul>
				</div>
				<div class="wphp-pro-banner__action">
					<?php
					$upgrade_url = 'https://plugins.aiunk.com/?utm_source=wp-admin&utm_medium=pro-banner&utm_campaign=wphp-upgrade#pricing';
					/**
					 * 过滤 Pro 升级链接
					 *
					 * Pro 版可通过此 filter 修改或追加参数。
					 *
					 * @param string $upgrade_url 默认升级链接
					 */
					$upgrade_url = apply_filters( 'wphp_pro_upgrade_url', $upgrade_url );
					?>
					<a href="<?php echo esc_url( $upgrade_url ); ?>" class="button button-primary button-hero" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Upgrade to Pro →', 'wp-hash-permalink' ); ?>
					</a>
					<p class="wphp-pro-banner__guarantee">
						<?php esc_html_e( '14-day money-back guarantee', 'wp-hash-permalink' ); ?>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * 渲染哈希预览区块
	 *
	 * 根据当前设置展示生成的示例 URL。
	 */
	private function render_preview_section(): void {
		$settings = Plugin::get_settings();
		$prefix   = $settings['url_prefix'];
		$suffix   = $settings['url_suffix'];
		$length   = absint( $settings['hash_length'] );

		// 生成一个示例哈希用于预览
		$charsets_preview = array(
			'numeric'            => str_repeat( '0', $length ),
			'alphanumeric_lower' => substr( str_repeat( 'a1b2c3d4e5f6', 3 ), 0, $length ),
			'alphanumeric_mixed' => substr( str_repeat( 'aB1cD2eF3gH4', 3 ), 0, $length ),
			'hexadecimal'        => substr( str_repeat( '6031e781c304', 3 ), 0, $length ),
		);

		$current_charset = $settings['charset'];
		$example_hash    = $charsets_preview[ $current_charset ] ?? $charsets_preview['alphanumeric_lower'];

		// 组装预览 URL
		$preview_slug = '';
		if ( '' !== $prefix ) {
			$preview_slug .= sanitize_title( $prefix ) . '-';
		}
		$preview_slug .= $example_hash;
		if ( '' !== $suffix ) {
			$preview_slug .= '-' . sanitize_title( $suffix );
		}

		$site_url = home_url( '/' );

		?>
		<div class="wphp-preview-section">
			<h3><?php esc_html_e( 'URL Preview', 'wp-hash-permalink' ); ?></h3>
			<div class="wphp-preview-url">
				<code><?php echo esc_url( $site_url ) . esc_html( $preview_slug ); ?></code>
			</div>
			<p class="description">
				<?php esc_html_e( 'This is an example of how your new post URLs will look. The actual hash will be randomly generated.', 'wp-hash-permalink' ); ?>
			</p>
		</div>
		<?php
	}
}
