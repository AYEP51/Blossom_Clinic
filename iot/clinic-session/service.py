"""Keep the local clinic camera bridge running after Windows login."""

import subprocess
import sys
import time
from pathlib import Path


HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
LOG = HERE / 'logs' / 'bridge-service.log'


def run():
    LOG.parent.mkdir(parents=True, exist_ok=True)
    while True:
        if LOG.exists() and LOG.stat().st_size > 2_000_000:
            with LOG.open('rb') as source:
                source.seek(-500_000, 2)
                tail = source.read()
            LOG.write_bytes(tail)
        with LOG.open('a', encoding='utf-8', buffering=1) as output:
            output.write(f'{time.strftime("%Y-%m-%d %H:%M:%S")} Starting camera bridge.\n')
            try:
                result = subprocess.run(
                    [sys.executable, '-u', str(HERE / 'bridge.py')],
                    cwd=ROOT,
                    stdout=output,
                    stderr=subprocess.STDOUT,
                    check=False,
                )
                output.write(f'Camera bridge exited with code {result.returncode}; retrying.\n')
            except OSError as error:
                output.write(f'Cannot start camera bridge: {error}\n')
        time.sleep(5)


if __name__ == '__main__':
    run()
