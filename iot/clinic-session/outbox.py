"""Durable requests owned by the reception computer until Laravel acknowledges them."""
import json
import sqlite3
import threading
from pathlib import Path


class Outbox:
    def __init__(self, path):
        Path(path).parent.mkdir(parents=True, exist_ok=True)
        self._lock = threading.Lock()
        self.db = sqlite3.connect(path, check_same_thread=False)
        self.db.execute('PRAGMA secure_delete = ON')
        self.db.execute('''CREATE TABLE IF NOT EXISTS pending (
            kind TEXT NOT NULL, qr TEXT NOT NULL, endpoint TEXT NOT NULL, body TEXT NOT NULL,
            UNIQUE (kind, qr)
        )''')

    def put(self, kind, endpoint, body):
        with self._lock, self.db:
            self.db.execute('INSERT OR IGNORE INTO pending VALUES (?, ?, ?, ?)',
                            (kind, body['qr_code'], endpoint, json.dumps(body)))

    def has(self, kind, qr):
        with self._lock:
            row = self.db.execute('SELECT 1 FROM pending WHERE kind = ? AND qr = ? LIMIT 1',
                                  (kind, qr)).fetchone()
            return row is not None

    def first(self, kind):
        with self._lock:
            row = self.db.execute('SELECT rowid, endpoint, body FROM pending WHERE kind = ? ORDER BY rowid LIMIT 1',
                                  (kind,)).fetchone()
            return (row[0], row[1], json.loads(row[2])) if row else None

    def summary(self):
        with self._lock:
            rows = self.db.execute('SELECT kind, COUNT(*) FROM pending GROUP BY kind').fetchall()
        counts = dict(rows)
        pending_scans = int(counts.get('scan', 0))
        pending_vitals = int(counts.get('vitals', 0))
        return {
            'pending_scans': pending_scans,
            'pending_vitals': pending_vitals,
            'total': pending_scans + pending_vitals,
        }

    def acknowledge(self, request_id):
        with self._lock, self.db:
            self.db.execute('DELETE FROM pending WHERE rowid = ?', (request_id,))

    def reject_scan(self, qr):
        with self._lock, self.db:
            self.db.execute('DELETE FROM pending WHERE qr = ?', (qr,))
