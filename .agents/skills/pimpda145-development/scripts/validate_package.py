#!/usr/bin/env python3
"""Read-only validator for the PIMPDA 145 governance pack v2.

Run from any directory:
    python .agents/skills/pimpda145-development/scripts/validate_package.py

This checks package completeness and selected cross-document invariants only.
It does not inspect or test the website application and cannot enforce approvals.
"""
from __future__ import annotations

import re
import sys
from pathlib import Path

SCRIPT = Path(__file__).resolve()
SKILL_DIR = SCRIPT.parents[1]
PROJECT_ROOT = SCRIPT.parents[4]
SKILL_FILE = SKILL_DIR / "SKILL.md"

REQUIRED_FILES = [
    "AGENTS.md",
    "PROJECT_DECISIONS.md",
    "DEVELOPMENT-ROADMAP.md",
    "PROJECT-STATUS.md",
    "MASTER-PROMPT.md",
    "TRACEABILITY-MATRIX.md",
    "RISK-REGISTER.md",
    "RELEASE-CHECKLIST.md",
    "README.md",
    ".agents/skills/pimpda145-development/SKILL.md",
    ".agents/skills/pimpda145-development/references/feature-spec.md",
    ".agents/skills/pimpda145-development/references/data-model.md",
    ".agents/skills/pimpda145-development/references/workflows-and-acceptance.md",
    ".agents/skills/pimpda145-development/references/ROADMAP-QUICK-REFERENCE.md",
    ".agents/skills/pimpda145-development/references/SECURITY-PRIVACY.md",
    ".agents/skills/pimpda145-development/references/TEST-STRATEGY.md",
    ".agents/skills/pimpda145-development/scripts/validate_package.py",
    "prompts/START-HERE.md",
    "prompts/PHASE-00-AUDIT.md",
    "prompts/PHASE-01-REQUIREMENTS.md",
    "prompts/PHASE-02-ARCHITECTURE-DATABASE.md",
    "prompts/PHASE-03-UIUX.md",
    "prompts/PHASE-04-FOUNDATION-AUTH.md",
    "prompts/PHASE-05-MEMBERSHIP-PORTALS.md",
    "prompts/PHASE-06-ORGANIZATION-CONTENT.md",
    "prompts/PHASE-07-ACHIEVEMENTS-CERTIFICATES.md",
    "prompts/PHASE-08-UKT.md",
    "prompts/PHASE-09-ADMIN-REPORTING.md",
    "prompts/PHASE-10-QA-SECURITY.md",
    "prompts/PHASE-11-DEPLOYMENT.md",
    "prompts/IMPLEMENT-FEATURE.md",
    "prompts/BUGFIX.md",
    "prompts/CHANGE-APPROVAL.md",
    "prompts/CODE-REVIEW.md",
    "prompts/RELEASE-GATE.md",
    "templates/PHASE-REPORT.md",
    "templates/DECISION-REQUEST.md",
    "templates/TEST-REPORT.md",
]

EXPECTED_DECISION_PHRASES = [
    "1.145",
    "Tingkatan/jabatan",
    "Semua Kader dan Pendekar",
    "UKT Pimda",
    "UKT Cabang",
    "Menunggu referensi",
]

EXPECTED_PHASES = [f"Tahap {i:02d}" for i in range(12)]


def parse_frontmatter(path: Path) -> tuple[dict[str, str], str]:
    content = path.read_text(encoding="utf-8")
    if not content.startswith("---\n"):
        raise ValueError("SKILL.md harus dimulai dengan YAML frontmatter '---'.")
    parts = content.split("---", 2)
    if len(parts) < 3:
        raise ValueError("Delimiter YAML frontmatter penutup tidak ditemukan.")
    metadata: dict[str, str] = {}
    for raw_line in parts[1].splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or ":" not in line:
            continue
        key, value = line.split(":", 1)
        metadata[key.strip()] = value.strip().strip("\"'")
    return metadata, parts[2]


def main() -> int:
    errors: list[str] = []
    warnings: list[str] = []

    for relative in REQUIRED_FILES:
        if not (PROJECT_ROOT / relative).is_file():
            errors.append(f"File wajib tidak ditemukan: {relative}")

    if SKILL_FILE.is_file():
        try:
            metadata, body = parse_frontmatter(SKILL_FILE)
            skill_name = metadata.get("name", "")
            description = metadata.get("description", "")
            if not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+)*", skill_name):
                errors.append("Nama skill harus lowercase kebab-case.")
            if len(skill_name) > 64:
                errors.append("Nama skill melebihi 64 karakter.")
            if not description:
                errors.append("Description skill wajib diisi.")
            if len(description) > 1024:
                errors.append("Description skill melebihi 1024 karakter.")
            if skill_name != SKILL_DIR.name:
                errors.append("Nama skill harus sama dengan nama folder skill.")
            if len(body.splitlines()) > 500:
                warnings.append("SKILL.md lebih dari 500 baris; pindahkan rincian tambahan ke references.")
            for expected in (
                "PROJECT_DECISIONS.md",
                "feature-spec.md",
                "data-model.md",
                "workflows-and-acceptance.md",
                "SECURITY-PRIVACY.md",
                "TEST-STRATEGY.md",
            ):
                if expected not in body:
                    warnings.append(f"SKILL.md belum merujuk {expected}.")
        except Exception as exc:  # report malformed metadata instead of crashing
            errors.append(f"Tidak dapat membaca metadata skill: {exc}")

    decisions_path = PROJECT_ROOT / "PROJECT_DECISIONS.md"
    if decisions_path.is_file():
        decisions = decisions_path.read_text(encoding="utf-8")
        for phrase in EXPECTED_DECISION_PHRASES:
            if phrase not in decisions:
                errors.append(f"Frasa keputusan penting tidak ditemukan: {phrase}")

    roadmap_path = PROJECT_ROOT / "DEVELOPMENT-ROADMAP.md"
    if roadmap_path.is_file():
        roadmap = roadmap_path.read_text(encoding="utf-8")
        for phase in EXPECTED_PHASES:
            if phase not in roadmap:
                errors.append(f"Roadmap tidak memuat {phase}.")
        if "Exit criteria" not in roadmap:
            errors.append("Roadmap harus berisi exit criteria.")
        if "Gate" not in roadmap:
            errors.append("Roadmap harus berisi gate/persetujuan tahap.")

    # Detect obvious accidental placeholders that should not be treated as actual secrets.
    for env_file in (PROJECT_ROOT / ".env", PROJECT_ROOT / ".env.production"):
        if env_file.exists():
            warnings.append(f"Ditemukan {env_file.name}; pastikan file secret tidak masuk ZIP/repository.")

    if errors:
        print("VALIDATION FAILED")
        for item in errors:
            print(f"ERROR: {item}")
    else:
        print("VALIDATION PASSED: struktur paket, metadata skill, dan keputusan penting tersedia.")

    for item in warnings:
        print(f"WARNING: {item}")

    print("Catatan: validator ini tidak menguji aplikasi website dan tidak menggantikan review manusia.")
    return 1 if errors else 0


if __name__ == "__main__":
    sys.exit(main())
