# 素材索引

- `members.json`：来自 `C:\Users\ybbyd\Downloads\实名制人员信息表_已清理.xlsx` 的 Sheet1，表头第 1 行，数据第 2–117 行，共 116 行；字段为姓名、电话、身份证号、工种原始值、工种填写值。身份证号与电话按单元格显示文本原样保留。
- `submit_members.py`：批量提交脚本，提交至 `http://192.168.1.118/admin/member_join_api.php?action=submit`，邀请码 `223181EF6A`。
- `submit_results.json`：逐行提交结果。
- `submit_log.txt`：逐行提交日志。
- `verify.php`：入库核对脚本。

工种填写规则：原始工种“木工”填“模板工”；空白工种填“钢筋工”；其他值保持原样。
