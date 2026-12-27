# 万象深渊 · 开发文档 V0.1

Godot 4 单机放置 RPG。角色自动施法，玩家决定技能搭配、装备、出战宠物和远征路线。首版目标是打通东海龙宫、梅山、车迟国后，能根据战报优化构筑，定向刷取想要的装备。

| 地图 | 普通怪物 | 首领 | 加权掉落 |
| --- | --- | --- | --- |
| 东海龙宫 | 虾兵、蟹将 | 无 | 瘟癀阵图、乾坤弓、金刚琢 |
| 梅山 | 野猪精、长蛇精 | 袁洪 | 刑天盾、如意金箍棒、凤翅紫金冠 |
| 车迟国 | 鹿精、羊精 | 虎力大仙 | 定海珠、招妖幡、锁子黄金甲、藕丝步云履 |

装备、敌人、技能和宠物等名称取自本地 `honghuang-main`。游戏中的数值、技能效果、怪物编队和掉落关系是设计参数。当前交付文档与配表，尚未创建 Godot 工程。

## 游戏数据与文档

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

## 检查与更新

Python 3.10 及以上，从项目根目录执行。前两条命令只需要标准库。名称校验默认从本地 `honghuang-main` 查找原文，也可将资料路径作为命令行参数。原始资料不随项目分发。构建阅读页需保留现有 `reader.html` 并安装 `markdown-it-py` 4。

```powershell
python tools/verify_rules.py
python tools/check_sources.py
python -m pip install "markdown-it-py>=4,<5"
python tools/build_reader.py
```
