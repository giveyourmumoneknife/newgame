# 万象深渊 · 0.1.0 Alpha 1

Godot 4 单机放置 RPG。角色自动施法，玩家决定技能搭配、装备、出战宠物和远征路线。首版目标是打通东海龙宫、梅山、车迟国后，能根据战报优化构筑，定向刷取想要的装备。

| 地图 | 普通怪物 | 首领 | 加权掉落 |
| --- | --- | --- | --- |
| 东海龙宫 | 虾兵、蟹将 | 无 | 瘟癀阵图、乾坤弓、金刚琢 |
| 梅山 | 野猪精、长蛇精 | 袁洪 | 刑天盾、如意金箍棒、凤翅紫金冠 |
| 车迟国 | 鹿精、羊精 | 虎力大仙 | 定海珠、招妖幡、锁子黄金甲、藕丝步云履 |

装备、敌人、技能和宠物等名称取自本地 `honghuang-main`。游戏中的数值、技能效果、怪物编队和掉落关系是设计参数。试玩版包含以上三张地图、20 级角色成长、六个主动技能、十二个辅助、六条天赋分支和三种灵宠。终局阵法与额外首领属于后续版本。

## 运行试玩版

Windows 64 位版解压后双击 `Wanxiang.exe`。从源码启动时，用 Godot 4.8 stable 标准版导入 [game/project.godot](game/project.godot)，按 F5 运行。无需联网、账号或原始资料库。首次试玩可用[这份清单](docs/09-playtest.md)记录问题。

- 新档选择招式和灵宠。首次打通东海龙宫会暂停，便于试穿装备、选择辅助和决定是否开启离线连刷。
- 空格暂停或继续。数字 1、2、4 切换倍率。R 打断。M 远征，I 背包管理，K 技能，T 天赋，L 战报，Esc 返回或打开设置，F11 切换全屏。
- 背包选中装备后可比较属性。技能页可保存三套技能、天赋与灵宠方案。换装和调整方案在下一局生效。远征页的“查掉率”可查看十件传世装备的掉率并选图。
- 离线连刷默认关闭。开启后仅在已通关地图、未暂停且仍有远征次数时推进。自动保存间隔为 5 秒，关键操作和退出时也会保存。
- Windows 存档目录为 `%APPDATA%\WanxiangShenyuan`。双槽文件 `run.a.dat`、`run.b.dat` 交替写入。备份时先退出游戏，再一起复制两份存档。内部版本的存档格式可能调整。

## 导出 Windows 版

安装 Godot 4.8 stable 对应的导出模板，打开工程后在“项目 → 导出”选择 Windows Desktop。也可以将引擎加入 PATH，在仓库根目录执行以下命令。

```powershell
New-Item -ItemType Directory -Force -Path game/build
godot --headless --path game --export-release "Windows Desktop" build/Wanxiang.exe
```

导出预设将资源嵌入单个 x86-64 可执行文件。分发时一并附上 [licenses](game/licenses) 和试玩说明。工程中 [core](game/core) 负责模拟、掉落、天赋和存档，[ui](game/ui) 负责战斗演出、界面与输入。[素材说明](game/licenses/credits.txt) 列出了来源与许可。

## 游戏数据与文档

运行时读取 [game/content](game/content) 中的 JSON。编辑下方示例配表后，需要将对应文件同步到该目录再导出。以下章节描述完整设计目标，当前试玩范围和操作以本页及试玩清单为准。

- [游戏内容配表](examples/content.v01.json) 收录 69 个名称，含 61 个首版条目和 8 个终局候选条目。`entries` 保存 ID、中文名和出处，`stages` 保存逐波编成、首领和定向掉落。
- [数值配表](examples/rules.v01.json) 保存升级、通关收益、品质权重与计算样例。按地图 ID 和内容配表关联。
- [离线开发文档](reader.html) 下载后用浏览器打开，首页可切换地图预览怪物、首领和掉落。

- [01　玩法与首版内容](docs/01-product.md)
- [02　战斗、构筑与宠物](docs/02-combat.md)
- [03　装备、掉落与经济](docs/03-loot.md)
- [04　地图、自动远征与离线结算](docs/04-expedition.md)
- [05　终局首领与阵法](docs/05-endgame.md)
- [06　界面、交互与视听反馈](docs/06-interface.md)
- [07　Godot 4 工程与数据契约](docs/07-godot.md)
- [08　实施计划、测试与发布](docs/08-delivery.md)

## 配表与阅读页维护

Python 3.10 及以上，从项目根目录执行。前两条命令只需要标准库。名称校验默认从本地 `honghuang-main` 查找原文，也可将资料路径作为命令行参数。原始资料不随项目分发。构建阅读页需保留现有 `reader.html` 并安装 `markdown-it-py` 4。

```powershell
python tools/verify_rules.py
python tools/check_sources.py
python -m pip install "markdown-it-py>=4,<5"
python tools/build_reader.py
```
