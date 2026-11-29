#!/usr/bin/env python3
"""Read-only asset validation; emits aggregate evidence, never extracted text."""
import collections
import io
import re
import subprocess
import sys
import warnings
from PIL import Image
from fontTools.ttLib import TTFont
from git_content_audit import classify

def git(*args):
    return subprocess.check_output(["git",*args],stderr=subprocess.DEVNULL)
def group(p):
    p=p.lower()
    if b"/riferimenti/figma/" in p:return "design"
    if b"/assets/fonts/" in p or p.endswith((b".ttf",b".woff",b".woff2",b".otf")):return "font"
    if any(x in p for x in (b"/appicon.appiconset/",b"/launchimage.imageset/",b"/mipmap-",b"/assets/logo/")):return "app"
    return "other"
def inspect_metadata(value,counts):
    if isinstance(value,dict):
        for k,v in value.items():
            if re.search(r"gps|location|author|artist|owner|comment|description|xmp|exif|contact",str(k),re.I):
                counts["metadata_review_fields"]+=1
                key=str(k).lower()
                category=next((x for x in ("gps","location","author","artist","owner","comment","description","xmp","exif","contact") if x in key),"other")
                counts["field_"+category]+=1
                if isinstance(v,(str,bytes)):
                    b=v.encode("utf-8","replace") if isinstance(v,str) else v
                    if b.strip():counts["nonempty_"+category]+=1
                else:counts["structured_"+category]+=1
            inspect_metadata(v,counts)
    elif isinstance(value,(tuple,list)):
        for v in value:inspect_metadata(v,counts)
    elif isinstance(value,(str,bytes)):
        data=value.encode("utf-8","replace") if isinstance(value,str) else value
        if classify(data)&{"private_key","provider_token","iban_candidate","tax_id_candidate","credential_url"}:
            counts["metadata_priority_candidates"]+=1
        if re.search(rb"[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}",data):counts["metadata_email_candidates"]+=1
def main():
    paths=collections.defaultdict(set)
    for commit in git("rev-list","--all").splitlines():
        for row in git("ls-tree","-r","-z",commit.decode()).split(b"\0"):
            if not row:continue
            meta,p=row.split(b"\t",1)
            mode,kind,oid=meta.split()
            if kind==b"blob":paths[oid].add(group(p))
    counts=collections.Counter()
    warnings.simplefilter("error",Image.DecompressionBombWarning)
    for oid,groups in paths.items():
        if not groups or not groups<={"app","design","font"}:continue
        size=int(git("cat-file","-s",oid.decode()))
        if size>8*1024*1024:counts["oversize_review"]+=1;continue
        raw=git("cat-file","blob",oid.decode())
        # Restrict to actual known formats, including those without a NUL byte.
        isfont=raw[:4] in (b"\x00\x01\x00\x00",b"OTTO",b"wOFF",b"wOF2",b"ttcf")
        isimage=raw.startswith((b"\x89PNG\r\n\x1a\n",b"\xff\xd8\xff",b"GIF87a",b"GIF89a")) or raw[:4]==b"RIFF" and raw[8:12]==b"WEBP"
        if not(isfont or isimage):continue
        counts["assets_examined"]+=1
        local=collections.Counter()
        try:
            if isfont:
                with TTFont(io.BytesIO(raw),lazy=False) as font:
                    for table in font.keys():
                        if table!="GlyphOrder":font[table]
                    for rec in font["name"].names:
                        inspect_metadata(rec.toUnicode(errors="replace"),local)
                counts["font_decoded"]+=1
            else:
                with Image.open(io.BytesIO(raw)) as im:
                    im.verify()
                with Image.open(io.BytesIO(raw)) as im:
                    im.load()
                    inspect_metadata(im.info,local)
                    inspect_metadata(dict(im.getexif()),local)
                counts["image_decoded"]+=1
                counts["visual_review_required"]+=1
                if "design" in groups:counts["design_visual_review_required"]+=1
            if local:counts["assets_with_metadata_flags"]+=1
            counts.update(local)
        except Exception as exc:
            counts["decode_failures"]+=1
            print("asset_decode_failure="+oid.decode()+" error_type="+type(exc).__name__)
    for k in ("assets_examined","font_decoded","image_decoded","visual_review_required","design_visual_review_required","assets_with_metadata_flags","metadata_review_fields","metadata_priority_candidates","metadata_email_candidates","decode_failures","oversize_review"):
        print("asset_"+k+"="+str(counts[k]))
    for k,v in sorted(counts.items()):
        if k.startswith(("field_","nonempty_","structured_")):print("asset_metadata_"+k+"="+str(v))
    print("asset_visual_certification=0")
    if counts["decode_failures"] or counts["oversize_review"] or counts["assets_examined"]!=64:sys.exit(1)
if __name__=="__main__":
    try:main()
    except Exception:
        print("asset_review_error=1")
        sys.exit(2)
