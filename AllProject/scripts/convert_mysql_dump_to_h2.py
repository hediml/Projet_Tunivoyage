from __future__ import annotations

import argparse
import re
from pathlib import Path


ENGINE_SUFFIX_RE = re.compile(r"\)\s+ENGINE=.*;$")


def convert_insert_line(line: str) -> str:
    out: list[str] = []
    in_string = False
    i = 0

    while i < len(line):
        ch = line[i]

        if not in_string:
            out.append(ch)
            if ch == "'":
                in_string = True
            i += 1
            continue

        if ch == "\\" and i + 1 < len(line):
            nxt = line[i + 1]
            if nxt == "'":
                out.append("''")
                i += 2
                continue
            if nxt == '"':
                out.append('"')
                i += 2
                continue
            if nxt == "\\":
                out.append("\\")
                i += 2
                continue
            if nxt == "n":
                out.append("\n")
                i += 2
                continue
            if nxt == "r":
                out.append("\r")
                i += 2
                continue
            if nxt == "t":
                out.append("\t")
                i += 2
                continue
            if nxt == "0":
                i += 2
                continue

            out.append("\\")
            out.append(nxt)
            i += 2
            continue

        if ch == "'":
            if i + 1 < len(line) and line[i + 1] == "'":
                out.append("''")
                i += 2
                continue

            out.append("'")
            in_string = False
            i += 1
            continue

        out.append(ch)
        i += 1

    return "".join(out)


def convert_dump(text: str) -> str:
    converted: list[str] = ["SET REFERENTIAL_INTEGRITY FALSE;", ""]
    skip_comment_block = False

    for raw_line in text.splitlines():
        line = raw_line.rstrip("\n")
        stripped = line.strip()

        if skip_comment_block:
            if "*/" in line:
                skip_comment_block = False
            continue

        if stripped.startswith("/*"):
            if "*/" not in line:
                skip_comment_block = True
            continue

        if stripped.startswith("--"):
            continue
        if stripped.startswith("SET "):
            continue
        if stripped.startswith("LOCK TABLES"):
            continue
        if stripped.startswith("UNLOCK TABLES"):
            continue
        if " DISABLE KEYS" in stripped or " ENABLE KEYS" in stripped:
            continue
        if stripped.startswith("KEY ") or stripped.startswith("UNIQUE KEY "):
            continue
        if stripped.startswith("CONSTRAINT ") or " FOREIGN KEY " in stripped:
            continue
        if stripped.startswith("DROP TABLE IF EXISTS `conversations_view`"):
            continue

        line = ENGINE_SUFFIX_RE.sub(");", line)
        normalized = line.strip()

        if normalized == ");":
            for index in range(len(converted) - 1, -1, -1):
                previous = converted[index].rstrip()
                if not previous:
                    continue
                if previous.endswith(","):
                    converted[index] = previous[:-1]
                break

        if line.lstrip().startswith("INSERT INTO "):
            line = convert_insert_line(line)

        converted.append(line)

    converted.extend(["", "SET REFERENTIAL_INTEGRITY TRUE;"])
    return "\n".join(converted) + "\n"


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("input_path")
    parser.add_argument("output_path")
    args = parser.parse_args()

    input_path = Path(args.input_path)
    output_path = Path(args.output_path)
    output_path.parent.mkdir(parents=True, exist_ok=True)

    text = input_path.read_text(encoding="utf-8-sig")
    output_path.write_text(convert_dump(text), encoding="utf-8")


if __name__ == "__main__":
    main()
