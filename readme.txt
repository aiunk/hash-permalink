=== WP Hash Permalink – Random Short URL ===
Contributors: wphashpermalink
Tags: permalink, short URL, hash, random URL, SEO, 短链接, 固定链接, 哈希链接, slug, post name
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically generate random hash-based short permalinks for new posts. 自动为新文章生成随机哈希短链接。

== Description ==

**WP Hash Permalink – Random Short URL** is a lightweight, high-performance WordPress plugin that automatically replaces default post slugs with random hash-based short URLs when new content is published.

**WP Hash Permalink – 随机短链接** 是一款轻量级、高性能的 WordPress 插件，在新文章发布时自动将默认的文章别名（slug）替换为随机哈希短链接。

= Why Use Hash Permalinks? / 为什么使用哈希固定链接？ =

* **Privacy & Security / 隐私与安全** — Hash URLs prevent content scraping and hide your publishing patterns. 哈希 URL 可防止内容抓取并隐藏发布规律。
* **Clean & Professional / 简洁专业** — Short, random URLs look modern and trustworthy. 简短的随机 URL 看起来更现代、更可信。
* **SEO Safe / SEO 安全** — Only applies to new posts; existing URLs are never modified. 仅对新文章生效，绝不修改已有 URL。
* **Flexible / 灵活可配** — Customize hash length, character set, prefixes, and which post types to apply. 可自定义哈希长度、字符集、前缀及生效的文章类型。

= Key Features / 核心功能 =

* **Auto Hash Generation / 自动哈希生成** — Seamlessly generates unique hash slugs using cryptographically secure random numbers. 使用密码学安全的随机数无缝生成唯一哈希别名。
* **Collision Prevention / 防冲突机制** — Database-level uniqueness check with automatic retry. 数据库级唯一性校验，冲突时自动重试。
* **Multiple Character Sets / 多种字符集** — Choose from numeric, lowercase alphanumeric, mixed case, or hexadecimal. 支持纯数字、小写字母+数字、大小写混合、十六进制。
* **Configurable Length / 可配置长度** — Select 8, 12, or 16 character hashes. 可选 8、12 或 16 位哈希长度。
* **Post Type Support / 文章类型支持** — Works with Posts, Pages, and any registered Custom Post Type. 支持文章、页面及任何已注册的自定义文章类型。
* **Custom Prefix & Suffix / 自定义前缀后缀** — Add optional URL prefixes or suffixes. 可添加可选的 URL 前缀或后缀。
* **Settings Page / 设置页面** — Intuitive admin settings page under Settings menu. 直观的后台设置页面。

= Example URLs / 示例链接 =

* `https://yoursite.com/a7k2m9x4b1n3` (lowercase alphanumeric, 12 chars)
* `https://yoursite.com/6031e781c304` (hexadecimal, 12 chars)
* `https://yoursite.com/post-a7k2m9x4` (with "post" prefix, 8 chars)
* `https://yoursite.com/839201748362` (numeric, 12 chars)

= Pro Version / 专业版 =

Upgrade to **WP Hash Permalink Pro** for advanced features:

* **Batch Convert / 批量转换** — One-click hash conversion for all existing posts. 一键将所有已有文章转换为哈希链接。
* **Auto 301 Redirect / 自动 301 重定向** — Seamless old-to-new URL redirection with zero SEO loss. 无缝的新旧 URL 重定向，零 SEO 损失。
* **Click Analytics / 点击分析** — Built-in permalink performance tracking. 内置链接性能追踪。
* **Priority Support / 优先支持** — Expert team support within 24 hours. 24 小时内专家团队响应。

== Installation ==

= From WordPress Dashboard / 从 WordPress 后台安装 =

1. Navigate to **Plugins → Add New**. 进入 **插件 → 安装插件**。
2. Search for "WP Hash Permalink". 搜索 "WP Hash Permalink"。
3. Click **Install Now**, then **Activate**. 点击 **立即安装**，然后 **启用**。
4. Go to **Settings → WP Hash Permalink** to configure. 前往 **设置 → WP Hash Permalink** 进行配置。

= Manual Installation / 手动安装 =

1. Download the plugin ZIP file. 下载插件 ZIP 文件。
2. Upload to `/wp-content/plugins/wp-hash-permalink/`. 上传至 `/wp-content/plugins/wp-hash-permalink/`。
3. Activate through the **Plugins** menu. 通过 **插件** 菜单启用。
4. Configure at **Settings → WP Hash Permalink**. 在 **设置 → WP Hash Permalink** 进行配置。

== Frequently Asked Questions ==

= Will this change my existing post URLs? / 会改变我已有的文章链接吗？ =

**No.** This plugin only generates hash URLs for newly created posts. Existing posts will keep their current permalinks. This is by design to protect your SEO.

**不会。** 本插件仅为新创建的文章生成哈希链接。已有文章将保持当前的固定链接不变。这是为了保护您的 SEO 而特意设计的。

= Is it compatible with custom post types? / 是否兼容自定义文章类型？ =

Yes! You can select which post types to apply hash permalinks in the settings page. All registered public post types are supported.

是的！您可以在设置页面中选择要应用哈希固定链接的文章类型。所有已注册的公开文章类型均受支持。

= What happens if a hash collision occurs? / 如果哈希冲突了怎么办？ =

The plugin automatically retries with a new random hash (up to 10 attempts). With a 12-character alphanumeric hash, the probability of collision is astronomically low (1 in 4.7 × 10^18).

插件会自动使用新的随机哈希重试（最多 10 次）。使用 12 位字母数字哈希时，冲突概率极低（4.7 × 10^18 分之一）。

= Can I customize the URL format? / 可以自定义 URL 格式吗？ =

Yes. You can set custom prefixes (e.g., "post" → `site.com/post-abc123`), suffixes, hash length, and character sets from the settings page.

可以。您可以在设置页面中设置自定义前缀（如 "post" → `site.com/post-abc123`）、后缀、哈希长度和字符集。

= Does it work with WordPress Multisite? / 支持 WordPress 多站点吗？ =

Yes, the plugin works on individual sites within a Multisite network. Each site has its own settings.

是的，插件可在多站点网络中的各个站点上独立运行。每个站点有自己的设置。

== Screenshots ==

1. Settings page with all configuration options. 包含所有配置项的设置页面。
2. Pro upgrade banner with feature highlights. Pro 版升级横幅及功能亮点。
3. URL preview showing the generated permalink format. URL 预览显示生成的固定链接格式。

== Changelog ==

= 1.0.0 =
* Initial release. 首个版本发布。
* Auto hash generation for new posts. 新文章自动哈希生成。
* Collision prevention with database-level checks. 数据库级防冲突校验。
* Admin settings page with hash length, charset, post type, and prefix/suffix options. 后台设置页面，支持哈希长度、字符集、文章类型和前缀/后缀配置。
* Pro upgrade banner. Pro 版升级引导横幅。
* Full i18n support. 完整的国际化支持。

== Upgrade Notice ==

= 1.0.0 =
Initial release. Install and configure hash permalinks for your new posts. 首个版本，安装并为新文章配置哈希固定链接。
