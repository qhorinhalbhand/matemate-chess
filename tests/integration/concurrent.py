"""Two independent native Joomla processes and MySQL connections per race."""
import subprocess as sp
import sys
from pathlib import Path

assert sys.argv[2] == "--synthetic-local-test"
cmd = ["php", str(Path(__file__).with_suffix(".php")), *sys.argv[1:]]
event = sp.check_output(cmd+["setup"], text=True).strip()
assert event.isdigit(), event
for actions in [("white", "black"), ("final", "final")]:
    workers = [sp.Popen(cmd+[op,event], stdin=sp.PIPE, stdout=sp.PIPE, text=True) for op in actions]
    try:
        for proc in workers:
            assert proc.stdout.readline().strip() == "ready"
        for proc in workers:
            proc.stdin.write("go\n")
            proc.stdin.flush()
        result = sorted(proc.communicate(timeout=60)[0].strip() for proc in workers)
        assert all(p.returncode == 0 for p in workers) and result == ["saved","stale"], result
    finally:
        for proc in workers:
            if proc.poll() is None:
                proc.kill()
                proc.wait()
    sp.run(cmd+["request" if actions[0]=="white" else "check",event],check=True)
