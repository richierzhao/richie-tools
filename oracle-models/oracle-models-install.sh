#!/usr/bin/env bash
# 甲骨文 Always Free ARM (2 OCPU / 12GB) 小模型部署
# 在新建的 Ubuntu 22.04/24.04 ARM 实例上以普通用户运行：bash oracle-models-install.sh
# 只把 Ollama 绑在本机 127.0.0.1，不直接暴露到公网；对外调用走 SSH 隧道或带密钥的反向代理（见说明文件）。
set -euo pipefail

echo "==> 系统信息"
uname -m
free -h
df -h /

echo "==> 安装 Ollama（官方脚本，支持 linux arm64）"
if ! command -v ollama >/dev/null 2>&1; then
  curl -fsSL https://ollama.com/install.sh | sh
fi

echo "==> 限制同时加载的模型数，避免 12GB 内存被撑爆"
sudo mkdir -p /etc/systemd/system/ollama.service.d
sudo tee /etc/systemd/system/ollama.service.d/override.conf >/dev/null <<'EOF'
[Service]
Environment="OLLAMA_HOST=127.0.0.1:11434"
Environment="OLLAMA_MAX_LOADED_MODELS=1"
Environment="OLLAMA_NUM_PARALLEL=1"
Environment="OLLAMA_KEEP_ALIVE=10m"
EOF
sudo systemctl daemon-reload
sudo systemctl enable --now ollama
sleep 3

echo "==> 拉取小模型（磁盘约占 5GB，200GB 免费盘足够）"
# 中文对话主力
ollama pull qwen2.5:3b
# 代码
ollama pull qwen2.5-coder:3b
# 向量 / embedding（做知识库检索用）
ollama pull bge-m3

echo "==> 自检"
ollama list
curl -s http://127.0.0.1:11434/api/tags | head -c 500; echo
curl -s http://127.0.0.1:11434/v1/chat/completions \
  -H "Content-Type: application/json" \
  -d '{"model":"qwen2.5:3b","messages":[{"role":"user","content":"用一句话介绍你自己"}],"stream":false}' \
  | head -c 800; echo

echo "完成。Ollama 只监听本机 11434，不要在甲骨文安全列表里把 11434 开到公网。"
echo "本机调用：curl http://127.0.0.1:11434/v1/chat/completions ..."
echo "远程调用：先 ssh -L 11434:127.0.0.1:11434 ubuntu@<服务器IP>，再访问本地 11434；"
echo "或按说明文件加 Caddy + 密钥反向代理后再对外。"
