# richie 的小工具仓库

这里放代码和脚本，不放模型文件和大文件。

## oracle-models
甲骨文 Always Free（2 核 / 12GB ARM）开通后装小模型的清单和一键脚本：
- `oracle-models/部署清单.md`：建机规格和注意事项
- `oracle-models/oracle-models-install.sh`：装 Ollama 并拉 qwen2.5:3b、qwen2.5-coder:3b、bge-m3

模型本体（约 5GB）留在服务器上下载，不进 GitHub；仓库里只有几 KB 的脚本，离 GitHub 的容量上限很远。

## 约定
- 密码、密钥、`.env` 不进仓库（已在 .gitignore 里拦住）
- Ollama 只绑本机 127.0.0.1，不把 11434 开到公网
