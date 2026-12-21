本目录存放导出 PDF 时使用的中文字体。

## WenQuanYiZenHei.ttf（文泉驿正黑）

- 来源：文泉驿（WenQuanYi）项目，版本 0.9.47
- 版权：房骞骞和文泉驿信任委员会
- 许可：GPL v2，详见 http://www.gnu.org/copyleft/gpl.html
- 用途：`inc/pdf.php` 生成考勤表、人员资料 PDF 时嵌入，保证服务器上没有中文字体也能正常导出

### 为什么放在项目里

服务器通常开启 `open_basedir` 限制，PHP 只能访问网站目录和 `/tmp`，
无法读取 `/usr/share/fonts` 下的系统字体。把字体放在项目内可避免该限制，
同时让 Windows 开发环境和 Linux 服务器得到一致的导出结果。

### 替换或新增字体

`inc/helpers.php` 的 `pdf_font_path()` 会按以下顺序查找字体：

1. `assets/fonts/WenQuanYiZenHei.ttf`
2. `assets/fonts/simhei.ttf`
3. `assets/fonts/msyh.ttf`
4. 当前操作系统的系统字体（Windows 取 `C:\Windows\Fonts`，Linux 取 `/usr/share/fonts`）

如需新增字体，把文件放到本目录并修改 `pdf_font_path()` 的候选列表。

### 字体格式要求

**必须是 TrueType 轮廓（`.ttf`）**，文件头为 `00 01 00 00`。

不支持 CFF/PostScript 轮廓的 `.otf`（文件头为 `OTTO`）：
`inc/pdf.php` 按 TrueType 方式（`/FontFile2`）嵌入字体，
CFF 字体虽然能通过解析，但生成的 PDF 无法正常渲染文字。
