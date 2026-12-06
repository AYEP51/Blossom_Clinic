"""Durable requests owned by the reception computer until Laravel acknowledges them."""
import json
import sqlite3
from pathlib import Path


class Outbox:
    def __init__(self, path):
        Path(path).parent.mkdir(parents=True, exist_ok=True)
        self.db = sqlite3.connect(path)
        self.db.execute('PRAGMA secure_delete = ON')
        self.db.execute('''CREATE TABLE IF NOT EXISTS pending (
            kind TEXT NOT NULL, qr TEXT NOT NULL, endpoint TEXT NOT NULL, body TEXT NOT NULL,
            UNIQUE (kind, qr)
        )''')

    def put(self, kind, endpoint, body):
        with self.db:
            self.db.execute('INSERT OR IGNORE INTO pending VALUES (?, ?, ?, ?)',
                            (kind, body['qr_code'], endpoint, json.dumps(body)))

    def first(self, kind):
        row = self.db.execute('SELECT rowid, endpoint, body FROM pending WHERE kind = ? ORDER BY rowid LIMIT 1',
                              (kind,)).fetchone()
        return (row[0], row[1], json.loads(row[2])) if row else None

    def acknowledge(self, request_id):
        with self.db:
            self.db.execute('DELETE FROM pending WHERE rowid = ?', (request_id,))

    def reject_scan(self, qr):
        with self.db:
            self.db.execute('DELETE FROM pending WHERE qr = ?', (qr,))
