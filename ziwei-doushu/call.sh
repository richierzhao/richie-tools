#!/usr/bin/env bash
# 紫微斗数一键排盘：call.sh --date YYYY-MM-DD --time HH:MM --gender male|female [--name 姓名] [--json]
set -euo pipefail
DIR="$(cd "$(dirname "$0")" && pwd)"
APP="$DIR"
if [ ! -x "$APP/node_modules/.bin/tsx" ]; then
  echo "首次运行，安装依赖中..." >&2
  (cd "$APP" && npm ci --ignore-scripts >&2)
fi
NODE_PATH="$DIR/shims${NODE_PATH:+:$NODE_PATH}" exec "$APP/node_modules/.bin/tsx" "$DIR/call.ts" "$@"
