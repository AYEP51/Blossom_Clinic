"""Keep the local clinic camera bridge running after Windows login."""

import subprocess
import os
import sys
import time
from pathlib import Path
from urllib.parse import urlparse

from station_config import setting, validate_api_url


HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
LOG = HERE / 'logs' / 'bridge-service.log'


def run():
    # A login task and a manual launcher can race. Keep one service per session.
    mutex = None
    service_lock_fh = None
    if os.name == 'nt':
        import ctypes
        import msvcrt
        from ctypes import wintypes
        lock_path = ROOT / '.runtime' / 'iot-service.lock'
        lock_path.parent.mkdir(parents=True, exist_ok=True)
        try:
            service_lock_fh = lock_path.open('a+b')
            service_lock_fh.seek(0)
            msvcrt.locking(service_lock_fh.fileno(), msvcrt.LK_NBLCK, 1)
        except OSError:
            if service_lock_fh is not None:
                service_lock_fh.close()
            return
        kernel = ctypes.WinDLL('kernel32', use_last_error=True)
        kernel.CreateMutexW.argtypes = [wintypes.LPVOID, wintypes.BOOL, wintypes.LPCWSTR]
        kernel.CreateMutexW.restype = wintypes.HANDLE
        kernel.CloseHandle.argtypes = [wintypes.HANDLE]
        mutex = kernel.CreateMutexW(None, False, 'Global\\BlossomClinicIoTService')
        if not mutex and ctypes.get_last_error() == 5:  # ERROR_ACCESS_DENIED
            mutex = kernel.CreateMutexW(None, False, 'Local\\BlossomClinicIoTService')
        if not mutex:
            raise ctypes.WinError(ctypes.get_last_error())
        if ctypes.get_last_error() == 183:  # ERROR_ALREADY_EXISTS
            kernel.CloseHandle(mutex)
            service_lock_fh.close()
            return
    # Local development also needs its API. A hosted reception station skips PHP.
    api = urlparse(validate_api_url(setting('CLINIC_API_BASE', 'http://127.0.0.1:8001')))
    launcher = ROOT / '.vscode' / 'start-iot-api.ps1'
    if os.name == 'nt' and api.hostname in ('127.0.0.1', 'localhost') and launcher.is_file():
        subprocess.Popen(
            ['powershell.exe', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', str(launcher)],
            cwd=ROOT,
            creationflags=subprocess.CREATE_NO_WINDOW,
        )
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
                # The Windows scheduled task launches pythonw, but the bridge
                # needs a regular Python process for reliable redirected logs.
                venv_python = HERE / '.venv' / 'Scripts' / 'python.exe'
                if venv_python.is_file():
                    python = venv_python
                else:
                    python = Path(sys.executable)
                    if python.name.lower() == 'pythonw.exe':
                        python = python.with_name('python.exe')
                result = subprocess.run(
                    [str(python), '-u', str(HERE / 'bridge.py')],
                    cwd=ROOT,
                    stdout=output,
                    stderr=subprocess.STDOUT,
                    creationflags=(subprocess.CREATE_NO_WINDOW | 0x00000020) if os.name == 'nt' else 0,
                    check=False,
                )
                output.write(f'Camera bridge exited with code {result.returncode}; retrying.\n')
            except OSError as error:
                output.write(f'Cannot start camera bridge: {error}\n')
        time.sleep(5)


if __name__ == '__main__':
    run()
