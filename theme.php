<?php
/**
 * 主题设置：扫描 themes/ 目录，列出全部主题并支持一键切换
 * 只影响外观，不涉及任何业务数据与功能。
 */
require_once __DIR__ . '/inc/layout.php';
require_login();

$themes = theme_list();
$activeSlug = theme_active();
$activeName = $activeSlug;
foreach ($themes as $t) {
    if ($t['slug'] === $activeSlug) {
        $activeName = $t['name'];
        break;
    }
}

page_head(array('title' => '主题设置', 'page' => 'theme'));
?>
<div class="card theme-intro">
  <div>
    <div class="theme-heading">主题设置</div>
    <div class="theme-sub">共 <b><?php echo count($themes); ?></b> 个主题，当前使用：<b><?php echo h($activeName); ?></b>。切换只改变颜色和图片，不影响任何数据与功能。</div>
  </div>
</div>

<?php if (count($themes) === 0): ?>
  <div class="card theme-empty">
    <p>还没有可用主题。</p>
    <p class="theme-sub">在项目根目录新建 <code>themes/主题名/</code>，放入 <code>theme.css</code> 和 <code>theme.json</code> 后刷新本页即可出现。</p>
  </div>
<?php else: ?>
  <div class="theme-grid">
    <?php foreach ($themes as $t): ?>
      <?php $isActive = $t['slug'] === $activeSlug; ?>
      <div class="card theme-card<?php echo $isActive ? ' is-active' : ''; ?>">
        <?php if ($t['preview'] !== ''): ?>
          <div class="theme-preview"><img src="<?php echo h($t['preview']); ?>" alt="<?php echo h($t['name']); ?> 预览"></div>
        <?php else: ?>
          <div class="theme-preview theme-preview-color">
            <?php if (count($t['colors']) > 0): ?>
              <?php foreach ($t['colors'] as $c): ?>
                <span class="theme-dot" style="background:<?php echo h($c); ?>"></span>
              <?php endforeach; ?>
            <?php else: ?>
              <span class="theme-dot" style="background:var(--brand)"></span>
              <span class="theme-dot" style="background:var(--side)"></span>
              <span class="theme-dot" style="background:var(--canvas)"></span>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="theme-name">
          <?php echo h($t['name']); ?>
          <?php if ($t['version'] !== ''): ?><span class="theme-ver">v<?php echo h($t['version']); ?></span><?php endif; ?>
        </div>
        <div class="theme-desc"><?php echo h($t['description'] !== '' ? $t['description'] : '未填写主题说明'); ?></div>

        <div class="theme-actions">
          <?php if ($isActive): ?>
            <span class="theme-current">使用中</span>
          <?php else: ?>
            <button class="btn btn-primary btn-sm js-theme-use" type="button" data-slug="<?php echo h($t['slug']); ?>" data-name="<?php echo h($t['name']); ?>">应用该主题</button>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="field-hint">主题目录格式：<code>themes/主题名/theme.css</code>（必需）、<code>theme.json</code>（名称、说明、色板）、<code>images/</code>（可选图片素材）、<code>preview.png</code>（可选预览图）。删除某个主题文件夹后，若它正在使用会自动回退到第一个可用主题。</div>

<?php
page_end(array('js' => array('theme.js?v=1')));
