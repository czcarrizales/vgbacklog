#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "Deploying VGBacklog..."

mkdir -p "$HOME/public_html"
cp -R public/. "$HOME/public_html/"

echo "Deployment successful!"
echo "https://artemis.cs.csub.edu/~vgbacklog/"