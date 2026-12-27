<p align="center">
  <img src="https://book.ankio.net/_images/20261227-6b30d9b7b9ae7.png" width="160" alt="月读书库 Logo">
</p>

<h1 align="center">月读书库</h1>

<p align="center">
  <strong>手机上的书，电脑上接着管</strong>
</p>

<p align="center">
  <a href="https://book.ankio.net/"><img alt="官网文档" src="https://img.shields.io/badge/%E6%96%87%E6%A1%A3-book.ankio.net-589BF9?style=flat-square"></a>
  <a href="https://github.com/AnkioTomas/book/releases/latest"><img alt="最新版本" src="https://img.shields.io/github/v/release/AnkioTomas/book?display_name=tag&sort=semver&style=flat-square"></a>
  <a href="https://github.com/AnkioTomas/book/releases"><img alt="下载量" src="https://img.shields.io/github/downloads/AnkioTomas/book/total?style=flat-square"></a>
  <a href="LICENSE"><img alt="MIT 许可证" src="https://img.shields.io/github/license/AnkioTomas/book?style=flat-square"></a>
  <img alt="PHP >= 8.3" src="https://img.shields.io/badge/PHP-%3E%3D8.3-777BB4?style=flat-square">
</p>

<p align="center">
  <a href="https://book.ankio.net/start"><strong>从这里开始</strong></a> ·
  <a href="https://book.ankio.net/install"><strong>安装</strong></a> ·
  <a href="https://book.ankio.net/guide"><strong>使用手册</strong></a> ·
  <a href="https://github.com/AnkioTomas/book/releases/latest"><strong>下载</strong></a> ·
  <a href="https://github.com/AnkioTomas/moon"><strong>月读插件</strong></a>
</p>

<p align="center">
  <img src="https://book.ankio.net/_images/20261227-6b30d9ba67ee8.png" width="48%" alt="书库">
  <img src="https://book.ankio.net/_images/20261227-6b30d9ced7629.png" width="48%" alt="继续阅读">
</p>

月读书库是自己部署的网页书库。书文件、阅读进度和笔记放在你自己的 WebDAV 上，默认目录是 `/Apps/Books`。它不提供网盘，也不替换手机上的阅读器：电脑和手机浏览器用来找书、补信息、看进度、接着读。

静读天下可以继续用。两边填同一套 WebDAV，看到的就是同一批书。不装静读天下也可以：从电脑上传，在网页里读，或者用 [KOReader 月读插件](https://github.com/AnkioTomas/moon) 在墨水屏上读。

WebDAV 怎么开、每种环境怎么装、每个按钮在哪，都写在官网，配了截图：

**[打开月读书库文档 book.ankio.net](https://book.ankio.net)**

## 它能做什么

| | |
|---|---|
| 书库 | [按封面浏览](https://book.ankio.net/guide/library)。搜书名或作者，按全部、在读、未读、已读收窄；分类、系列、标签和作者收在筛选里 |
| 加书 | [上传本地文件](https://book.ankio.net/guide/add)，或从 WebDAV 再同步一次。可入库：EPUB、MOBI、AZW、AZW3、PDF、TXT、CBZ。后台每小时同步，任务名 `sync_books` |
| 阅读 | [继续阅读](https://book.ankio.net/guide/continue)把上次的进度放在最上面。[浏览器阅读器](https://book.ankio.net/guide/reader)可打开 EPUB、PDF、MOBI、AZW、AZW3、CBZ。TXT 能入库，不能在线打开 |
| 信息 | [改书名、封面和分类](https://book.ankio.net/guide/edit)。缺的信息可以从豆瓣、微信读书等来源补全。多选之后能[批量改](https://book.ankio.net/guide/batch)。配置了 [AI](https://book.ankio.net/settings/ai) 之后，还可以识别和分类 |
| 笔记 | [高亮和笔记](https://book.ankio.net/guide/notes)按书收在一起，可以搜书籍、章节和原文。静读天下的划线从 WebDAV 进来；月读插件上报的笔记单独保存 |
| 统计 | [藏书和阅读记录](https://book.ankio.net/guide/stats)：总藏书、已读、在读、从未翻开，以及阅读时长、星期分布和日历。静读天下的 `.mrpro` 备份可以从这一页导入 |
| 设备 | 手机浏览器也能打开，站点可以[加到主屏幕](https://book.ankio.net/settings/pwa)。[个人 Token](https://book.ankio.net/settings/account) 给月读插件或其他客户端连这套书库 |

每一步怎么点，见[使用手册](https://book.ankio.net/guide)。WebDAV 地址、账号和路径见 [WebDAV 配置](https://book.ankio.net/settings/webdav)。

<p align="center">
  <img src="https://book.ankio.net/_images/20261227-6b30d9d30e1b6.png" width="32%" alt="笔记">
  <img src="https://book.ankio.net/_images/20261227-6b30d9d8ecac2.png" width="32%" alt="阅读器">
  <img src="https://book.ankio.net/_images/20261227-6b30d9cce515f.png" width="32%" alt="元数据补全">
</p>

<p align="center">
  <img src="https://book.ankio.net/_images/20261227-6b30d9d4ea582.png" width="64%" alt="统计">
</p>

<p align="center">
  <img src="https://book.ankio.net/_images/20261227-6b30d9d0c88a1.png" width="32%" alt="手机上的继续阅读">
  <img src="https://book.ankio.net/_images/20261227-6b30d9db24baf.png" width="32%" alt="手机上的书库">
</p>

截图里的书是公版作品。统计图里的数量和阅读时长是演示数据。

## 先准备 WebDAV

安装向导要填 WebDAV 地址、账号和密码。坚果云填应用密码，不要填登录密码。书库路径默认 `/Apps/Books`。这个目录还不存在时，同步会自己建出来，同时建好 `.Moon+`、`.Moon+/Cache` 和 `.Moon+/Cover`。

怎么开 WebDAV，见[准备](https://book.ankio.net/start/prepare)和 [WebDAV 配置](https://book.ankio.net/settings/webdav)。

## 安装

普通用户从 [Releases](https://github.com/AnkioTomas/book/releases/latest) 下载对应的包，不要直接拷源码上线。按机器选一种：

| 环境 | 用什么 | 文档 |
|---|---|---|
| Windows | `book-*-windows.zip` | [Windows](https://book.ankio.net/install/windows) |
| NAS / 单容器 | `ghcr.io/ankiotomas/book` | [Docker 单容器](https://book.ankio.net/install/docker) |
| 已有 Docker | `book-*-docker.zip` | [Compose](https://book.ankio.net/install/compose) |
| 已有 PHP 或面板 | `book-*.zip` | [标准包](https://book.ankio.net/install/standard)、[面板](https://book.ankio.net/install/panel) |

单容器：

```bash
docker run -d --name book \
  -p 9528:9528 \
  -v /path/to/book-data:/data \
  --restart unless-stopped \
  ghcr.io/ankiotomas/book:latest
```

打开 `http://主机:9528`。配置和数据库在挂载的 `/data`。升级时拉新镜像，用同一个数据目录重建容器，不要用后台在线更新。

Compose 的安装向导选 SQLite。这个包的 PHP 镜像没有 MySQL 扩展。

标准包和源码需要 PHP 8.3 以上，扩展 `curl`、`gd`、`mbstring`、`pdo`、`zip`。SQLite 另需 `pdo_sqlite`，MySQL 另需 `pdo_mysql`。

打开站点后走安装向导。没有注册页。管理员是 `admin`，初始密码在安装完成页，同时写入应用目录下的 `runtime/admin_password.txt`。Git 源码的应用目录是 `src`。单容器写在挂载数据目录的 `runtime/admin_password.txt`。登录后改掉这个密码。

怎么升级见[升级](https://book.ankio.net/install/upgrade)。装好之后先做的事见[登录后](https://book.ankio.net/start/after)。

## 给开发者

交付物是发布包和单容器镜像，由打 tag 的发布流程生成。克隆时带上子模块：

```bash
git clone --recursive https://github.com/AnkioTomas/book.git
cd book
```

源码运行同样需要上面的 PHP 版本和扩展。仓库里没有 `src/config.php` 时，框架读 `src/example.config.php`，`installed` 为 false，打开站点会进入安装向导。本机可以前台启动：

```bash
php nova.phar serve start
```

起来之后打开 `http://127.0.0.1:9528`。这个命令会占住终端，停服用 Ctrl+C。

离线测试直接跑脚本，不访问网络：

```bash
php tests/PdfMetaTest.php
php tests/CbzCoverTest.php
php tests/WereadCoverTest.php
php tests/WebdavGrantTest.php
```

发布包这样打。提示版本时回车，会用当前版本号：

```bash
php nova.phar build all
```

`build` 的目标是 `source`、`windows`、`docker` 或 `all`。单容器镜像由 `Dockerfile.workerman` 构建，不在这个命令的产物里。

## 许可证

本仓库自己的代码用 [MIT](LICENSE)，© 2025-2026 AnkioTomas。

Nova 框架子模块的 README 写明 MIT。Nova-UI 子模块带 MIT LICENSE。第三方代码以各自协议为准。
