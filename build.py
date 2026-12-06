from pathlib import Path
import ast
import datetime
import gzip
import hashlib
import io
import re
import tarfile
import xml.etree.ElementTree as ET

root = Path(__file__).resolve().parent
versions = list(root.glob("*/version.xml"))
if len(versions) != 1:
    raise SystemExit("Expected one plugin directory with version.xml")
plugin = versions[0].parent
version = ET.parse(versions[0]).getroot()
name = version.findtext("application")
release = version.findtext("release")
if name != plugin.name or not re.fullmatch(r"[0-9]+(?:[.][0-9]+){3}", release or ""):
    raise SystemExit("Invalid plugin name or version")
timestamp = int(datetime.datetime.fromisoformat(version.findtext("date")).replace(tzinfo=datetime.timezone.utc).timestamp())
key_sets = []
for locale in ("bg", "en"):
    content = (plugin / "locale" / locale / "locale.po").read_text(encoding="utf-8")
    keys = re.findall(r'^msgid "([^"\n]+)"$', content, re.M)
    if len(keys) != len(set(keys)) or not keys:
        raise SystemExit("Missing or duplicate translation keys")
    key_sets.append(set(keys))
    for line in content.splitlines():
        if line.startswith(('msgid ', 'msgstr ', '"')):
            ast.literal_eval(line[line.index('"'):])
if key_sets[0] != key_sets[1]:
    raise SystemExit("Bulgarian and English translation keys differ")
dist = root / "dist"
dist.mkdir(exist_ok=True)
package = dist / f"{name}-{release}.tar.gz"
allowed_suffixes = {".php", ".js", ".css", ".xml", ".po", ".txt", ".md"}
members = []
with package.open("wb") as output:
    with gzip.GzipFile(filename="", mode="wb", fileobj=output, mtime=timestamp) as compressed:
        with tarfile.open(fileobj=compressed, mode="w", format=tarfile.USTAR_FORMAT) as archive:
            for source in sorted(plugin.rglob("*")):
                if source.is_symlink():
                    raise SystemExit(f"Symlinks are not allowed: {source}")
                if not source.is_file():
                    continue
                if source.suffix not in allowed_suffixes:
                    raise SystemExit(f"Unexpected package file: {source}")
                relative = source.relative_to(root).as_posix()
                data = source.read_bytes()
                info = tarfile.TarInfo(relative)
                info.size = len(data)
                info.mode = 0o644
                info.mtime = timestamp
                info.uid = info.gid = 0
                info.uname = info.gname = ""
                archive.addfile(info, io.BytesIO(data))
                members.append(relative)
with tarfile.open(package, "r:gz") as archive:
    if archive.getnames() != members:
        raise SystemExit("Archive member verification failed")
    for member in archive:
        if not member.isfile() or not member.name.startswith(name + "/") or ".." in member.name.split("/"):
            raise SystemExit("Invalid archive path")
        if archive.extractfile(member).read() != (root / member.name).read_bytes():
            raise SystemExit("Archive contents differ from source")
digest = hashlib.sha256(package.read_bytes()).hexdigest()
(dist / "SHA256SUMS.txt").write_text(f"{digest}  {package.name}\n", encoding="utf-8")
print(f"PACKAGE_OK: {package.name} ({len(members)} files)")
print(f"SHA256: {digest}")
