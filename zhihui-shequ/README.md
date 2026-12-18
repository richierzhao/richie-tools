# 智慧社区（快鲸智慧社区 / PigCMS O2O）分析与上传方案

分析日期：2026-12-18。源码包本体仍在用户电脑上，未上传 GitHub（原因见下）。

## 源码包概况

- 源码包：`o2o_zhsq.jiayinyun.com.zip`，668,634,697 字节（约 638 MB），2022-10-20。文件名是站点域名形式，判断为整站部署备份（代码 + 静态资源 + 可能的上传文件/缓存），不是干净的源码仓库。
- 同目录资料：数据库字典.zip（内含 669 页、约 63 MB 的数据库字典 PDF）、智慧社区操作文档 PDF（约 23 MB）、快鲸智慧社区 PPT（约 43 MB）、软件技术规格说明书 PDF、物业版功能详情表、报价表等。

## 技术栈（据规格说明书与数据库字典）

- 语言/框架：PHP 7.1（规格书明确要求必须 7.1，不能更高或更低），ThinkPHP 6.0 框架，前后端接口交互。
- 数据库：MySQL 5.6 或 MariaDB 10.x 以上。表前缀 `pigcms_`，数据库字典共约 1,577 张表（表名清单见 `database-tables.txt`），是 PigCMS 社区 O2O 系统的典型结构。
- Web 环境：Apache 2.4 / Nginx / IIS 6-8；服务器推荐 CentOS 7.x（Linux），也支持 Windows Server 2008。
- 终端：PC 管理端、WAP、微信公众号、微信小程序、企业微信、业主端/物业端原生 APP（iOS/安卓）。

## 主要模块（按数据库表数量与功能详情表）

- 物业/小区管理（house 类表约 241 张）：多小区、房屋/业主、物业费与水电抄表、在线/线下缴费、报修、投诉、公告、投票、车位车辆、押金、巡检、访客等。
- 社区电商与 O2O（mall 约 99、merchant 约 83、shop 约 47、foodshop 约 33、group 团购约 40、market 约 19、deliver 配送约 18 张表）：商城、商家、餐饮外卖、团购、本地优选、预约（appoint 约 15）。
- 街道/社区治理（area 约 40、village 约 50 张表）：网格化、党建、志愿者、特殊人群、网上政务、新闻通知。
- 智慧物联：人脸/蓝牙门禁、摄像头、智能车闸、充电桩、快递柜（face 约 18、park 约 13 张表）。
- 其他：用户（user 约 49）、工单（work 约 37）、招聘（recruit 约 20）、卡券（card 约 19）、直播（live 约 16）、IM 客服、论坛（bbs）、企业微信 SCRM。

## 为什么源码包本体不能直接传 GitHub

1. 体积：638 MB 单文件超过 GitHub 单文件 100 MiB 上限；Muse 的 snapshot push 只支持 UTF-8 文本、单次最多 2,000 个文件 / 16 MiB，也无法传二进制 zip。
2. 构成：整站备份通常混有 vendor 依赖、上传图片、缓存、日志，体积大头多半不是源码；直接入库会让仓库臃肿且难以维护。
3. 密钥风险：整站备份的配置文件（如数据库连接、微信/支付配置）通常含真实密钥，必须先扫描排除，绝不能原样上传。

## 推荐上传方案

1. 在电脑上解压源码包（需用户确认后操作，或用户自行解压），先看目录结构。
2. 只保留源码文本：PHP 代码、模板、前端源码、SQL 安装脚本、文档；排除 vendor（可用 composer 重装）、upload/附件、cache、log、备份文件。
3. 密钥扫描：排除或脱敏数据库配置、微信/支付宝/短信等含密钥的配置文件，改为 `.env.example` 占位。
4. 清理后若文本源码在几十 MB 以内，建议新建独立私有仓库（如 `zhihui-shequ`）存放，而不是塞进 richie-tools——这是一个完整商业系统，独立仓库便于后续部署与版本管理。Muse 的 snapshot push 单次上限 16 MiB/2,000 文件，大型源码可能需要分批推送，或由用户在电脑上用 git 客户端直接 push（更适合大仓库）。
5. 数据库字典 PDF（63 MB）、操作文档、PPT 等大文件不适合进 git，如需备份建议放百度网盘；表名清单已以文本形式保存在本目录。

## 本目录已上传内容

- `README.md`：本分析与方案。
- `database-tables.txt`：约 1,577 张表名清单（从数据库字典提取，不含数据与密钥）。
- `.gitignore`：为后续源码入库准备的排除规则模板（vendor、上传、缓存、日志、.env 等）。

## 2026-12-18 源码清理上传更新

- 已在用户电脑解压到 `智慧社区源码/o2o_zhsq.jiayinyun.com/`，并分批传输核心源码到 VM 清理。
- 本目录新增清理后的源码文本：`cms/`（Common、Lib/Action、Lib/Model）、`v20/`（app、config、route、view）、`api/`、`community/`、`conf/`（已排除含密钥配置）、`core/`、`plugin/`、`source/`、`village/` 及根目录入口文件（index.php、admin.php、nginx.conf、.htaccess）。
- 排除：vendor、node_modules、upload、runtime、cache、log、app_down、packapp、demo、file、tpl/static 静态与模板大目录（未传输）、v20/vendor、v20/public、v20/extend 第三方 SDK、cms/Lib/ORG 第三方库、编译后的前端 static 包、min.js、图片/字体/二进制、o2o.sql（含数据的大文件）。
- 密钥扫描：含疑似真实密钥字面量的文件已排除（清单见提交报告），`conf/db.php`、`conf/redis.php`、`v20/config/redis.php` 未上传；部署时需按 `.env.example` 自行填写数据库/Redis/微信/支付等配置。
- 独立仓库 `zhihui-shequ` 创建被 GitHub 集成拒绝（403），故先分批上传到 richie-tools 的 `zhihui-shequ/`；用户手动新建空私有仓库后可迁移。
- 部署仍需 PHP 7.1 + MySQL 5.6/MariaDB 10.x 环境，并补回 vendor、tpl/static 等未入库部分。

## 2026-12-19 部署后同步

- 已部署到腾讯云轻量服务器（CentOS 7.6、Nginx + PHP 7.1 + MariaDB + Redis），旧入口域名授权校验用 Nginx 内部反代绕过（服务器 /etc/nginx/conf.d/default.conf，不在本仓库）。
- 本次同步：根目录入口文件（shequ/wap/merchant/store/user/portal/enterprise/appapi/giftpick/pick/plugin.php，含 plugin.php 无参数判空修复）、.htaccess 禁止访问、百度地图 AK 替换（4 个文件）。新 AK 为浏览器端公开 key（Referer 白名单），非服务端密钥。
- 仍按清理规则排除：vendor/upload/runtime/cache/log/packapp/demo/file/tpl/static/cms/Lib/ORG 第三方大库、二进制/图片字体/.min.js、o2o.sql 及 20 个含真实密钥的配置文件。GitHub 副本不能直接部署，完整整站在服务器 /www/zhihui。
