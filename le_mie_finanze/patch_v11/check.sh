python3 - <<'PY'
t=open('/home/claude/finanze/index.html').read()
i=t.index('claude-artifacts-manifest');js=t[t.index('<script>',i)+8:t.rindex('</script>')]
open('/tmp/app.js','w').write(js)
PY
node --check /tmp/app.js && echo SYNTAX_OK
