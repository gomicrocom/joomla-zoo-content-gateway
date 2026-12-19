#!/usr/bin/env python3
"""Build a development installation archive; does not deploy it."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import xml.etree.ElementTree as ET

root = Path(__file__).resolve().parents[1]
extension = root / "extension"
version = ET.parse(extension / "zoocontentgateway.xml").findtext("version")
out = root / "dist" / f"com_zoocontentgateway-{version}.zip"
out.parent.mkdir(exist_ok=True)
with ZipFile(out, "w", compression=ZIP_DEFLATED) as archive:
    for path in sorted(extension.rglob("*")):
        if path.is_file():
            archive.write(path, path.relative_to(extension))
    archive.write(root / "LICENSE", "LICENSE")
with ZipFile(out) as archive:
    assert archive.testzip() is None
print(out)
