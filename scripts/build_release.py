"""Create a WordPress-installable archive from the repository root."""
from pathlib import Path
import re
import zipfile

root = Path(__file__).resolve().parents[1]
header = (root / "simple-adguard.php").read_text(encoding="utf-8")
match = re.search(r"^\s*\*\s*Version:\s*(\d+\.\d+\.\d+)\s*$", header, re.M)
if not match:
    raise SystemExit("Missing plugin version")
version = match.group(1)
readme = (root / "readme.txt").read_text(encoding="utf-8")
if not re.search(rf"^Stable tag:\s*{re.escape(version)}\s*$", readme, re.M):
    raise SystemExit("Version mismatch: readme.txt")
if f"define('SAG_VERSION', '{version}')" not in header:
    raise SystemExit("Internal plugin version mismatch")
out = root / "dist" / f"Simple-AdGuard-v{version}-Release.zip"
out.parent.mkdir(exist_ok=True)
files = [root / name for name in (
    "simple-adguard.php", "uninstall.php", "readme.txt", "README.md",
    "LICENSE", "TESTING.md", "CHANGELOG.md", "CONTRIBUTING.md", "SECURITY.md",
    "docs/GETTING-STARTED.md", "docs/RELEASE-v1.1.1.md"
)]
for folder in ("assets", "includes"):
    files.extend(p for p in (root / folder).rglob("*") if p.is_file())
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    for p in sorted(files):
        if p.is_symlink() or not p.is_file():
            raise SystemExit(f"Invalid packaging input: {p}")
        relative = p.relative_to(root).as_posix()
        if relative == "README.md":
            # Screenshots are repository documentation, not WordPress runtime files.
            doc = p.read_text(encoding="utf-8")
            if "## Screenshots" in doc:
                start = doc.index("## Screenshots")
                end = doc.index("## Author", start)
                doc = doc[:start] + "## Screenshots\n\nView the [source repository](https://github.com/inkorithm53/Simple-AdGuard) for example screenshots. Appearance may vary depending on theme, settings and data.\n\n" + doc[end:]
            z.writestr("simple-adguard/" + relative, doc)
        else:
            z.write(p, "simple-adguard/" + relative)
with zipfile.ZipFile(out) as z:
    if z.testzip() or "simple-adguard/simple-adguard.php" not in z.namelist():
        raise SystemExit("Invalid plugin archive")
print(out)
