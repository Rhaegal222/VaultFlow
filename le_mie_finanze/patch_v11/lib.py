import re
F='/home/claude/finanze/index.html'
class Doc:
    def __init__(s): s.t=open(F,encoding='utf8').read()
    def rep(s,old,new,n=1):
        c=s.t.count(old)
        if c!=n: raise SystemExit(f'rep count {c}!={n}: {old[:100]!r}')
        s.t=s.t.replace(old,new)
    def sub(s,pat,new,n=1,flags=re.M):
        t,c=re.subn(pat,new,s.t,flags=flags)
        if c!=n: raise SystemExit(f'sub count {c}!={n}: {pat[:100]!r}')
        s.t=t
    def span(s,name):
        m=re.search(r'^(?:async )?function '+re.escape(name)+r'\(|^(?:const|let) '+re.escape(name)+r'\s*=',s.t,re.M)
        if not m: raise SystemExit('no block '+name)
        st=m.start(); lines=s.t[st:].split('\n'); end=1
        while end<len(lines) and lines[end][:1] in (' ','\t','}'): end+=1
        return st, st+len('\n'.join(lines[:end]))+1
    def fn(s,name,new):
        a,b=s.span(name); s.t=s.t[:a]+new.rstrip('\n')+'\n'+s.t[b:]
    def get(s,name):
        a,b=s.span(name); return s.t[a:b]
    def delfn(s,*names):
        for n in names: s.fn(n,'')
    def before(s,anchor,new):
        s.rep(anchor,new+anchor)
    def save(s): open(F,'w',encoding='utf8').write(s.t)
