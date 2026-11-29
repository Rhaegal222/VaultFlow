set -e
cd /home/claude/v11
cp /home/claude/finanze/index.v10.html /home/claude/finanze/index.html
for p in "$@"; do python3 $p.py; echo "$p ok"; done
