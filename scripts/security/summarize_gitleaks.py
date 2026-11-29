"""Aggregate redacted findings; never print paths, matches, identifiers or raw rule names."""
import collections
import json
import sys
def main():
    findings=json.load(open(sys.argv[1], encoding="utf-8"))
    counts=collections.Counter()
    unique=set()
    for f in findings:
        r=str(f.get("RuleID","")).lower()
        category=("private_key" if "private-key" in r else "github" if "github" in r else "ai_provider" if any(x in r for x in ("openai","anthropic","huggingface")) else "cloud" if any(x in r for x in ("aws","azure","gcp","google")) else "generic_api" if "generic" in r else "database" if any(x in r for x in ("database","postgres","mysql","mongo")) else "other")
        counts[category]+=1
        unique.add((category,f.get("Commit"),f.get("File"),f.get("StartLine")))
    print("independent_findings="+str(len(findings)))
    print("distinct_locations="+str(len(unique)))
    for k,v in sorted(counts.items()):print("category_"+k+"="+str(v))
if __name__=="__main__":
    try:main()
    except Exception:
        print("summary_error=1")
        sys.exit(2)
