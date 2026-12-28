# 万象深渊 · 0.2.0 Alpha 1

Godot 4 单机放置 RPG。角色自动施法，玩家决定技能搭配、装备改制、出战灵宠和远征路线。通关车迟国后，每张地图都可以逐阶挑战至第 10 阶。

[新版设计文档](docs/10-economy-v02.md) · [手动试玩清单](docs/11-playtest-v02.md) · [离线阅读页](reader.html) · [通货图鉴](docs/figures/currency-v02.png) · [装备图鉴](docs/figures/equipment-v02.png)

| 地图 | 普通怪物 | 首领 | 加权掉落 |
| --- | --- | --- | --- |
| 东海龙宫 | 虾兵、蟹将 | 无 | 瘟癀阵图、乾坤弓、金刚琢 |
| 梅山 | 野猪精、长蛇精 | 袁洪 | 刑天盾、如意金箍棒、凤翅紫金冠 |
| 车迟国 | 鹿精、羊精 | 虎力大仙 | 定海珠、招妖幡、锁子黄金甲、藕丝步云履 |

装备、敌人、技能、通货和灵宠等名称取自本地 `honghuang-main`。数值、技能效果、怪物编队和掉落关系是游戏设计参数。角色最高 35 级，可用六个主动技能、十二个辅助、六条天赋分支和三种灵宠。普通怪每图分别有 32、59、87 只。十种装备基底各有四档名称和像素图标。终局阵法、多角色与额外首领留待后续版本开发。

## 运行试玩版

Windows 64 位版解压后双击 `Wanxiang.exe`。从源码启动时，用 Godot 4.8 stable 标准版导入 [game/project.godot](game/project.godot)，按 F5 运行。无需联网、账号或原始资料库。

- 新档选择招式和灵宠。首次打通东海龙宫会暂停，便于试穿装备、选择辅助和决定是否开启离线连刷。
- 空格暂停或继续。数字 1、2、4 切换倍率。R 打断。M 远征，I 背包管理，F 筛选，C 通货，K 技能，T 天赋，L 战报，Esc 返回或打开设置，F11 切换全屏。
- 回收只得铜币。1000 铜币可手动兑换 1 金币。5 级后在背包选择未上锁的非传世装备，点击改制。每次消耗对应通货和金币。自动重塑仅支持精制装备，命中条件或达到预算时停止。
- 背包选中装备后可比较属性。技能页可保存三套技能、天赋与灵宠方案。换装和调整方案在下一局生效。远征页的“查掉率”可查看十件传世装备的掉率并选图。
- 离线连刷默认关闭。开启后仅在已通关地图、未暂停且仍有远征次数时推进。自动保存间隔为 5 秒，关键操作和退出时也会保存。
- Windows 存档目录为 `%APPDATA%\WanxiangShenyuan`。新版双槽 `v02.a.dat`、`v02.b.dat` 交替写入。退出后一起备份。若两份均不存在，首次启动会尝试读取 V0.1 的 `run.a.dat`、`run.b.dat`，保留旧文件。旧铜钱等额转铜币，碎料每份补 20 铜币，已过关卡补发首胜通货和金币。迁移后暂停，未结算局重新开始，跨版本离线时间不补算。

## 导出 Windows 版

安装 Godot 4.8 stable 对应的导出模板，打开工程后在“项目 → 导出”选择 Windows Desktop。也可以将引擎加入 PATH，在仓库根目录执行以下命令。

```powershell
New-Item -ItemType Directory -Force -Path game/build
godot --headless --path game --export-release "Windows Desktop" build/Wanxiang.exe
```

导出预设将资源嵌入单个 x86-64 可执行文件。分发时一并附上 [licenses](game/licenses) 和试玩说明。工程中 [core](game/core) 负责模拟、掉落、天赋和存档，[ui](game/ui) 负责战斗演出、界面与输入。[素材说明](game/licenses/credits.txt) 列出了来源与许可。

## 游戏数据与文档

当前工程直接读取以下四份配表。更改名称或图标时，需保持基底类型和通货顺序稳定，以便读取玩家存档。

- [内容](game/content/content.v02.json) 记录怪物、技能、传世装备和地图编队。
- [地图数值](game/content/rules.v02.json) 记录基础收入、掉落品质和数量。升级公式与各阶倍率在 [session.gd](game/core/session.gd) 和 [economy.gd](game/core/economy.gd) 中实现。
- [分阶装备](game/content/bases.v02.json) 记录十类装备的四档名称与出处。词缀规则见 [loot.gd](game/core/loot.gd)。
- [通货](game/content/currency.v02.json) 记录名称、用途、手续费和主要产地。消耗与操作规则见 [forge.gd](game/core/forge.gd)。

### V0.1 设计与示例留档

- [游戏内容配表](examples/content.v01.json) 收录 69 个名称，含 61 个首版条目和 8 个终局候选条目。`entries` 保存 ID、中文名和出处，`stages` 保存逐波编成、首领和定向掉落。
- [数值配表](examples/rules.v01.json) 保存升级、通关收益、品质权重与计算样例。按地图 ID 和内容配表关联。

- [01　玩法与首版内容](docs/01-product.md)
- [02　战斗、构筑与宠物](docs/02-combat.md)
- [03　装备、掉落与经济](docs/03-loot.md)
- [04　地图、自动远征与离线结算](docs/04-expedition.md)
- [05　终局首领与阵法](docs/05-endgame.md)
- [06　界面、交互与视听反馈](docs/06-interface.md)
- [07　Godot 4 工程与数据契约](docs/07-godot.md)
- [08　实施计划、测试与发布](docs/08-delivery.md)

## 配表与阅读页维护

使用 Python 3.10 及以上，在仓库根目录执行以下命令。构建阅读页需保留现有 `reader.html` 并安装 `markdown-it-py` 4。原始资料库不随项目分发。`tools/verify_rules.py`、`tools/check_sources.py` 和 `game/tests` 对应旧版基线。

```powershell
python -m pip install "markdown-it-py>=4,<5"
python tools/build_reader.py
```
