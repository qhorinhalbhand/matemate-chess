"""Rebuild local read-only catalog from a verified chess-openings snapshot. Requires chess 1.11.2."""
import csv
import hashlib
import shutil
import sys
from pathlib import Path

import chess

source = Path(sys.argv[1])
checksums = {
    "a.tsv": "3282E4C9155289A29224F9A85FBA0DECB46EFA35C2FA5E39662D2AC48FB0F793",
    "b.tsv": "2744A3890879BD9DCE79093147FE5B6C3A9D9D42A3388AF698E67B6829BE1C48",
    "c.tsv": "447BBD4B15D68067B150FAF12BF66AA14B18582CF80D736AAA7C0081131806EF",
    "d.tsv": "1CF4057A8AECE94F27BB3F278AD410EE2844831A642364EECEAAFA091DBCCEDA",
    "e.tsv": "48C6F6645B031A5937C8386839DEBAB0E2E48837251687BA1AFB6369677F8546",
    "COPYING.txt": "A2010F343487D3F7618AFFE54F789F5487602331C0A8D03F49E9A7C547CF0499",
}
for name, digest in checksums.items():
    if hashlib.sha256((source / name).read_bytes()).hexdigest().upper() != digest:
        raise ValueError(f"Unexpected upstream file: {name}")
dest = Path(__file__).resolve().parents[1] / "com_matemate/admin/src/Shared/Eco"
dest.mkdir(exist_ok=True)
shutil.copyfile(source / "COPYING.txt", dest / "COPYING.txt")
nodes = {}
with (dest / "lines.tsv").open("w", encoding="utf-8", newline="") as lines, \
     (dest / "positions.tsv").open("w", encoding="utf-8", newline="") as positions:
    for letter in "abcde":
        with (source / f"{letter}.tsv").open(encoding="utf-8") as file:
            for entry in csv.DictReader(file, delimiter="\t"):
                board = chess.Board()
                parent = 0
                for token in entry["pgn"].split():
                    if token.endswith("."):
                        continue
                    uci = board.push_san(token).uci()
                    if (parent, uci) not in nodes:
                        nodes[parent, uci] = len(nodes) + 1
                        print(parent, uci, board.fen(en_passant="fen"), board.epd().split()[3],
                              sep="\t", file=positions)
                    parent = nodes[parent, uci]
                print(entry["eco"], entry["name"], entry["pgn"], parent, sep="\t", file=lines)
