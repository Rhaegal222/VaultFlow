#!/usr/bin/env python3
"""Inventory binary retention candidates across every visible historical tree.
No source contents, arbitrary filenames, or extracted text are emitted.
"""
import collections
import pathlib
import subprocess
import tempfile
import sys
from selective_rehearsal import obsolete
from git_content_audit import classify

def git(*args):
    return subprocess.check_output(["git",*args],stderr=subprocess.DEVNULL)
def main():
    paths=collections.defaultdict(set)
    for commit in git("rev-list","--all").splitlines():
        for row in git("ls-tree","-r","-z",commit.decode()).split(b"\0"):
            if not row:continue
            meta,p=row.split(b"\t",1)
            mode,kind,oid=meta.split()
            if kind==b"blob":paths[oid].add((p,mode))
    counts=collections.Counter()
    with tempfile.TemporaryDirectory() as d:
        tmp=pathlib.Path(d)/"blob"
        for oid,locations in paths.items():
            size=int(git("cat-file","-s",oid.decode()))
            if size>8*1024*1024:
                counts["oversize_review"]+=1
                continue
            data=git("cat-file","blob",oid.decode())
            if b"\0" not in data:continue
            tmp.write_bytes(data)
            mime=subprocess.check_output(["file","--brief","--mime-type",str(tmp)],stderr=subprocess.DEVNULL).strip()
            flags=classify(data)
            remove=bool(flags&{"private_key","provider_token","iban_candidate","tax_id_candidate"}) or all(obsolete(p,m) for p,m in locations)
            scope="excluded_by_candidate_policy" if remove else "retained_review"
            counts[scope]+=1
            if mime.startswith(b"image/"):kind="image"
            elif mime.startswith(b"font/") or mime in {b"application/font-woff",b"application/vnd.ms-fontobject"}:kind="font"
            elif mime==b"application/pdf":kind="pdf"
            elif mime in {b"application/zip",b"application/x-7z-compressed",b"application/gzip"}:kind="archive"
            else:kind="other"
            counts[scope+"_"+kind]+=1
            if not remove:
                # Object IDs permit authorized local examination without exposing names.
                print("retained_binary="+oid.decode()+" type="+kind+" bytes="+str(size))
                # Classify every historical alias, not only paths at branch tips.
                groups=set()
                for path,mode in locations:
                    low=path.lower()
                    if b"/fastlane/screenshots/" in low:group="store_screenshot"
                    elif low.endswith((b".cer",b".mobileprovision",b".p12",b".pfx")):group="signing"
                    elif low.endswith(b".pyc"):group="bytecode"
                    elif b"/riferimenti/figma/" in low:group="design_reference"
                    elif b"/assets/fonts/" in low or low.endswith((b".ttf",b".woff",b".woff2",b".otf")):group="font_asset"
                    elif b"/appicon.appiconset/" in low or b"/launchimage.imageset/" in low or b"/mipmap-" in low or b"/assets/logo/" in low:group="app_asset"
                    else:group="other_path"
                    groups.add(group)
                print("retained_alias_classes="+oid.decode()+" "+",".join(sorted(groups)))
                if oid==b"e6a6e18bd9ae9f4d3fe045d196454cd021da2182":
                    for path,mode in sorted(locations):
                        # Only disclose known application path prefixes and ordinary
                        # asset filenames, otherwise report a local-review marker.
                        if path.startswith((b"valueflow_app/",b"vaultflow_app/",b"vaultflow_next/",b"vaultflow_frontend/",b"le_mie_finanze/")):
                            import re
                            if re.fullmatch(rb"[A-Za-z0-9_./@-]{1,200}",path) and any(x in path.lower() for x in (b"/assets/",b"/screenshots/",b"/riferimenti/")):
                                print("target_asset_path="+path.decode())
                                continue
                        print("target_other_path_review=1")
    for k,v in sorted(counts.items()):print("binary_scope_"+k+"="+str(v))
    print("binary_scope_semantic_certification=0")
if __name__=="__main__":
    try:main()
    except Exception:
        print("binary_scope_error=1")
        sys.exit(2)
