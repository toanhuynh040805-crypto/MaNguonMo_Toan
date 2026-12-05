#!/usr/bin/env python3
"""Prevent student-project/demo language from resurfacing in rendered OpenShop UI.

Only checks strings in storefront templates and user-facing assistant responses.
Documentation, source-image attribution and legally necessary notices are allowed.
"""
from __future__ import annotations

import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
TEMPLATES = ROOT / "resources" / "views"
EXTRA = [ROOT / "app" / "Services" / "ShoppingAssistant.php",
         ROOT / "public" / "js" / "chatbot.js"]
BANNED = re.compile(
    r"(?<![A-Za-z])demo(?![A-Za-z])|đồ án|học phần|"
    r"giá minh họa|kho mẫu|dữ liệu (?:mẫu|thử nghiệm)|"
    r"đơn (?:đặt )?thử nghiệm|phục vụ môn học|"
    r"website (?:bán hàng )?demo",
    re.IGNORECASE,
)

def main() -> int:
    paths = sorted(TEMPLATES.rglob("*.blade.php")) + EXTRA
    violations = []
    for path in paths:
        for line_no, line in enumerate(path.read_text(encoding="utf-8-sig").splitlines(), 1):
            if BANNED.search(line):
                violations.append(f"{path.relative_to(ROOT)}:{line_no}: {line.strip()[:150]}")
    if violations:
        print("FAIL: project-demo copy is still shown to customers:")
        print("\n".join(violations))
        return 1
    print(f"PASS: {len(paths)} UI/assistant files checked; no course/demo labels.")
    return 0

if __name__ == "__main__":
    raise SystemExit(main())
