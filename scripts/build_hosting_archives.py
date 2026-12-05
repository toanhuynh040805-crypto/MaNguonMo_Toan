#!/usr/bin/env python3
"""Build size-bounded, web-root-ready OpenShop ZIP files for InfinityFree.

Only include the Laravel runtime tree. Never package .env, logs, Git metadata,
tests or customer-uploaded assets. All ZIP members are rooted at htdocs/.
"""
from __future__ import annotations

from pathlib import Path
import sys
import zipfile
import zlib

ROOT = Path(__file__).resolve().parents[1]
OUTPUT = ROOT / "dist-hosting"
TARGET_BYTES = 6_800_000
MAX_BYTES = 8_000_000
PHP_LIMIT = 980_000
ROOT_FILES = ["artisan", "composer.json", "composer.lock"]
CORE_DIRS = ["app", "bootstrap", "config", "database", "public", "resources", "routes", "storage"]
EMPTY_DIRECTORIES = ["bootstrap/cache/", "storage/framework/cache/data/",
                     "storage/framework/sessions/", "storage/framework/views/",
                     "storage/logs/", "storage/app/public/products/"]
EXCLUDE_SUFFIXES = (".log", ".sqlite", ".sqlite3", ".bak")
EXCLUDE_FILES = {".env", ".env.example", ".env.production"}
ARCHIVE_NOTE = "UPLOAD_CAC_ZIP_VAO_HTDOCS.txt"


def included_files(section: str) -> list[Path]:
    dirs = CORE_DIRS if section == "core" else ["vendor"]
    found: list[Path] = []
    for directory in dirs:
        base = ROOT / directory
        if not base.is_dir():
            raise RuntimeError(f"Missing required deployment folder: {directory}")
        for path in base.rglob("*"):
            if not path.is_file() or path.is_symlink():
                continue
            rel = path.relative_to(ROOT)
            if any(part in {".git", ".github", "node_modules", "tests"} for part in rel.parts):
                continue
            if path.name in EXCLUDE_FILES or path.name.startswith(".env"):
                continue
            if path.suffix.lower() in EXCLUDE_SUFFIXES:
                continue
            # Never put customer-uploaded content or runtime caches into a deployment.
            if rel.parts[:3] == ("storage", "app", "public"):
                continue
            if rel.parts[:2] == ("bootstrap", "cache") and path.suffix.lower() == ".php":
                continue
            if rel.parts[:2] == ("storage", "logs"):
                continue
            if rel.parts[:2] == ("storage", "framework") and path.suffix.lower() != ".gitignore":
                continue
            if path.suffix.lower() == ".php" and path.stat().st_size > PHP_LIMIT:
                raise RuntimeError(f"PHP file exceeds InfinityFree's ~1 MB limit: {rel}")
            found.append(path)
    if section == "core":
        found += [ROOT / n for n in ROOT_FILES if (ROOT / n).is_file()]
    return sorted(set(found), key=lambda p: str(p.relative_to(ROOT)).lower())


def compressed_estimate(path: Path) -> int:
    """Estimate ZIP deflate entry bytes, including central directory overhead."""
    compressor = zlib.compressobj(level=6, wbits=-15)
    total = 0
    with path.open("rb") as stream:
        while chunk := stream.read(131072):
            total += len(compressor.compress(chunk))
    total += len(compressor.flush())
    return total + 120 + 2 * len(path.as_posix())


def write_archives(section: str) -> list[Path]:
    files = included_files(section)
    archives: list[Path] = []
    current: zipfile.ZipFile | None = None
    estimated = 0
    part = 0

    def new_archive() -> zipfile.ZipFile:
        nonlocal part, current, estimated
        if current:
            current.close()
        part += 1
        path = OUTPUT / f"openshop-{section}-{part:02d}.zip"
        archives.append(path)
        current = zipfile.ZipFile(path, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=6)
        estimated = 0
        if section == "core" and part == 1:
            current.writestr(".htaccess", (ROOT / "deployment/htdocs.htaccess").read_text(encoding="utf-8"))
            for directory in EMPTY_DIRECTORIES:
                current.writestr(directory, "")
        return current

    new_archive()
    for file in files:
        entry = file.relative_to(ROOT).as_posix()
        size = compressed_estimate(file)
        if size > TARGET_BYTES:
            raise RuntimeError(f"Single file too large for browser upload: {entry}")
        if estimated and estimated + size > TARGET_BYTES:
            new_archive()
        assert current is not None
        current.write(file, entry)
        estimated += size
    assert current is not None
    current.close()

    for archive in archives:
        if archive.stat().st_size > MAX_BYTES:
            raise RuntimeError(f"Archive exceeds {MAX_BYTES} bytes: {archive.name}")
    print(f"{section}: {len(files)} files in {len(archives)} upload part(s)")
    return archives


def main() -> None:
    OUTPUT.mkdir(exist_ok=True)
    for old_zip in OUTPUT.glob("*.zip"):
        old_zip.unlink()
    parts = write_archives("core") + write_archives("vendor")
    (OUTPUT / ARCHIVE_NOTE).write_text(
        "OPENSHOP - HUONG DAN UPLOAD INFINITYFREE\n"
        "1. Tai artifact OpenShop-InfinityFree-Upload tu GitHub Actions, giai nen 1 lan tren may.\n"
        "2. Trong Chrome, InfinityFree File Manager > htdocs > Upload & Unzip.\n"
        "3. Tai LAN LUOT TUNG FILE openshop-core-XX.zip va openshop-vendor-XX.zip.\n"
        "4. Sau giai nen, app/, public/, vendor/ phai nam NGAY TRONG htdocs/.\n"
        "5. Goi da chua file htdocs/.htaccess; KHONG chua .env hay mat khau.\n"
        "6. GIU NGUYEN htdocs/.env dang dung tren hosting, khong ghi de.\n"
        "7. GIU NGUYEN du lieu trong MySQL, khong chay migrate:fresh.\n"
        "8. Mo /up, trang chu, sau do kiem tra chatbot. Kiem tra /.env phai bi chan.\n"
        "9. Neu co anh upload rieng trong storage/app/public/products, giu nguyen thu muc do.\n",
        encoding="utf-8",
    )
    for part in parts:
        print(f"{part.name}: {part.stat().st_size / (1024 * 1024):.2f} MiB")


if __name__ == "__main__":
    try:
        main()
    except Exception as error:
        print(f"Packaging failed: {error}", file=sys.stderr)
        sys.exit(1)
