#!/usr/bin/env python3
"""Read-only asset validation; emits aggregate evidence, never extracted text."""
import collections
import io
import re
import subprocess
import sys
import warnings
from PIL import Image, ExifTags
import xml.etree.ElementTree as ET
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
def review_embedded(im,counts):
    # Report only fixed categories; never print metadata values.
    exif=im.getexif()
    sensitive_tags={271,272,305,306,315,33432,37510,36867,36868,42016,42032,42033,42034,42035,42036,42037}
    for tag in exif:
        if tag==34853:counts["embedded_gps_blocks"]+=1
        if tag in sensitive_tags:counts["embedded_exif_identity_or_device_fields"]+=1
    for pointer in (34665,34853,40965):
        if pointer in exif:
            try:
                nested=exif.get_ifd(pointer)
                if pointer==34853 and nested:counts["embedded_gps_nonempty"]+=1
                for tag in nested:
                    if tag in sensitive_tags:counts["embedded_exif_identity_or_device_fields"]+=1
                inspect_metadata(nested,counts)
            except Exception:counts["embedded_exif_parse_errors"]+=1
    for k,v in im.info.items():
        key=str(k).lower()
        if "comment" in key:
            b=v.encode("utf-8","replace") if isinstance(v,str) else v if isinstance(v,bytes) else b""
            if re.fullmatch(rb"(?:Created with |Made with )?(?:GIMP|Inkscape|Adobe Photoshop|ImageMagick|Figma|Paint.NET)(?:[ 0-9.v-]*)",b.strip(),re.I):
                counts["embedded_comment_known_software"]+=1
            else:counts["embedded_comment_unresolved"]+=1
        if "xmp" in key:
            b=v.encode("utf-8","replace") if isinstance(v,str) else v if isinstance(v,bytes) else b""
            if len(b)>1024*1024 or b"<!DOCTYPE" in b.upper() or b"<!ENTITY" in b.upper():
                counts["embedded_xmp_parse_errors"]+=1
                continue
            try:
                root=ET.fromstring(b)
                for el in root.iter():
                    for name,val in [(el.tag,el.text or ""),*el.attrib.items()]:
                        local=name.rsplit("}",1)[-1].lower()
                        if val.strip() and re.search(r"gps|location|creator|author|artist|owner|contact|email|address|serial|person|description|comment|documentid|instanceid",local):
                            counts["embedded_xmp_review_fields"]+=1
                        inspect_metadata(val,counts)
                counts["embedded_xmp_parsed"]+=1
            except ET.ParseError:counts["embedded_xmp_parse_errors"]+=1

def non_png_trial(raw,counts):
    # Walk all marker segments, including between progressive scans.
    # Preserve entropy-coded bytes, stuffed FF bytes and restart markers.
    if not raw.startswith(b"\xff\xd8"):
        counts["trial_non_png_review"]+=1
        return
    offset=2
    out=bytearray(raw[:2])
    removed=0
    scans=0
    ended=False
    while offset<len(raw):
        start=offset
        if raw[offset]!=255:raise ValueError("invalid JPEG marker")
        while offset<len(raw) and raw[offset]==255:offset+=1
        if offset>=len(raw):raise ValueError("truncated JPEG")
        marker=raw[offset]
        offset+=1
        if marker==0xd9:
            out.extend(raw[start:offset])
            ended=True
            break
        if marker in (0,0xd8,1) or 0xd0<=marker<=0xd7:
            raise ValueError("unsupported standalone JPEG marker")
        if offset+2>len(raw):raise ValueError("invalid JPEG segment")
        length=int.from_bytes(raw[offset:offset+2],"big")
        end=offset+length
        if length<2 or end>len(raw):raise ValueError("invalid JPEG length")
        payload=raw[offset+2:end]
        if marker==0xfe or marker==0xe1 and payload.startswith((b"Exif\x00\x00",b"http://ns.adobe.com/xap/1.0/\x00",b"http://ns.adobe.com/xmp/extension/\x00")):
            removed+=1
        else:out.extend(raw[start:end])
        offset=end
        if marker==0xda:
            scans+=1
            scan_start=offset
            while offset<len(raw):
                if raw[offset]!=255:
                    offset+=1
                    continue
                boundary=offset
                while offset<len(raw) and raw[offset]==255:offset+=1
                if offset>=len(raw):raise ValueError("truncated JPEG scan")
                code=raw[offset]
                if code==0 or 0xd0<=code<=0xd7:
                    offset+=1
                    continue
                offset=boundary
                break
            out.extend(raw[scan_start:offset])
    if not ended or not scans or offset!=len(raw):
        raise ValueError("JPEG missing scan/EOI or trailing data")
    counts["trial_jpeg_scans_checked"]+=scans
    with Image.open(io.BytesIO(raw)) as before,Image.open(io.BytesIO(out)) as after:
        if before.getexif().get(274,1)!=1 or getattr(before,"n_frames",1)!=1:
            counts["trial_non_png_review"]+=1
            return
        before.load()
        after.load()
        if before.size!=after.size or before.mode!=after.mode or before.tobytes()!=after.tobytes():
            raise ValueError("JPEG pixels differ")
        for key in ("icc_profile","adobe","adobe_transform","dpi","jfif_density","jfif_unit"):
            if before.info.get(key)!=after.info.get(key):raise ValueError("JPEG render metadata differs")
        remaining=collections.Counter()
        review_embedded(after,remaining)
        inspect_metadata(after.info,remaining)
        if any(remaining[k] for k in ("embedded_gps_blocks","embedded_exif_identity_or_device_fields","embedded_xmp_review_fields","embedded_xmp_parse_errors","embedded_exif_parse_errors","embedded_comment_unresolved","metadata_priority_candidates","metadata_email_candidates")):
            counts["trial_residual_review"]+=1
            return
    counts["trial_jpeg_pixels_identical"]+=1
    counts["trial_jpeg_segments_removed"]+=removed
    return bytes(out)

def png_metadata_trial(raw,counts):
    # Remove only textual/EXIF chunks, retaining compressed image data,
    # palette, transparency, color profile and all other chunks byte-for-byte.
    import struct
    import zlib
    if not raw.startswith(b"\x89PNG\r\n\x1a\n"):
        return non_png_trial(raw,counts)
    offset=8
    out=bytearray(raw[:8])
    removed=0
    ended=False
    while offset<len(raw):
        if offset+12>len(raw):raise ValueError("truncated PNG chunk")
        length=struct.unpack_from(">I",raw,offset)[0]
        end=offset+12+length
        if end>len(raw):raise ValueError("invalid PNG chunk length")
        kind=raw[offset+4:offset+8]
        payload=raw[offset+8:end-4]
        crc=struct.unpack_from(">I",raw,end-4)[0]
        if zlib.crc32(kind+payload)&0xffffffff!=crc:raise ValueError("PNG CRC mismatch")
        if kind in {b"tEXt",b"zTXt",b"iTXt",b"eXIf"}:
            removed+=1
        else:out.extend(raw[offset:end])
        offset=end
        if kind==b"IEND":
            ended=True
            break
    if not ended or offset!=len(raw):raise ValueError("PNG trailing data or missing IEND")
    if not removed:
        counts["trial_no_removal_needed"]+=1
        return raw
    with Image.open(io.BytesIO(raw)) as before, Image.open(io.BytesIO(out)) as after:
        # EXIF orientation can affect display even with identical raw pixels.
        if before.getexif().get(274,1)!=1:
            counts["trial_orientation_review"]+=1
            return
        if getattr(before,"n_frames",1)!=1:
            counts["trial_multiframe_review"]+=1
            return
        before.load()
        after.load()
        if before.size!=after.size or before.mode!=after.mode or before.tobytes()!=after.tobytes() or before.convert("RGBA").tobytes()!=after.convert("RGBA").tobytes():
            raise ValueError("pixel mismatch")
        for key in ("icc_profile","gamma","srgb","chromaticity","transparency","dpi"):
            if before.info.get(key)!=after.info.get(key):raise ValueError("render metadata mismatch")
        remaining=collections.Counter()
        review_embedded(after,remaining)
        if any(remaining[k] for k in ("embedded_gps_blocks","embedded_exif_identity_or_device_fields","embedded_xmp_review_fields","embedded_xmp_parse_errors","embedded_exif_parse_errors","embedded_comment_unresolved")):
            counts["trial_residual_review"]+=1
            return
    counts["trial_pixels_identical"]+=1
    counts["trial_chunks_removed"]+=removed
    return bytes(out)

RESIDUAL_FIELDS = (
    "metadata_priority_candidates", "metadata_email_candidates",
    "embedded_gps_blocks", "embedded_gps_nonempty",
    "embedded_exif_identity_or_device_fields", "embedded_xmp_review_fields",
    "embedded_xmp_parse_errors", "embedded_exif_parse_errors",
    "embedded_comment_unresolved", "nonempty_author", "nonempty_artist",
    "nonempty_owner", "nonempty_location", "nonempty_gps",
    "nonempty_contact", "nonempty_description",
)
TRIAL_REVIEW_FIELDS = (
    "trial_non_png_review", "trial_orientation_review",
    "trial_multiframe_review", "trial_residual_review",
)

def residual_review(im):
    remaining=collections.Counter()
    inspect_metadata(im.info,remaining)
    inspect_metadata(dict(im.getexif()),remaining)
    review_embedded(im,remaining)
    return any(remaining[k] for k in RESIDUAL_FIELDS)

def acceptance_failures(counts):
    failures=[]
    if counts["assets_examined"]!=64 or counts["image_decoded"]!=54 or counts["font_decoded"]!=10:
        failures.append("scope")
    if counts["decode_failures"] or counts["oversize_review"]:
        failures.append("decode_or_size")
    if counts["images_trial_validated"]!=54:
        failures.append("incomplete_image_trials")
    if counts["assets_unresolved"] or counts["font_metadata_review_required"] or any(counts[k] for k in TRIAL_REVIEW_FIELDS):
        failures.append("residual_review")
    return failures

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
                if any(local[k] for k in RESIDUAL_FIELDS):
                    local["font_metadata_review_required"]+=1
                    local["assets_unresolved"]+=1
            else:
                with Image.open(io.BytesIO(raw)) as im:
                    im.verify()
                with Image.open(io.BytesIO(raw)) as im:
                    im.load()
                    inspect_metadata(im.info,local)
                    inspect_metadata(dict(im.getexif()),local)
                    review_embedded(im,local)
                    clean=png_metadata_trial(raw,local)
                if clean is None:
                    local["assets_unresolved"]+=1
                else:
                    with Image.open(io.BytesIO(clean)) as candidate:
                        candidate.load()
                        if residual_review(candidate):
                            local["assets_unresolved"]+=1
                        else:
                            local["images_trial_validated"]+=1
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
        if k.startswith(("field_","nonempty_","structured_","embedded_","trial_")):print("asset_metadata_"+k+"="+str(v))
    print("asset_visual_certification=0")
    for k in ("images_trial_validated","assets_unresolved","font_metadata_review_required"):
        print("asset_"+k+"="+str(counts[k]))
    failures=acceptance_failures(counts)
    print("asset_candidate_acceptance="+("blocked" if failures else "pass"))
    for reason in failures:print("asset_acceptance_failure="+reason)
    if failures:sys.exit(1)
if __name__=="__main__":
    try:main()
    except Exception:
        print("asset_review_error=1")
        sys.exit(2)
