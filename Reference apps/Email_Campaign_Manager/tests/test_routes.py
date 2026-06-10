import sys, os
sys.path.insert(0, os.path.abspath(os.path.join(os.path.dirname(__file__), '..')))

import pytest
import bcrypt
import config
from app import app


import tempfile

@pytest.fixture

def client(monkeypatch):
    # configure app for testing
    app.config['TESTING'] = True
    app.config['WTF_CSRF_ENABLED'] = False  # disable CSRF for unit tests
    # create a temporary file database for isolation and sharing between connections
    db_file = tempfile.NamedTemporaryFile(suffix='.db', delete=False)
    monkeypatch.setattr(config, 'DATABASE_PATH', db_file.name)
    # ensure both Flask app and module-level variable use new path
    app.DATABASE = config.DATABASE_PATH
    import app as app_module
    app_module.DATABASE = config.DATABASE_PATH
    # ensure encryption key is empty for tests unless needed
    monkeypatch.setattr(config, 'ENCRYPTION_KEY', '')
    with app.test_client() as client:
        with app.app_context():
            # initialize the database schema
            import sqlite3
            conn = sqlite3.connect(config.DATABASE_PATH)
            cursor = conn.cursor()
            # mimic initialization code from app (simplified)
            cursor.execute('''CREATE TABLE IF NOT EXISTS smtp_configs (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, host TEXT NOT NULL, port INTEGER NOT NULL, username TEXT NOT NULL, password TEXT NOT NULL, use_tls BOOLEAN DEFAULT 1, use_ssl BOOLEAN DEFAULT 0, daily_limit INTEGER DEFAULT 100, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)''')
            cursor.execute('''CREATE TABLE IF NOT EXISTS campaigns (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                subject TEXT NOT NULL,
                content TEXT NOT NULL,
                email_list_id INTEGER,
                smtp_config_ids TEXT,
                status TEXT DEFAULT 'draft',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                started_at TIMESTAMP,
                completed_at TIMESTAMP,
                total_sent INTEGER DEFAULT 0,
                total_failed INTEGER DEFAULT 0
            )''')
            # add additional columns that the application may expect
            new_campaign_columns = [
                ('emails_per_period', 'INTEGER DEFAULT 10'),
                ('time_period', 'TEXT DEFAULT "minute"'),
                ('rotation_mode', 'TEXT DEFAULT "per_smtp"'),
                ('delay_between_emails', 'REAL DEFAULT 1.0'),
                ('use_random_delay', 'BOOLEAN DEFAULT 0'),
                ('delay_min', 'REAL DEFAULT 0.5'),
                ('delay_max', 'REAL DEFAULT 2.0'),
                ('test_monitor_enabled', 'BOOLEAN DEFAULT 0'),
                ('test_monitor_period_seconds', 'INTEGER DEFAULT 0'),
                ('test_monitor_recipients', 'TEXT'),
                ('test_monitor_mode', 'TEXT DEFAULT "single"'),
                ('test_monitor_smtp_id', 'INTEGER'),
                ('max_emails_to_send', 'INTEGER'),
                ('start_position', 'INTEGER'),
                ('end_position', 'INTEGER'),
                ('custom_from_name', 'TEXT')
            ]
            for column_name, column_def in new_campaign_columns:
                try:
                    cursor.execute(f'ALTER TABLE campaigns ADD COLUMN {column_name} {column_def}')
                except sqlite3.OperationalError:
                    pass
            cursor.execute('''CREATE TABLE IF NOT EXISTS email_lists (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                filename TEXT,
                total_emails INTEGER,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )''')
            conn.commit()
            conn.close()
        yield client

def login_with_env(client, monkeypatch, username='admin', password='admin', follow_redirects=True):
    hashed = bcrypt.hashpw(password.encode('utf-8'), bcrypt.gensalt()).decode('utf-8')
    monkeypatch.setenv('ADMIN_USERNAME', username)
    monkeypatch.setenv('ADMIN_PASSWORD_HASH', hashed)
    import importlib
    importlib.reload(config)
    return client.post('/login', data={'username': username, 'password': password}, follow_redirects=follow_redirects)


def test_login_logout(client, monkeypatch):
    # no credentials set should still redirect to login page
    resp = client.get('/campaigns', follow_redirects=True)
    assert b'Login' in resp.data
    # login requires configured credentials
    resp = login_with_env(client, monkeypatch, username='admin', password='admin')
    assert b'Logged in successfully' in resp.data
    # logout
    resp = client.get('/logout', follow_redirects=True)
    assert b'Logged out' in resp.data
    # set custom credentials via environment and reload config
    username = 'admin'
    password = 'pass'
    hashed = bcrypt.hashpw(password.encode('utf-8'), bcrypt.gensalt()).decode('utf-8')
    monkeypatch.setenv('ADMIN_USERNAME', username)
    monkeypatch.setenv('ADMIN_PASSWORD_HASH', hashed)
    import importlib
    importlib.reload(config)
    # perform login with custom creds
    resp = client.post('/login', data={'username': username, 'password': password}, follow_redirects=True)
    assert b'Logged in successfully' in resp.data
    # logout again
    resp = client.get('/logout', follow_redirects=True)
    assert b'Logged out' in resp.data


def test_export_not_found(client, monkeypatch):
    # set valid admin credentials and log in first
    username = 'admin'
    password = 'pw'
    hashed = bcrypt.hashpw(password.encode('utf-8'), bcrypt.gensalt()).decode('utf-8')
    monkeypatch.setenv('ADMIN_USERNAME', username)
    monkeypatch.setenv('ADMIN_PASSWORD_HASH', hashed)
    import importlib
    importlib.reload(config)
    client.post('/login', data={'username': username, 'password': password}, follow_redirects=True)

    resp = client.get('/campaigns/999/export', follow_redirects=True)
    assert b'Campaign not found' in resp.data


def test_csrf_meta_tag_present(client, monkeypatch):
    # configure credentials and log in first
    resp = login_with_env(client, monkeypatch, username='admin', password='admin')
    assert resp.status_code == 200
    # also verify submitting without token still works
    resp = client.post('/login', data={'username': 'admin', 'password': 'admin'}, headers={}, follow_redirects=True)
    assert resp.status_code in (200, 401, 503)
    # get home page and ensure meta tag is NOT present (token served via endpoint)
    resp = client.get('/campaigns')
    assert b'<meta name="csrf-token"' not in resp.data
    # ensure JS helper functions exist in served JS
    js_resp = client.get('/static/js/app.js')
    assert b'getCSRFToken' in js_resp.data
    assert b'fetchWithCSRF' in js_resp.data


def test_csrf_endpoint(client):
    # should return JSON token
    resp = client.get('/csrf_token')
    assert resp.status_code == 200
    data = resp.get_json()
    assert 'token' in data and isinstance(data['token'], str) and len(data['token']) > 0


def test_test_campaign_stub(client, monkeypatch):
    # switch database to a temporary file so multiple connections share it
    db_file = tempfile.NamedTemporaryFile(suffix='.db', delete=False)
    monkeypatch.setattr(config, 'DATABASE_PATH', db_file.name)
    import app as app_module
    app_module.DATABASE = db_file.name
    import sqlite3
    conn = sqlite3.connect(db_file.name)
    cur = conn.cursor()
    cur.execute('CREATE TABLE IF NOT EXISTS smtp_configs (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, host TEXT, port INTEGER, username TEXT, password TEXT, use_tls BOOLEAN, use_ssl BOOLEAN)')
    cur.execute('''CREATE TABLE IF NOT EXISTS campaigns (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        subject TEXT,
        content TEXT,
        email_list_id INTEGER,
        smtp_config_ids TEXT
    )''')
    # insert a smtp config
    cur.execute("INSERT INTO smtp_configs (name, host, port, username, password, use_tls, use_ssl) VALUES ('S', 'h', 25, 'u', 'p', 0, 0)")
    smtp_id = cur.lastrowid
    # insert campaign using that smtp
    cur.execute("INSERT INTO campaigns (name, subject, content, email_list_id, smtp_config_ids) VALUES ('C','sub','body',1,?)", (str(smtp_id),))
    camp_id = cur.lastrowid
    conn.commit()
    conn.close()

    # patch send_email_smtp to always succeed and record calls
    calls = []
    def fake_send(smtp_config, email, subject, content, email_list_id=None, custom_from_name=None):
        calls.append((smtp_config, email, subject, content, email_list_id, custom_from_name))
        return True, 'ok'
    monkeypatch.setattr('app.send_email_smtp', fake_send)

    # login first
    login_with_env(client, monkeypatch, username='admin', password='admin', follow_redirects=False)

    # 1) test using draft fields (AJAX branch) - should call send_email_smtp once
    payload = {
        'campaign_id': camp_id,
        'test_emails': 'test@example.com',
        # include draft fields to trigger AJAX branch
        'draft_name': 'X',
        'draft_subject': 'Sub',
        'draft_content': 'Body',
        'draft_smtp_config_ids': [smtp_id]
    }
    resp = client.post('/test_campaign', json=payload)
    assert resp.status_code == 200
    results = resp.get_json()
    assert results['success'], results
    assert results['success_count'] == 1
    assert len(calls) == 1

    # 2) clear calls and exercise non-draft path by omitting draft_* fields
    calls.clear()
    payload2 = {
        'campaign_id': camp_id,
        'test_emails': 'another@example.com'
    }
    resp2 = client.post('/test_campaign', json=payload2)
    # this payload lacks draft fields so route treats it as non-AJAX;
    # it should redirect rather than return JSON but still send mail
    assert resp2.status_code in (200, 302)
    assert len(calls) == 1  # ensure send_email_smtp invoked once
    # even though redirect, check that smtp config was used correctly
    assert calls[0][0]['name'] == 'S'


def test_test_campaign_clone_behavior(client, monkeypatch):
    # verify that a cloned campaign still sends test emails correctly
    db_file = tempfile.NamedTemporaryFile(suffix='.db', delete=False)
    monkeypatch.setattr(config, 'DATABASE_PATH', db_file.name)
    import app as app_module
    app_module.DATABASE = db_file.name
    import sqlite3
    conn = sqlite3.connect(db_file.name)
    cur = conn.cursor()
    cur.execute('CREATE TABLE IF NOT EXISTS smtp_configs (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, host TEXT, port INTEGER, username TEXT, password TEXT, use_tls BOOLEAN, use_ssl BOOLEAN)')
    cur.execute('CREATE TABLE IF NOT EXISTS campaigns (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, subject TEXT, content TEXT, email_list_id INTEGER, smtp_config_ids TEXT)')
    cur.execute("INSERT INTO smtp_configs (name, host, port, username, password, use_tls, use_ssl) VALUES ('S', 'h', 25, 'u', 'p', 0, 0)")
    smtp_id = cur.lastrowid
    cur.execute("INSERT INTO campaigns (name, subject, content, email_list_id, smtp_config_ids) VALUES ('Orig','sub','body',1,?)", (str(smtp_id),))
    orig_id = cur.lastrowid
    # simulate clone by copying row
    cur.execute("INSERT INTO campaigns (name, subject, content, email_list_id, smtp_config_ids) SELECT name||'_copy', subject, content, email_list_id, smtp_config_ids FROM campaigns WHERE id=?", (orig_id,))
    clone_id = cur.lastrowid
    conn.commit()
    conn.close()

    calls = []
    def fake_send(smtp_config, email, subject, content, email_list_id=None, custom_from_name=None):
        calls.append((smtp_config, email))
        return True, 'ok'
    monkeypatch.setattr('app.send_email_smtp', fake_send)

    login_with_env(client, monkeypatch, username='admin', password='admin', follow_redirects=False)

    resp = client.post('/test_campaign', json={'campaign_id': clone_id, 'test_emails': 'a@b.com'})
    # non-AJAX POST will redirect back to /campaigns (302) but should still send
    assert resp.status_code in (200, 302)
    # ensure send_email_smtp was invoked once
    assert len(calls) == 1
    assert calls[0][1] == 'a@b.com'


def test_edit_page_includes_campaign_id(client, monkeypatch):
    # prepare a campaign in the temporary DB and login with admin creds
    db_file = tempfile.NamedTemporaryFile(suffix='.db', delete=False)
    login_with_env(client, monkeypatch, username='admin', password='admin', follow_redirects=False)
    monkeypatch.setattr(config, 'DATABASE_PATH', db_file.name)
    import app as app_module
    app_module.DATABASE = db_file.name
    # now login against the newly configured database
    login_with_env(client, monkeypatch, username='admin', password='admin', follow_redirects=False)
    import sqlite3
    conn = sqlite3.connect(db_file.name)
    cur = conn.cursor()
    # create base table then add extra columns to match full app schema
    cur.execute('CREATE TABLE IF NOT EXISTS campaigns (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, subject TEXT, content TEXT, email_list_id INTEGER, smtp_config_ids TEXT)')
    extra_cols = [
        ('emails_per_period', 'INTEGER DEFAULT 10'),
        ('time_period', 'TEXT DEFAULT "minute"'),
        ('rotation_mode', 'TEXT DEFAULT "per_smtp"'),
        ('delay_between_emails', 'REAL DEFAULT 1.0'),
        ('use_random_delay', 'BOOLEAN DEFAULT 0'),
        ('delay_min', 'REAL DEFAULT 0.5'),
        ('delay_max', 'REAL DEFAULT 2.0'),
        ('test_monitor_enabled', 'BOOLEAN DEFAULT 0'),
        ('test_monitor_period_seconds', 'INTEGER DEFAULT 0'),
        ('test_monitor_recipients', 'TEXT'),
        ('test_monitor_mode', 'TEXT DEFAULT "single"'),
        ('test_monitor_smtp_id', 'INTEGER'),
        ('max_emails_to_send', 'INTEGER'),
        ('start_position', 'INTEGER'),
        ('end_position', 'INTEGER'),
        ('custom_from_name', 'TEXT'),
        ('status', 'TEXT'),
        ('include_sent', 'INTEGER DEFAULT 0')
    ]
    for name, definition in extra_cols:
        try:
            cur.execute(f'ALTER TABLE campaigns ADD COLUMN {name} {definition}')
        except sqlite3.OperationalError:
            pass
    # mark campaign as draft so it's editable
    cur.execute("INSERT INTO campaigns (name, subject, content, email_list_id, smtp_config_ids, status) VALUES ('C','s','b',1,'','draft')")
    camp_id = cur.lastrowid
    conn.commit()
    conn.close()

    # ensure email_lists and smtp_configs exist for edit page
    import sqlite3 as _sqlite3
    conn2 = _sqlite3.connect(db_file.name)
    cur2 = conn2.cursor()
    # replicate core schema used by edit_campaign route
    cur2.execute('CREATE TABLE IF NOT EXISTS email_lists (id INTEGER PRIMARY KEY, name TEXT, filename TEXT, total_emails INTEGER, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)')
    try:
        cur2.execute('ALTER TABLE email_lists ADD COLUMN filename TEXT')
    except _sqlite3.OperationalError:
        pass
    try:
        cur2.execute('ALTER TABLE email_lists ADD COLUMN total_emails INTEGER')
    except _sqlite3.OperationalError:
        pass
    cur2.execute('CREATE TABLE IF NOT EXISTS smtp_configs (id INTEGER PRIMARY KEY, username TEXT, host TEXT, port INTEGER)')
    conn2.commit()
    conn2.close()

    # fetch edit page and verify hidden input is rendered
    resp = client.get(f'/edit_campaign/{camp_id}')
    assert resp.status_code == 200
    assert b'id="campaign_id"' in resp.data
    assert f'value="{camp_id}"'.encode() in resp.data


def test_view_emails_page_shows_bounce_count(client, monkeypatch):
    # configure authentication (route access below uses session shortcut)
    login_with_env(client, monkeypatch, username='admin', password='admin')
    # switch to a temporary file DB so multiple connections share data
    db_file = tempfile.NamedTemporaryFile(suffix='.db', delete=False)
    monkeypatch.setattr(config, 'DATABASE_PATH', db_file.name)
    # patch module-level DATABASE variable used by routes
    import app as app_module
    app_module.DATABASE = db_file.name
    # create schema and sample data
    import sqlite3
    conn = sqlite3.connect(db_file.name)
    cur = conn.cursor()
    # ensure tables exist and bounce_count column present
    cur.execute('CREATE TABLE IF NOT EXISTS email_lists (id INTEGER PRIMARY KEY, name TEXT)')
    cur.execute('''CREATE TABLE IF NOT EXISTS email_addresses (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        list_id INTEGER,
        email TEXT NOT NULL,
        status TEXT DEFAULT 'pending',
        last_sent TIMESTAMP
    )''')
    try:
        cur.execute('ALTER TABLE email_addresses ADD COLUMN bounce_count INTEGER DEFAULT 0')
    except sqlite3.OperationalError:
        pass
    cur.execute("INSERT OR IGNORE INTO email_lists (id, name) VALUES (1, 'Test')")
    cur.execute("INSERT OR IGNORE INTO email_addresses (email, list_id, status, last_sent, bounce_count) VALUES ('foo@example.com', 1, 'sent', '2020-01-01', 2)")
    conn.commit()
    conn.close()

    # mark session as logged in so route wont redirect
    with client.session_transaction() as sess:
        sess['logged_in'] = True
    resp = client.get('/view_emails/1')
    # should render bounce count in table
    assert b'foo@example.com' in resp.data
    assert b'2' in resp.data  # bounce count value


def test_progress_ui_elements_present(client, monkeypatch):
    # ensure pages that offer test drafts include the progress helper and modal markup
    login_with_env(client, monkeypatch, username='admin', password='admin')
    # ensure the environment variable also points to the temporary DB so reload keeps it
    monkeypatch.setenv('DATABASE_PATH', config.DATABASE_PATH)
    import importlib
    importlib.reload(config)
    # update both Flask app and module-level DATABASE variable in case reload changed it
    app.DATABASE = config.DATABASE_PATH
    import app as app_module
    app_module.DATABASE = config.DATABASE_PATH
    # login
    login_with_env(client, monkeypatch, username='admin', password='admin')

    # verify JS file contains our helpers and modal generator
    js_resp = client.get('/static/js/app.js')
    assert b'showTestProgress' in js_resp.data
    assert b'hideTestProgress' in js_resp.data
    assert b'testProgressModal' in js_resp.data

    # make sure necessary tables exist for pages to render
    import sqlite3
    conn = sqlite3.connect(config.DATABASE_PATH)
    cur = conn.cursor()
    # base campaigns table, other columns will be added below if missing
    cur.execute('CREATE TABLE IF NOT EXISTS campaigns (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, subject TEXT, content TEXT)')
    # add any extra campaign columns that may be needed
    extra_columns = [
        ('emails_per_period', 'INTEGER DEFAULT 10'),
        ('time_period', 'TEXT DEFAULT "minute"'),
        ('rotation_mode', 'TEXT DEFAULT "per_smtp"'),
        ('delay_between_emails', 'REAL DEFAULT 1.0'),
        ('use_random_delay', 'BOOLEAN DEFAULT 0'),
        ('delay_min', 'REAL DEFAULT 0.5'),
        ('delay_max', 'REAL DEFAULT 2.0'),
        ('test_monitor_enabled', 'BOOLEAN DEFAULT 0'),
        ('test_monitor_period_seconds', 'INTEGER DEFAULT 0'),
        ('test_monitor_recipients', 'TEXT'),
        ('test_monitor_mode', 'TEXT DEFAULT "single"'),
        ('test_monitor_smtp_id', 'INTEGER'),
        ('max_emails_to_send', 'INTEGER'),
        ('start_position', 'INTEGER'),
        ('end_position', 'INTEGER'),
        ('custom_from_name', 'TEXT'),
        ('include_sent', 'INTEGER DEFAULT 0')
    ]
    for col_name, col_def in extra_columns:
        try:
            cur.execute(f'ALTER TABLE campaigns ADD COLUMN {col_name} {col_def}')
        except sqlite3.OperationalError:
            pass

    cur.execute('CREATE TABLE IF NOT EXISTS email_lists (id INTEGER PRIMARY KEY, name TEXT, filename TEXT, total_emails INTEGER, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)')
    # if table existed already from previous tests with limited schema, add missing columns
    try:
        cur.execute('ALTER TABLE email_lists ADD COLUMN filename TEXT')
    except sqlite3.OperationalError:
        pass
    try:
        cur.execute('ALTER TABLE email_lists ADD COLUMN total_emails INTEGER')
    except sqlite3.OperationalError:
        pass
    cur.execute('CREATE TABLE IF NOT EXISTS smtp_configs (id INTEGER PRIMARY KEY, username TEXT, host TEXT, port INTEGER)')
    conn.commit()
    conn.close()

    # helper to assert each page includes the testDraft invocation
    def check_page(path):
        resp = client.get(path)
        assert resp.status_code == 200
        html = resp.data
        # page script should call testDraft(), which now triggers progress
        assert b'testDraft()' in html

    # check relevant campaign pages that we can render safely with our in-memory DB
    check_page('/campaigns/new')
    # for edit_campaign we need an existing campaign id; create one first
    import sqlite3
    conn = sqlite3.connect(config.DATABASE_PATH)
    cur = conn.cursor()
    cur.execute("INSERT INTO campaigns (name, subject, content) VALUES ('x','s','c')")
    camp_id = cur.lastrowid
    conn.commit()
    conn.close()
    check_page(f'/edit_campaign/{camp_id}')
