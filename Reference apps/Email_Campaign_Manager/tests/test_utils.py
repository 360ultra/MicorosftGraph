import sys, os
sys.path.insert(0, os.path.abspath(os.path.join(os.path.dirname(__file__), '..')))

import pytest
from cryptography.fernet import Fernet
import config
from app import safe_int, safe_float, encrypt_password, decrypt_password, get_cipher
import tempfile


def test_safe_int():
    assert safe_int('10') == 10
    assert safe_int('abc', default=5) == 5
    assert safe_int('-5', minimum=0) == 0
    assert safe_int('100', maximum=50) == 50


def test_safe_float():
    assert safe_float('2.5') == 2.5
    assert safe_float('abc', default=1.2) == 1.2
    assert safe_float('-1.0', minimum=0.0) == 0.0


def test_encryption_roundtrip(monkeypatch):
    # generate a key and patch config
    key = Fernet.generate_key().decode()
    monkeypatch.setattr(config, 'ENCRYPTION_KEY', key)
    pw = 'secret123'
    enc = encrypt_password(pw)
    assert enc != pw
    dec = decrypt_password(enc)
    assert dec == pw
    # without key decryption should return original encrypted string
    monkeypatch.setattr(config, 'ENCRYPTION_KEY', '')
    assert decrypt_password(enc) == enc


def test_bounce_marking():
    # create a minimal DB with one email and a campaign
    db_file = tempfile.NamedTemporaryFile(suffix='.db', delete=False)
    import sqlite3
    conn = sqlite3.connect(db_file.name)
    cur = conn.cursor()
    cur.execute("CREATE TABLE email_addresses (email TEXT PRIMARY KEY, list_id INTEGER, status TEXT, bounce_count INTEGER DEFAULT 0)")
    cur.execute("INSERT INTO email_addresses (email, list_id, status) VALUES ('bad@example.com', 1, 'pending')")
    conn.commit()

    # simulate failure handling logic from send_email_batch_task
    message = '550 Mailbox not found'
    email_str = 'bad@example.com'
    list_id = 1
    status_label = 'failed'
    if message.startswith('5'):
        status_label = 'bounced'
        cur.execute(
            "UPDATE email_addresses SET bounce_count = COALESCE(bounce_count,0) + 1 WHERE email = ? AND list_id = ?",
            (email_str, list_id)
        )
    cur.execute("UPDATE email_addresses SET status = ? WHERE email = ? AND list_id = ?",
                (status_label, email_str, list_id))
    conn.commit()
    cur.execute("SELECT status, bounce_count FROM email_addresses WHERE email = ?", (email_str,))
    row = cur.fetchone()
    assert row == ('bounced', 1)
    conn.close()
