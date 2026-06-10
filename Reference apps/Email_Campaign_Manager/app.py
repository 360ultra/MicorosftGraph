#!/usr/bin/env python3
"""
Email Campaign Manager - Local Desktop Application
A Flask-based web application for managing email campaigns locally.
"""

import os
import json
import sqlite3
import smtplib
import threading
import time
import logging
from datetime import datetime, timedelta
from concurrent.futures import ThreadPoolExecutor, as_completed
from email.mime.text import MIMEText
from email.mime.multipart import MIMEMultipart
from flask import Flask, render_template, request, jsonify, redirect, url_for, flash, send_file, session, Response
import io
import config
from werkzeug.utils import secure_filename
from werkzeug.exceptions import RequestEntityTooLarge

# helpers for safe parsing

def safe_int(value, default=0, minimum=None, maximum=None):
    try:
        v = int(value)
    except Exception:
        return default
    if minimum is not None and v < minimum:
        return minimum
    if maximum is not None and v > maximum:
        return maximum
    return v


def safe_float(value, default=0.0, minimum=None, maximum=None):
    try:
        v = float(value)
    except Exception:
        return default
    if minimum is not None and v < minimum:
        return minimum
    if maximum is not None and v > maximum:
        return maximum
    return v


# encryption utilities for SMTP passwords
from cryptography.fernet import Fernet, InvalidToken

def get_cipher():
    key = config.ENCRYPTION_KEY
    if not key:
        return None
    try:
        return Fernet(key.encode() if isinstance(key, str) else key)
    except Exception:
        return None


def encrypt_password(pw):
    cipher = get_cipher()
    if cipher and pw:
        try:
            return cipher.encrypt(pw.encode()).decode()
        except Exception:
            pass
    return pw


def decrypt_password(enc):
    cipher = get_cipher()
    if cipher and enc:
        try:
            return cipher.decrypt(enc.encode()).decode()
        except InvalidToken:
            return enc
        except Exception:
            return enc
    return enc


app = Flask(__name__)
app.secret_key = config.SECRET_KEY
app.config['MAX_CONTENT_LENGTH'] = config.MAX_CONTENT_LENGTH
app.config['MAX_FORM_MEMORY_SIZE'] = int(os.getenv('MAX_FORM_MEMORY_SIZE', '8388608'))
app.config['MAX_FORM_PARTS'] = int(os.getenv('MAX_FORM_PARTS', '2000'))

# security helpers
from flask_wtf import CSRFProtect
from flask_wtf.csrf import generate_csrf
import bcrypt
from functools import wraps

# enable CSRF protection globally
csrf = CSRFProtect(app)


def login_required(f):
    @wraps(f)
    def decorated(*args, **kwargs):
        if not session.get('logged_in'):
            return redirect(url_for('login', next=request.path))
        return f(*args, **kwargs)
    return decorated

# Basic logging configuration
logging.basicConfig(level=logging.INFO, format='[%(asctime)s] %(levelname)s %(message)s')
logger = logging.getLogger('email_campaign_manager')

def get_security_config_errors():
    """Return missing required security settings."""
    errors = []
    if not config.SECRET_KEY:
        errors.append('SECRET_KEY is not configured')
    if not config.ADMIN_USERNAME:
        errors.append('ADMIN_USERNAME is not configured')
    if not config.ADMIN_PASSWORD_HASH:
        errors.append('ADMIN_PASSWORD_HASH is not configured')
    return errors

# Configuration
UPLOAD_FOLDER = 'uploads'
DATABASE = config.DATABASE_PATH
ALLOWED_EXTENSIONS = {'txt', 'csv'}

# Ensure upload directory exists
os.makedirs(UPLOAD_FOLDER, exist_ok=True)

# Warn about missing encryption key if SMTP configs exist
if not config.ENCRYPTION_KEY:
    try:
        conn = sqlite3.connect(DATABASE)
        cursor = conn.cursor()
        cursor.execute('SELECT COUNT(*) FROM smtp_configs')
        cnt = (cursor.fetchone() or [0])[0] or 0
        if cnt > 0:
            logger.warning('SMTP configurations are stored in plain text because ENCRYPTION_KEY is not set.')
    except Exception:
        pass
    finally:
        conn.close()


# ---------- export/reporting routes ----------
@app.route('/campaigns/<int:campaign_id>/export')
def export_campaign(campaign_id):
    """Return a CSV of recipients and statuses for a campaign"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT name FROM campaigns WHERE id = ?', (campaign_id,))
    row = cursor.fetchone()
    if not row:
        conn.close()
        flash('Campaign not found', 'warning')
        return redirect(url_for('campaigns'))
    campaign_name = row[0]
    cursor.execute('SELECT email, status, last_sent FROM campaign_recipients WHERE campaign_id = ?', (campaign_id,))
    recipients = cursor.fetchall()
    conn.close()
    output = io.StringIO()
    output.write('email,status,last_sent\n')
    for email, status, last_sent in recipients:
        output.write(f'{email},{status},{last_sent or ""}\n')
    csv_data = output.getvalue()
    return Response(csv_data, mimetype='text/csv',
                    headers={'Content-Disposition': f'attachment; filename=campaign_{campaign_id}_recipients.csv'})

# Global variables for campaign tracking
campaign_status = {}
active_campaigns = {}

@app.errorhandler(RequestEntityTooLarge)
def handle_request_too_large(e):
    logger.warning(f"Request entity too large at path {request.path}: {e}")
    wants_json = (
        'application/json' in (request.headers.get('Accept') or '')
        or request.headers.get('X-Requested-With') == 'XMLHttpRequest'
        or request.path.endswith('/test_campaign')
    )
    message = 'Request too large. Reduce content size or increase MAX_CONTENT_LENGTH.'
    if wants_json:
        return jsonify({'success': False, 'message': message}), 413
    flash(message, 'warning')
    return redirect(url_for('campaigns')), 413


# ---------- authentication routes ----------
# login form handles authentication; exempt from CSRF so that
# users aren’t blocked if their browser refuses cookies or the session
# token isn’t preserved. The form still renders a token if available.
@csrf.exempt
@app.route('/login', methods=['GET', 'POST'])
def login():
    config_errors = get_security_config_errors()
    if config_errors:
        logger.error("Login blocked due to missing security config: %s", "; ".join(config_errors))
        flash('Server security configuration is incomplete. Set ADMIN_USERNAME, ADMIN_PASSWORD_HASH, and SECRET_KEY.', 'danger')
        return render_template('login.html', config=config), 503

    if request.method == 'POST':
        username = request.form.get('username', '')
        password = request.form.get('password', '')
        stored_user = config.ADMIN_USERNAME
        stored_hash = config.ADMIN_PASSWORD_HASH
        try:
            valid = username == stored_user and bcrypt.checkpw(password.encode('utf-8'), stored_hash.encode('utf-8'))
        except Exception:
            valid = False
            logger.exception("Invalid ADMIN_PASSWORD_HASH format/configuration")
        if valid:
            session['logged_in'] = True
            flash('Logged in successfully', 'success')
            next_page = request.args.get('next') or url_for('campaigns')
            return redirect(next_page)
        flash('Invalid credentials', 'danger')
    return render_template('login.html', config=config)


@app.route('/logout')
def logout():
    session.pop('logged_in', None)
    flash('Logged out', 'info')
    return redirect(url_for('login'))


@csrf.exempt
@app.route('/csrf_token')
def csrf_token_route():
    # return a fresh token for AJAX/JS callers (open endpoint)
    return jsonify({'token': generate_csrf()})

@app.before_request
def enforce_login():
    # allow access to login, csrf token endpoint and static files without auth
    if request.endpoint in ('login', 'csrf_token_route', 'static'):
        return
    if not session.get('logged_in'):
        return redirect(url_for('login', next=request.path))

# Compute selected total emails for a campaign based on selection constraints
def compute_selected_total(campaign_id):
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT email_list_id, max_emails_to_send, start_position, end_position FROM campaigns WHERE id = ?', (campaign_id,))
    row = cursor.fetchone()
    if not row:
        conn.close()
        return 0
    email_list_id, max_emails, start_pos, end_pos = row
    cursor.execute('SELECT COUNT(*) FROM email_addresses WHERE list_id = ?', (email_list_id,))
    total_count = (cursor.fetchone() or [0])[0] or 0
    # Range selection using 1-based indices
    if start_pos or end_pos:
        start_idx = max(1, int(start_pos or 1))
        end_idx = int(end_pos) if end_pos else total_count
        end_idx = max(0, min(total_count, end_idx))
        if start_idx > end_idx:
            range_count = 0
        else:
            range_count = end_idx - start_idx + 1
    else:
        range_count = total_count
    # Apply max_emails_to_send if set
    if max_emails:
        try:
            max_val = int(max_emails)
            selected_total = max(0, min(range_count, max_val))
        except Exception:
            selected_total = range_count
    else:
        selected_total = range_count
    conn.close()
    return selected_total

# Simple SMTP connection pool (keyed by connection parameters)
smtp_connection_pool = {}
smtp_connection_meta = {}
smtp_connection_locks = {}
SMTP_POOL_LOCK = threading.Lock()
SMTP_CONN_LOCKS_GUARD = threading.Lock()
GLOBAL_SMTP_SEMAPHORE = threading.Semaphore(getattr(config, 'SMTP_GLOBAL_CONN_CAP', 12))

def _smtp_key_from_config(smtp_config_dict):
    return (
        smtp_config_dict['host'],
        int(smtp_config_dict['port']),
        smtp_config_dict['username'],
        bool(smtp_config_dict.get('use_ssl')),
        bool(smtp_config_dict.get('use_tls')),
    )

def _get_smtp_lock(key):
    with SMTP_CONN_LOCKS_GUARD:
        lock = smtp_connection_locks.get(key)
        if lock is None:
            lock = threading.Lock()
            smtp_connection_locks[key] = lock
        return lock

def _drop_pooled_connection(key):
    with SMTP_POOL_LOCK:
        srv = smtp_connection_pool.pop(key, None)
        smtp_connection_meta.pop(key, None)
    if srv:
        try:
            srv.quit()
        except Exception:
            pass

def get_smtp_connection(smtp_config_dict):
    """Get or create a pooled SMTP connection for given config with TTL check."""
    key = _smtp_key_from_config(smtp_config_dict)
    with SMTP_POOL_LOCK:
        server = smtp_connection_pool.get(key)
        last_used = smtp_connection_meta.get(key, {}).get('last_used')

    # Enforce TTL for pooled connections
    ttl_seconds = getattr(config, 'SMTP_POOL_TTL_SECONDS', 300)
    now = time.time()
    ttl_expired = bool(last_used and (now - last_used) > ttl_seconds)

    try:
        if server and not ttl_expired:
            # Check if connection is alive
            code, _ = server.noop()
            if code == 250:
                # Update last_used and return
                with SMTP_POOL_LOCK:
                    smtp_connection_meta[key] = {'last_used': now}
                return server
    except Exception:
        # Fall through to recreate connection
        _drop_pooled_connection(key)

    # Create new connection
    if smtp_config_dict.get('use_ssl'):
        server = smtplib.SMTP_SSL(
            smtp_config_dict['host'], int(smtp_config_dict['port']),
            timeout=getattr(config, 'DEFAULT_SMTP_TIMEOUT', 30)
        )
    else:
        server = smtplib.SMTP(
            smtp_config_dict['host'], int(smtp_config_dict['port']),
            timeout=getattr(config, 'DEFAULT_SMTP_TIMEOUT', 30)
        )
        if smtp_config_dict.get('use_tls'):
            server.starttls()
    server.login(smtp_config_dict['username'], smtp_config_dict['password'])
    # Store server in pool; track metadata separately to keep backward compatibility
    with SMTP_POOL_LOCK:
        smtp_connection_pool[key] = server
        smtp_connection_meta[key] = {'last_used': now}
    return server

def init_database():
    """Initialize the SQLite database with required tables and handle migrations"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Improve write concurrency & resilience
    try:
        cursor.execute('PRAGMA journal_mode=WAL')
        cursor.execute('PRAGMA synchronous=NORMAL')
        cursor.execute('PRAGMA busy_timeout=5000')
    except Exception:
        pass
    
    # Email lists table
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS email_lists (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            filename TEXT NOT NULL,
            total_emails INTEGER DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')
    
    # Add new columns to email_lists if they don't exist
    try:
        cursor.execute('ALTER TABLE email_lists ADD COLUMN geo_id INTEGER')
    except sqlite3.OperationalError:
        pass  # Column already exists
    
    try:
        cursor.execute('ALTER TABLE email_lists ADD COLUMN isp_id INTEGER')
    except sqlite3.OperationalError:
        pass  # Column already exists
    
    # Geo locations table
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS geo_locations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            country TEXT,
            region TEXT,
            city TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')
    
    # ISP providers table
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS isp_providers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            allowed_domains TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')
    # Per-campaign recipient tracking
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS campaign_recipients (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            campaign_id INTEGER NOT NULL,
            email TEXT NOT NULL,
            status TEXT,
            last_sent TIMESTAMP,
            UNIQUE(campaign_id, email)
        )
    ''')
    for column_name, column_def in [
        ('smtp_config_id', 'INTEGER'),
        ('message', 'TEXT')
    ]:
        try:
            cursor.execute(f'ALTER TABLE campaign_recipients ADD COLUMN {column_name} {column_def}')
        except sqlite3.OperationalError:
            pass
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS campaign_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            campaign_id INTEGER NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            smtp_config_id INTEGER,
            email TEXT,
            status TEXT,
            message TEXT
        )
    ''')
    try:
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaign_events_campaign ON campaign_events(campaign_id)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaign_events_created_at ON campaign_events(created_at)')
    except Exception:
        pass
    try:
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaign_recipients_campaign ON campaign_recipients(campaign_id)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaign_recipients_status ON campaign_recipients(status)')
    except Exception:
        pass
    # Add progress columns to campaigns
    try:
        cursor.execute('ALTER TABLE campaigns ADD COLUMN total_sent INTEGER DEFAULT 0')
    except sqlite3.OperationalError:
        pass
    try:
        cursor.execute('ALTER TABLE campaigns ADD COLUMN total_failed INTEGER DEFAULT 0')
    except sqlite3.OperationalError:
        pass
    # Add include_sent flag to campaigns
    try:
        cursor.execute('ALTER TABLE campaigns ADD COLUMN include_sent INTEGER DEFAULT 0')
    except sqlite3.OperationalError:
        pass
    
    # Email addresses table
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS email_addresses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            list_id INTEGER,
            email TEXT NOT NULL,
            status TEXT DEFAULT 'pending',
            last_sent TIMESTAMP,
            FOREIGN KEY (list_id) REFERENCES email_lists (id)
        )
    ''')
    
    # Add new columns to email_addresses if they don't exist
    try:
        cursor.execute('ALTER TABLE email_addresses ADD COLUMN geo_id INTEGER')
    except sqlite3.OperationalError:
        pass  # Column already exists
    
    try:
        cursor.execute('ALTER TABLE email_addresses ADD COLUMN isp_id INTEGER')
    except sqlite3.OperationalError:
        pass  # Column already exists
    
    # SMTP configurations table
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS smtp_configs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            host TEXT NOT NULL,
            port INTEGER NOT NULL,
            username TEXT NOT NULL,
            password TEXT NOT NULL,
            use_tls BOOLEAN DEFAULT 1,
            use_ssl BOOLEAN DEFAULT 0,
            daily_limit INTEGER DEFAULT 100,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')
    
    # Add new columns to smtp_configs if they don't exist
    try:
        cursor.execute('ALTER TABLE smtp_configs ADD COLUMN rotation_weight INTEGER DEFAULT 1')
    except sqlite3.OperationalError:
        pass  # Column already exists
    
    # Campaigns table
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS campaigns (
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
            total_failed INTEGER DEFAULT 0,
            FOREIGN KEY (email_list_id) REFERENCES email_lists (id)
        )
    ''')
    
    # Add new columns to campaigns if they don't exist
    new_campaign_columns = [
        ('smtp_config_ids', 'TEXT'),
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
        ('custom_from_address', 'TEXT'),
        ('custom_return_path', 'TEXT')
    ]
    
    for column_name, column_def in new_campaign_columns:
        try:
            cursor.execute(f'ALTER TABLE campaigns ADD COLUMN {column_name} {column_def}')
        except sqlite3.OperationalError:
            pass  # Column already exists
    
    # Campaign SMTP assignments table
    cursor.execute('''
        CREATE TABLE IF NOT EXISTS campaign_smtp (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            campaign_id INTEGER,
            smtp_config_id INTEGER,
            emails_sent INTEGER DEFAULT 0,
            emails_failed INTEGER DEFAULT 0,
            FOREIGN KEY (campaign_id) REFERENCES campaigns (id),
            FOREIGN KEY (smtp_config_id) REFERENCES smtp_configs (id)
        )
    ''')
    
    # Performance indexes (create after tables exist)
    try:
        # Deduplicate email_addresses on (list_id, email) before creating unique index
        cursor.execute('''
            DELETE FROM email_addresses
            WHERE id NOT IN (
                SELECT MIN(id)
                FROM email_addresses
                GROUP BY list_id, email
            )
        ''')
        
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaigns_status ON campaigns(status)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaigns_email_list_id ON campaigns(email_list_id)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_email_addresses_list_id ON email_addresses(list_id)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_email_addresses_email ON email_addresses(email)')
        cursor.execute('CREATE UNIQUE INDEX IF NOT EXISTS idx_email_addresses_list_email ON email_addresses(list_id, email)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaign_smtp_campaign_id ON campaign_smtp(campaign_id)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_campaign_smtp_smtp_id ON campaign_smtp(smtp_config_id)')
        cursor.execute('CREATE INDEX IF NOT EXISTS idx_smtp_configs_name ON smtp_configs(name)')
    except sqlite3.OperationalError:
        pass
    
    conn.commit()
    conn.close()

def allowed_file(filename):
    """Check if file extension is allowed"""
    return '.' in filename and filename.rsplit('.', 1)[1].lower() in ALLOWED_EXTENSIONS

def parse_email_file(filepath):
    """Parse email file and return list of emails"""
    emails = []
    try:
        with open(filepath, 'r', encoding='utf-8') as f:
            for line in f:
                email = line.strip()
                if email and '@' in email:
                    emails.append(email)
    except Exception as e:
        print(f"Error parsing file: {e}")
    return emails

@app.route('/')
def index():
    """Main dashboard"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Get statistics
    cursor.execute('SELECT COUNT(*) FROM email_lists')
    total_lists = cursor.fetchone()[0]
    
    cursor.execute('SELECT COUNT(*) FROM email_addresses')
    total_emails = cursor.fetchone()[0]
    
    cursor.execute('SELECT COUNT(*) FROM smtp_configs')
    total_smtp = cursor.fetchone()[0]
    
    cursor.execute('SELECT COUNT(*) FROM campaigns')
    total_campaigns = cursor.fetchone()[0]
    
    cursor.execute('SELECT COUNT(*) FROM geo_locations')
    total_geo = cursor.fetchone()[0]
    
    cursor.execute('SELECT COUNT(*) FROM isp_providers')
    total_isp = cursor.fetchone()[0]
    
    # Get recent campaigns
    cursor.execute('''
        SELECT id, name, status, total_sent, total_failed, created_at 
        FROM campaigns 
        ORDER BY created_at DESC 
        LIMIT 5
    ''')
    recent_campaigns = cursor.fetchall()
    
    conn.close()
    
    return render_template('index.html', 
                         total_lists=total_lists,
                         total_emails=total_emails,
                         total_smtp=total_smtp,
                         total_campaigns=total_campaigns,
                         total_geo=total_geo,
                         total_isp=total_isp,
                         recent_campaigns=recent_campaigns)

@app.route('/email_lists')
def email_lists():
    """Email lists management page with pagination"""
    page = safe_int(request.args.get('page'), default=1, minimum=1)
    per_page = safe_int(request.args.get('per_page'), default=20, minimum=1)
    offset = (page - 1) * per_page

    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT COUNT(*) FROM email_lists')
    total_lists = (cursor.fetchone() or [0])[0] or 0

    cursor.execute('''
        SELECT el.id, el.name, el.filename, el.total_emails, el.created_at, 
               el.geo_id, el.isp_id, gl.name as geo_name, ip.name as isp_name
        FROM email_lists el
        LEFT JOIN geo_locations gl ON el.geo_id = gl.id
        LEFT JOIN isp_providers ip ON el.isp_id = ip.id
        ORDER BY el.created_at DESC
        LIMIT ? OFFSET ?
    ''', (per_page, offset))
    lists = cursor.fetchall()
    
    # Get geo locations and ISP providers for dropdowns
    cursor.execute('SELECT * FROM geo_locations ORDER BY name')
    geo_locations = cursor.fetchall()
    
    cursor.execute('SELECT * FROM isp_providers ORDER BY name')
    isp_providers = cursor.fetchall()
    
    conn.close()
    return render_template('email_lists.html', lists=lists, geo_locations=geo_locations, isp_providers=isp_providers,
                           page=page, per_page=per_page, total_lists=total_lists)

@app.route('/upload_emails', methods=['POST'])
def upload_emails():
    """Handle email list upload"""
    if 'file' not in request.files:
        flash('No file selected')
        return redirect(url_for('email_lists'))
    
    file = request.files['file']
    list_name = request.form.get('list_name', '')
    geo_id = request.form.get('geo_id') or None
    isp_id = request.form.get('isp_id') or None
    
    if file.filename == '':
        flash('No file selected')
        return redirect(url_for('email_lists'))
    
    if not list_name:
        flash('Please provide a list name')
        return redirect(url_for('email_lists'))
    
    if file and allowed_file(file.filename):
        filename = secure_filename(file.filename)
        filepath = os.path.join(UPLOAD_FOLDER, filename)
        file.save(filepath)
        
        # Parse emails from file
        emails = parse_email_file(filepath)
        
        if not emails:
            flash('No valid emails found in file')
            return redirect(url_for('email_lists'))
        
        # Validate emails against ISP domain restrictions
        allowed_domains = None
        if isp_id:
            conn_isp = sqlite3.connect(DATABASE)
            cur_isp = conn_isp.cursor()
            cur_isp.execute('SELECT allowed_domains FROM isp_providers WHERE id = ?', (isp_id,))
            row = cur_isp.fetchone()
            conn_isp.close()
            raw_domains = (row[0] if row else '') or ''
            if raw_domains.strip():
                allowed_domains = {d.strip().lower() for d in raw_domains.split(',') if d.strip()}
        valid_emails = []
        invalid_emails = []
        
        for email in emails:
            if allowed_domains is None:
                valid_emails.append(email)
            else:
                try:
                    domain = email.split('@', 1)[1].lower()
                except Exception:
                    domain = ''
                if domain in allowed_domains:
                    valid_emails.append(email)
                else:
                    invalid_emails.append(email)
        
        if not valid_emails:
            flash(f'No valid emails found. All {len(emails)} emails failed domain validation for selected ISP.')
            return redirect(url_for('email_lists'))
        
        # Save to database
        conn = sqlite3.connect(DATABASE)
        cursor = conn.cursor()
        
        cursor.execute('''
            INSERT INTO email_lists (name, filename, total_emails, geo_id, isp_id)
            VALUES (?, ?, ?, ?, ?)
        ''', (list_name, filename, len(valid_emails), geo_id, isp_id))
        
        list_id = cursor.lastrowid
        
        # Insert valid emails with geo/ISP assignment
        dup_count = 0
        inserted_count = 0
        for email in valid_emails:
            try:
                cursor.execute('''
                    INSERT OR IGNORE INTO email_addresses (list_id, email, geo_id, isp_id)
                    VALUES (?, ?, ?, ?)
                ''', (list_id, email, geo_id, isp_id))
                if cursor.rowcount == 0:
                    dup_count += 1
                else:
                    inserted_count += 1
            except Exception as e:
                # log and continue
                logger.warning(f"Failed to insert email '{email}': {e}")
                invalid_emails.append(email)
        cursor.execute('UPDATE email_lists SET total_emails = ? WHERE id = ?', (inserted_count, list_id))
        if dup_count:
            flash(f"{dup_count} duplicate emails were skipped.")
        
        conn.commit()
        conn.close()
        
        # Success message with validation details
        success_msg = f'Successfully uploaded {inserted_count} emails to list "{list_name}"'
        if invalid_emails:
            success_msg += f' ({len(invalid_emails)} emails skipped due to domain restrictions)'
        flash(success_msg)
    else:
        flash('Invalid file type. Please upload .txt or .csv files')
    
    return redirect(url_for('email_lists'))

@app.route('/delete_email_list/<int:list_id>', methods=['POST'])
def delete_email_list(list_id):
    """Delete email list and all associated emails"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if any campaigns are using this email list
    cursor.execute('SELECT COUNT(*) FROM campaigns WHERE email_list_id = ?', (list_id,))
    campaign_count = cursor.fetchone()[0]
    
    if campaign_count > 0:
        flash(f'Cannot delete email list: {campaign_count} campaigns are using it', 'warning')
        conn.close()
        return redirect(url_for('email_lists'))
    
    # Get list name before deletion
    cursor.execute('SELECT name FROM email_lists WHERE id = ?', (list_id,))
    result = cursor.fetchone()
    
    if result:
        # Delete all emails in the list first
        cursor.execute('DELETE FROM email_addresses WHERE list_id = ?', (list_id,))
        # Delete the list
        cursor.execute('DELETE FROM email_lists WHERE id = ?', (list_id,))
        conn.commit()
        flash(f'Email list "{result[0]}" and all associated emails deleted successfully')
    else:
        flash('Email list not found', 'warning')
    
    conn.close()
    return redirect(url_for('email_lists'))

@app.route('/delete_multiple_email_lists', methods=['POST'])
def delete_multiple_email_lists():
    """Delete multiple email lists"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    list_ids = request.form.getlist('list_ids')
    if not list_ids:
        flash('No email lists selected for deletion', 'warning')
        conn.close()
        return redirect(url_for('email_lists'))
    
    deleted_count = 0
    skipped_count = 0
    errors = []
    
    for list_id in list_ids:
        try:
            list_id = int(list_id)
            
            # Check if any campaigns are using this email list
            cursor.execute('SELECT COUNT(*) FROM campaigns WHERE email_list_id = ?', (list_id,))
            campaign_count = cursor.fetchone()[0]
            
            if campaign_count > 0:
                cursor.execute('SELECT name FROM email_lists WHERE id = ?', (list_id,))
                result = cursor.fetchone()
                if result:
                    errors.append(f'"{result[0]}" is used by {campaign_count} campaign(s)')
                skipped_count += 1
                continue
            
            # Get list name before deletion
            cursor.execute('SELECT name FROM email_lists WHERE id = ?', (list_id,))
            result = cursor.fetchone()
            
            if result:
                # Delete all emails in this list
                cursor.execute('DELETE FROM email_addresses WHERE list_id = ?', (list_id,))
                
                # Delete the list itself
                cursor.execute('DELETE FROM email_lists WHERE id = ?', (list_id,))
                deleted_count += 1
            else:
                errors.append(f'Email list with ID {list_id} not found')
                
        except ValueError:
            errors.append(f'Invalid email list ID: {list_id}')
        except Exception as e:
            errors.append(f'Error deleting email list ID {list_id}: {str(e)}')
    
    conn.commit()
    conn.close()
    
    # Show results
    if deleted_count > 0:
        flash(f'Successfully deleted {deleted_count} email list(s)', 'success')
    
    if skipped_count > 0:
        flash(f'Skipped {skipped_count} email list(s) that are in use by campaigns', 'warning')
    
    if errors:
        for error in errors[:5]:  # Show first 5 errors
            flash(error, 'warning')
        if len(errors) > 5:
            flash(f'... and {len(errors) - 5} more errors', 'warning')
    
    return redirect(url_for('email_lists'))

@app.route('/view_emails/<int:list_id>')
def view_emails(list_id):
    """View emails in a specific list"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Get list info
    cursor.execute('SELECT name FROM email_lists WHERE id = ?', (list_id,))
    list_info = cursor.fetchone()
    
    if not list_info:
        flash('Email list not found', 'warning')
        return redirect(url_for('email_lists'))
    
    # Get emails with pagination
    page = request.args.get('page', 1, type=int)
    per_page = 50
    offset = (page - 1) * per_page
    
    cursor.execute('''
        SELECT email, status, last_sent, COALESCE(bounce_count,0) 
        FROM email_addresses 
        WHERE list_id = ? 
        ORDER BY id 
        LIMIT ? OFFSET ?
    ''', (list_id, per_page, offset))
    emails = cursor.fetchall()
    
    # Get total count
    cursor.execute('SELECT COUNT(*) FROM email_addresses WHERE list_id = ?', (list_id,))
    total_emails = cursor.fetchone()[0]
    
    conn.close()
    
    return render_template('view_emails.html', 
                         list_name=list_info[0],
                         list_id=list_id,
                         emails=emails,
                         page=page,
                         per_page=per_page,
                         total_emails=total_emails)

@app.route('/smtp_configs')
def smtp_configs():
    """SMTP configurations management page with pagination"""
    page = safe_int(request.args.get('page'), default=1, minimum=1)
    per_page = safe_int(request.args.get('per_page'), default=20, minimum=1)
    offset = (page - 1) * per_page

    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT COUNT(*) FROM smtp_configs')
    total_configs = (cursor.fetchone() or [0])[0] or 0

    cursor.execute('''
        SELECT id, name, host, port, username, password, use_tls, use_ssl,
               daily_limit, created_at
        FROM smtp_configs ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ''', (per_page, offset))
    configs = cursor.fetchall()
    conn.close()
    return render_template('smtp_configs.html', configs=configs,
                           page=page, per_page=per_page, total_configs=total_configs)

@app.route('/add_smtp', methods=['POST'])
def add_smtp():
    """Add new SMTP configuration"""
    host = request.form.get('host')
    port = safe_int(request.form.get('port'), default=0)
    username = request.form.get('username')
    password = request.form.get('password')
    use_tls = bool(request.form.get('use_tls'))
    use_ssl = bool(request.form.get('use_ssl'))
    daily_limit = safe_int(request.form.get('daily_limit'), default=0)
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Use username as the name
    name = username
    
    # Check if username already exists
    cursor.execute('SELECT id FROM smtp_configs WHERE name = ?', (name,))
    if cursor.fetchone():
        flash(f'SMTP configuration with username "{name}" already exists', 'warning')
        conn.close()
        return redirect(url_for('smtp_configs'))

    encrypted_pw = encrypt_password(password)
    cursor.execute('''
        INSERT INTO smtp_configs (name, host, port, username, password, use_tls, use_ssl, daily_limit)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ''', (name, host, port, username, encrypted_pw, use_tls, use_ssl, daily_limit))
    
    conn.commit()
    conn.close()
    
    flash(f'SMTP configuration "{name}" added successfully')
    return redirect(url_for('smtp_configs'))

@csrf.exempt
@app.route('/add_bulk_smtp', methods=['POST'])
def add_bulk_smtp():
    """Add multiple SMTP configurations from bulk input"""
    bulk_configs = request.form.get('bulk_configs', '').strip()
    
    if not bulk_configs:
        flash('No SMTP configurations provided')
        return redirect(url_for('smtp_configs'))
    
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    success_count = 0
    error_count = 0
    errors = []
    
    lines = bulk_configs.split('\n')
    for i, line in enumerate(lines, 1):
        line = line.strip()
        if not line or line.startswith('#'):
            continue
            
        try:
            # Parse format: host|port|username|password|tls|ssl|daily_limit
            parts = line.split('|')
            if len(parts) < 4:
                errors.append(f'Line {i}: Insufficient parameters (need at least host|port|username|password)')
                error_count += 1
                continue
            
            host = parts[0].strip()
            port = safe_int(parts[1].strip(), default=0)
            username = parts[2].strip()
            password = parts[3].strip()
            use_tls = len(parts) > 4 and parts[4].strip().lower() in ['true', '1', 'yes', 't']
            use_ssl = len(parts) > 5 and parts[5].strip().lower() in ['true', '1', 'yes', 't']
            daily_limit = safe_int(parts[6].strip(), default=0) if len(parts) > 6 else 0
            encrypted_pw = encrypt_password(password)
            
            # Use username as the name
            name = username
            
            # Check if configuration already exists (by username)
            cursor.execute('SELECT id FROM smtp_configs WHERE name = ?', (name,))
            if cursor.fetchone():
                errors.append(f'Line {i}: Configuration with username "{name}" already exists')
                error_count += 1
                continue
            
            cursor.execute('''
                INSERT INTO smtp_configs (name, host, port, username, password, use_tls, use_ssl, daily_limit)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ''', (name, host, port, username, encrypted_pw, use_tls, use_ssl, daily_limit))
            
            success_count += 1
            
        except ValueError as e:
            errors.append(f'Line {i}: Invalid format - {str(e)}')
            error_count += 1
        except Exception as e:
            errors.append(f'Line {i}: Error - {str(e)}')
            error_count += 1
    
    conn.commit()
    conn.close()
    
    # Show results
    if success_count > 0:
        flash(f'Successfully added {success_count} SMTP configurations')
    
    if error_count > 0:
        error_msg = f'Failed to add {error_count} configurations: ' + '; '.join(errors[:3])
        if len(errors) > 3:
            error_msg += f' (and {len(errors) - 3} more errors)'
        flash(error_msg, 'warning')
    
    return redirect(url_for('smtp_configs'))

@app.route('/delete_smtp/<int:smtp_id>', methods=['POST'])
def delete_smtp(smtp_id):
    """Delete SMTP configuration"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if any campaigns are using this SMTP config
    cursor.execute('SELECT COUNT(*) FROM campaign_smtp WHERE smtp_config_id = ?', (smtp_id,))
    campaign_count = cursor.fetchone()[0]
    
    if campaign_count > 0:
        flash(f'Cannot delete SMTP configuration: {campaign_count} campaigns are using it', 'warning')
        conn.close()
        return redirect(url_for('smtp_configs'))
    
    cursor.execute('SELECT name FROM smtp_configs WHERE id = ?', (smtp_id,))
    result = cursor.fetchone()
    
    if result:
        cursor.execute('DELETE FROM smtp_configs WHERE id = ?', (smtp_id,))
        conn.commit()
        flash(f'SMTP configuration "{result[0]}" deleted successfully')
    else:
        flash('SMTP configuration not found', 'warning')
    
    conn.close()
    return redirect(url_for('smtp_configs'))

@app.route('/delete_multiple_smtp', methods=['POST'])
def delete_multiple_smtp():
    """Delete multiple SMTP configurations"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    smtp_ids = request.form.getlist('smtp_ids')
    if not smtp_ids:
        flash('No SMTP configurations selected for deletion', 'warning')
        conn.close()
        return redirect(url_for('smtp_configs'))
    
    deleted_count = 0
    skipped_count = 0
    errors = []
    
    for smtp_id in smtp_ids:
        try:
            smtp_id = int(smtp_id)
            
            # Check if any campaigns are using this SMTP config
            cursor.execute('SELECT COUNT(*) FROM campaign_smtp WHERE smtp_config_id = ?', (smtp_id,))
            campaign_count = cursor.fetchone()[0]
            
            if campaign_count > 0:
                cursor.execute('SELECT name FROM smtp_configs WHERE id = ?', (smtp_id,))
                result = cursor.fetchone()
                if result:
                    errors.append(f'"{result[0]}" is used by {campaign_count} campaign(s)')
                skipped_count += 1
                continue
            
            # Delete the SMTP config
            cursor.execute('SELECT name FROM smtp_configs WHERE id = ?', (smtp_id,))
            result = cursor.fetchone()
            
            if result:
                cursor.execute('DELETE FROM smtp_configs WHERE id = ?', (smtp_id,))
                deleted_count += 1
            else:
                errors.append(f'SMTP configuration with ID {smtp_id} not found')
                
        except ValueError:
            errors.append(f'Invalid SMTP ID: {smtp_id}')
        except Exception as e:
            errors.append(f'Error deleting SMTP ID {smtp_id}: {str(e)}')
    
    conn.commit()
    conn.close()
    
    # Show results
    if deleted_count > 0:
        flash(f'Successfully deleted {deleted_count} SMTP configuration(s)', 'success')
    
    if skipped_count > 0:
        flash(f'Skipped {skipped_count} SMTP configuration(s) that are in use by campaigns', 'warning')
    
    if errors:
        for error in errors[:5]:  # Show first 5 errors
            flash(error, 'warning')
        if len(errors) > 5:
            flash(f'... and {len(errors) - 5} more errors', 'warning')
    
    return redirect(url_for('smtp_configs'))

@app.route('/delete_all_smtp', methods=['POST'])
def delete_all_smtp():
    """Delete all SMTP configurations"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    try:
        # Get count of SMTP configs
        cursor.execute('SELECT COUNT(*) FROM smtp_configs')
        total_count = cursor.fetchone()[0]
        
        if total_count == 0:
            flash('No SMTP configurations found to delete', 'info')
            conn.close()
            return redirect(url_for('smtp_configs'))
        
        # Check which SMTP configs are being used by campaigns
        cursor.execute('''
            SELECT DISTINCT s.id, s.name, COUNT(cs.campaign_id) as campaign_count
            FROM smtp_configs s
            LEFT JOIN campaign_smtp cs ON s.id = cs.smtp_config_id
            GROUP BY s.id, s.name
            HAVING campaign_count > 0
        ''')
        used_configs = cursor.fetchall()
        
        if used_configs:
            # Show warning about configs in use
            used_names = [config[1] for config in used_configs]
            flash(f'Cannot delete SMTP configurations that are in use by campaigns: {", ".join(used_names)}', 'warning')
            conn.close()
            return redirect(url_for('smtp_configs'))
        
        # Delete all campaign_smtp associations first
        cursor.execute('DELETE FROM campaign_smtp')
        
        # Delete all SMTP configs
        cursor.execute('DELETE FROM smtp_configs')
        
        conn.commit()
        flash(f'Successfully deleted all {total_count} SMTP configuration(s)', 'success')
        
    except Exception as e:
        conn.rollback()
        flash(f'Error deleting all SMTP configurations: {str(e)}', 'error')
    finally:
        conn.close()
    
    return redirect(url_for('smtp_configs'))

@app.route('/force_delete_all_smtp', methods=['POST'])
def force_delete_all_smtp():
    """Force delete all SMTP configurations (even if used by campaigns)"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    try:
        # Get count of SMTP configs before deletion
        cursor.execute('SELECT COUNT(*) FROM smtp_configs')
        total_count = cursor.fetchone()[0]
        
        if total_count == 0:
            flash('No SMTP configurations found to delete', 'info')
            conn.close()
            return redirect(url_for('smtp_configs'))
        
        # Clear all campaign-SMTP associations first
        cursor.execute('DELETE FROM campaign_smtp')
        
        # Clear SMTP config IDs from campaigns table
        cursor.execute('UPDATE campaigns SET smtp_config_ids = NULL WHERE smtp_config_ids IS NOT NULL')
        
        # Delete all SMTP configs
        cursor.execute('DELETE FROM smtp_configs')
        
        conn.commit()
        flash(f'Successfully force deleted all {total_count} SMTP configuration(s). Campaigns have been preserved but need new SMTP configs to be added.', 'success')
        
    except Exception as e:
        conn.rollback()
        flash(f'Error force deleting all SMTP configurations: {str(e)}', 'error')
    finally:
        conn.close()
    
    return redirect(url_for('smtp_configs'))

@app.route('/edit_smtp/<int:smtp_id>')
def edit_smtp(smtp_id):
    """Edit SMTP configuration page"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT * FROM smtp_configs WHERE id = ?', (smtp_id,))
    config = cursor.fetchone()
    conn.close()
    
    if not config:
        flash('SMTP configuration not found', 'warning')
        return redirect(url_for('smtp_configs'))
    # decrypt password for display
    config = list(config)
    config[5] = decrypt_password(config[5])
    return render_template('edit_smtp.html', config=config)

@app.route('/update_smtp/<int:smtp_id>', methods=['POST'])
def update_smtp(smtp_id):
    """Update SMTP configuration"""
    host = request.form.get('host')
    port = safe_int(request.form.get('port'), default=0)
    username = request.form.get('username')
    password = request.form.get('password')
    use_tls = bool(request.form.get('use_tls'))
    use_ssl = bool(request.form.get('use_ssl'))
    daily_limit = safe_int(request.form.get('daily_limit'), default=0)
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Use username as the name
    name = username
    
    # Check if username is being changed and if it conflicts
    cursor.execute('SELECT name, password FROM smtp_configs WHERE id = ?', (smtp_id,))
    existing = cursor.fetchone()
    if not existing:
        conn.close()
        flash('SMTP configuration not found', 'warning')
        return redirect(url_for('smtp_configs'))
    old_name, old_password = existing
    password_to_save = encrypt_password(password) if password else old_password
    
    if name != old_name:
        cursor.execute('SELECT id FROM smtp_configs WHERE name = ? AND id != ?', (name, smtp_id))
        if cursor.fetchone():
            flash(f'SMTP configuration with username "{name}" already exists', 'warning')
            conn.close()
            return redirect(url_for('edit_smtp', smtp_id=smtp_id))
    
    cursor.execute('''
        UPDATE smtp_configs 
        SET name = ?, host = ?, port = ?, username = ?, password = ?, 
            use_tls = ?, use_ssl = ?, daily_limit = ?
        WHERE id = ?
    ''', (name, host, port, username, password_to_save, use_tls, use_ssl, daily_limit, smtp_id))
    
    conn.commit()
    conn.close()
    
    flash(f'SMTP configuration "{name}" updated successfully')
    return redirect(url_for('smtp_configs'))

@app.route('/test_campaign', methods=['POST'])
def test_campaign():
    """Send test emails for a campaign"""
    try:
        print(f"DEBUG: test_campaign called")
        print(f"DEBUG: Request method: {request.method}")
        print(f"DEBUG: Content type: {request.content_type}")
        
        content_len = request.content_length or 0
        max_len = app.config.get('MAX_CONTENT_LENGTH')
        if max_len and content_len and content_len > max_len:
            wants_json = (
                'application/json' in (request.headers.get('Accept') or '')
                or request.headers.get('X-Requested-With') == 'XMLHttpRequest'
                or request.path.endswith('/test_campaign')
            )
            msg = 'Request too large. Reduce content size or increase MAX_CONTENT_LENGTH.'
            if wants_json:
                return jsonify({'success': False, 'message': msg}), 413
            flash(msg, 'warning')
            return redirect(url_for('campaigns')), 413
        
        # Support JSON payloads to avoid multipart parser limits
        content_type = (request.content_type or '')
        is_json_req = 'application/json' in content_type
        if is_json_req:
            data = request.get_json(silent=True) or {}
            is_ajax = data.get('draft_name') is not None
            campaign_id = data.get('campaign_id')
            test_emails = (data.get('test_emails') or '').strip()
            draft_name = data.get('draft_name')
            draft_subject = data.get('draft_subject')
            draft_content = data.get('draft_content')
            draft_smtp_ids = data.get('draft_smtp_config_ids') or []
            draft_from_name = (data.get('draft_from_name') or '').strip()
            draft_from_address = (data.get('draft_from_address') or '').strip()
            draft_return_path = (data.get('draft_return_path') or '').strip()
        else:
            is_ajax = request.form.get('draft_name') is not None
            campaign_id = request.form.get('campaign_id')
            test_emails = request.form.get('test_emails', '').strip()
            draft_name = request.form.get('draft_name')
            draft_subject = request.form.get('draft_subject')
            draft_content = request.form.get('draft_content')
            draft_smtp_ids = request.form.getlist('draft_smtp_config_ids')
            draft_from_name = request.form.get('draft_from_name', '').strip()
            draft_from_address = (request.form.get('draft_from_address', '') or '').strip()
            draft_return_path = (request.form.get('draft_return_path', '') or '').strip()
        print(f"DEBUG: Is AJAX request: {is_ajax}")
        
        print(f"DEBUG: campaign_id: {campaign_id}")
        print(f"DEBUG: test_emails: {test_emails}")
        print(f"DEBUG: draft_name: {draft_name}")
        print(f"DEBUG: draft_subject: {draft_subject}")
        print(f"DEBUG: draft_content length: {len(draft_content) if draft_content else 0}")
        print(f"DEBUG: draft_smtp_ids: {draft_smtp_ids}")
        print(f"DEBUG: draft_from_name: '{draft_from_name}'")
        try:
            _dbg_addr = (draft_from_address if is_json_req else (locals().get('draft_from_address', '')))
            _dbg_rp = (draft_return_path if is_json_req else (locals().get('draft_return_path', '')))
            print(f"DEBUG: draft_from_address: '{_dbg_addr}'")
            print(f"DEBUG: draft_return_path: '{_dbg_rp}'")
        except Exception:
            pass
        
        if not test_emails:
            if is_ajax:
                return jsonify({'success': False, 'message': 'Please enter test email addresses'})
            flash('Please enter test email addresses', 'warning')
            return redirect(url_for('campaigns'))
        
        # Parse test emails (comma or newline separated)
        email_list = []
        for email in test_emails.replace('\n', ',').split(','):
            email = email.strip()
            if email and '@' in email:
                email_list.append(email)
        
        if not email_list:
            if is_ajax:
                return jsonify({'success': False, 'message': 'No valid email addresses found'})
            flash('No valid email addresses found', 'warning')
            return redirect(url_for('campaigns'))
        
        conn = sqlite3.connect(DATABASE)
        cursor = conn.cursor()
        
        # If draft fields are present, use them directly without requiring a saved campaign
        if draft_subject and draft_content and draft_smtp_ids:
            # draft_smtp_ids may be numeric, ensure they are strings before joining
            campaign = (draft_name or 'Draft Test', draft_subject, draft_content, ','.join(str(x) for x in (draft_smtp_ids if isinstance(draft_smtp_ids, list) else [draft_smtp_ids])), None)
            smtp_config_ids = [str(x) for x in (draft_smtp_ids if isinstance(draft_smtp_ids, list) else [draft_smtp_ids])]
        else:
            # Get campaign details
            cursor.execute('''
                SELECT name, subject, content, smtp_config_ids, email_list_id, custom_from_name, custom_from_address, custom_return_path
                FROM campaigns WHERE id = ?
            ''', (campaign_id,))
            campaign = cursor.fetchone()
            if not campaign:
                if is_ajax:
                    return jsonify({'success': False, 'message': 'Campaign not found'})
                flash('Campaign not found', 'warning')
                conn.close()
                return redirect(url_for('campaigns'))
            # Get SMTP configurations
            smtp_config_ids = campaign[3].split(',') if campaign[3] else []
            
        if not smtp_config_ids:
            if is_ajax:
                return jsonify({'success': False, 'message': 'No SMTP configurations found for this campaign'})
            flash('No SMTP configurations found for this campaign', 'warning')
            conn.close()
            return redirect(url_for('campaigns'))
        
        # Get all SMTP configurations for testing
        print(f"DEBUG: SMTP config IDs: {smtp_config_ids}")
        
        smtp_configs = []
        for smtp_id in smtp_config_ids:
            cursor.execute('''
                SELECT host, port, username, password, use_tls, use_ssl, name
                FROM smtp_configs WHERE id = ?
            ''', (int(smtp_id),))
            smtp_config = cursor.fetchone()

            if smtp_config:
                # decrypt password if encrypted
                raw_pw = smtp_config[3]
                pw = decrypt_password(raw_pw)
                smtp_configs.append({
                    'host': smtp_config[0],
                    'port': smtp_config[1],
                    'username': smtp_config[2],
                    'password': pw,
                    'use_tls': bool(smtp_config[4]),
                    'use_ssl': bool(smtp_config[5]),
                    'name': smtp_config[6]
                })
        
        print(f"DEBUG: Found {len(smtp_configs)} SMTP configs: {[cfg['name'] for cfg in smtp_configs]}")
        
        if not smtp_configs:
            if is_ajax:
                return jsonify({'success': False, 'message': 'No valid SMTP configurations found'})
            flash('No valid SMTP configurations found', 'warning')
            conn.close()
            return redirect(url_for('campaigns'))
        
        # Send test emails using all SMTP configs
        success_count = 0
        failed_count = 0
        error_messages = []
        detailed_results = []
        
        print(f"DEBUG: About to send test emails to: {email_list}")
        print(f"DEBUG: Campaign subject: {campaign[1]}")
        print(f"DEBUG: Campaign content length: {len(campaign[2])}")
        
        # For AJAX draft tests, limit to first recipient for speed
        if is_ajax and len(email_list) > 1:
            email_list = [email_list[0]]
        
        # Send tests concurrently per recipient across SMTPs
        from concurrent.futures import ThreadPoolExecutor, as_completed
        for email in email_list:
            futures = {}
            with ThreadPoolExecutor(max_workers=max(1, len(smtp_configs))) as executor:
                for smtp_config in smtp_configs:
                    futures[executor.submit(
                        send_email_smtp,
                        smtp_config,
                        email,
                        campaign[1],
                        campaign[2],
                        email_list_id=(campaign[4] if len(campaign) > 4 else None),
                        custom_from_name=(draft_from_name or (campaign[5] if len(campaign) > 5 else None)),
                        custom_from_address=(draft_from_address if (locals().get('draft_from_address', '') or '').strip() else (campaign[6] if len(campaign) > 6 else None)),
                        custom_return_path=(draft_return_path if (locals().get('draft_return_path', '') or '').strip() else (campaign[7] if len(campaign) > 7 else None))
                    )] = smtp_config
                for future in as_completed(futures):
                    smtp_config = futures[future]
                    try:
                        success, message = future.result()
                    except Exception as e:
                        success, message = False, str(e)
                    print(f"DEBUG: Email result for {email} via {smtp_config['name']}: success={success}, message={message}")
                    detailed_results.append({
                        'email': email,
                        'smtp': smtp_config['name'],
                        'success': success,
                        'message': f"{smtp_config['name']}: {message}"
                    })
                    if success:
                        success_count += 1
                    else:
                        failed_count += 1
                        error_messages.append(f"{smtp_config['name']} -> {email}: {message}")
        
        conn.close()
        
        # Prepare response message
        response_message = ""
        if success_count > 0:
            # Collect all SMTPs that sent successfully
            successful_smtps = [result['smtp'] for result in detailed_results if result['success']]
            unique_smtps = list(set(successful_smtps))
            
            if len(unique_smtps) == 1:
                response_message += f'Test email sent successfully {success_count} time(s) using 1 SMTP config: {unique_smtps[0]}'
            else:
                smtp_list = unique_smtps[:5]
                response_message += f'Test email sent successfully {success_count} time(s) using {len(unique_smtps)} SMTP config(s): {", ".join(smtp_list)}'
                if len(unique_smtps) > 5:
                    response_message += f' (and {len(unique_smtps) - 5} more)'
        
        if failed_count > 0:
            if response_message:
                response_message += ". "
                response_message += f'Failed to send test email {failed_count} time(s)'
            if error_messages:
                response_message += f". Errors: {'; '.join(error_messages[:3])}"  # Show first 3 errors
        
        # Return JSON for AJAX requests
        if is_ajax:
            return jsonify({
                'success': success_count > 0,
                'message': response_message,
                'success_count': success_count,
                'failed_count': failed_count,
                'detailed_results': detailed_results
            })
        
        # Return redirect for regular form submissions
        if response_message:
            flash(response_message, 'success' if success_count > 0 and failed_count == 0 else 'warning')
        
        return redirect(url_for('campaigns'))
    except RequestEntityTooLarge as e:
        print(f"ERROR in test_campaign (413): {e}")
        wants_json = (
            'application/json' in (request.headers.get('Accept') or '')
            or request.headers.get('X-Requested-With') == 'XMLHttpRequest'
            or request.path.endswith('/test_campaign')
        )
        msg = 'Request too large. Reduce content size or increase MAX_CONTENT_LENGTH.'
        if wants_json:
            return jsonify({'success': False, 'message': msg}), 413
        flash(msg, 'warning')
        return redirect(url_for('campaigns')), 413
    except Exception as e:
        print(f"ERROR in test_campaign: {e}")
        import traceback
        traceback.print_exc()
        # Avoid parsing form again; detect AJAX via headers
        wants_json = (
            'application/json' in (request.headers.get('Accept') or '')
            or request.headers.get('X-Requested-With') == 'XMLHttpRequest'
            or request.path.endswith('/test_campaign')
        )
        if wants_json:
            return jsonify({'success': False, 'message': f'Error: {str(e)}'})
        flash(f'Error: {str(e)}', 'error')
        return redirect(url_for('campaigns'))

@app.route('/campaigns')
def campaigns():
    """Campaigns management page with pagination"""
    page = safe_int(request.args.get('page'), default=1, minimum=1)
    per_page = safe_int(request.args.get('per_page'), default=20, minimum=1)
    offset = (page - 1) * per_page

    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT COUNT(*) FROM campaigns')
    total_campaigns = (cursor.fetchone() or [0])[0] or 0

    cursor.execute('''
        SELECT c.id, c.name, c.subject, c.content, c.email_list_id, c.status,
               c.created_at, c.started_at, c.completed_at, c.total_sent, c.total_failed,
               c.smtp_config_ids, el.name as email_list_name, el.total_emails
        FROM campaigns c
        LEFT JOIN email_lists el ON c.email_list_id = el.id
        ORDER BY c.created_at DESC
        LIMIT ? OFFSET ?
    ''', (per_page, offset))
    campaigns_data = cursor.fetchall()

    # Get SMTP configurations for each campaign and fix totals
    campaigns_with_smtp = []
    for campaign in campaigns_data:
        smtp_names = []
        if campaign[11]:  # smtp_config_ids column
            smtp_ids = campaign[11].split(',')
            for smtp_id in smtp_ids:
                cursor.execute('SELECT username FROM smtp_configs WHERE id = ?', (smtp_id.strip(),))
                result = cursor.fetchone()
                if result:
                    smtp_names.append(result[0])
        try:
            cursor.execute('SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id = ? AND status = "sent"', (campaign[0],))
            sent_count = (cursor.fetchone() or [0])[0] or 0
            cursor.execute('SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id = ? AND status = "failed"', (campaign[0],))
            failed_count = (cursor.fetchone() or [0])[0] or 0
        except Exception:
            sent_count = campaign[9] or 0
            failed_count = campaign[10] or 0
        campaign = (
            campaign[0], campaign[1], campaign[2], campaign[3], campaign[4], campaign[5],
            campaign[6], campaign[7], campaign[8], sent_count, failed_count,
            campaign[11], campaign[12], campaign[13]
        )
        campaigns_with_smtp.append(campaign + (', '.join(smtp_names),))

    campaigns_data = campaigns_with_smtp

    # Get email lists and SMTP configs for dropdowns
    cursor.execute('SELECT id, name, filename, total_emails FROM email_lists ORDER BY created_at DESC')
    email_lists = cursor.fetchall()
    
    cursor.execute('SELECT id, username, host, port FROM smtp_configs')
    smtp_configs = cursor.fetchall()
    
    conn.close()
    
    return render_template('campaigns.html', 
                         campaigns=campaigns_data,
                         email_lists=email_lists,
                         smtp_configs=smtp_configs,
                         page=page,
                         per_page=per_page,
                         total_campaigns=total_campaigns)

@app.route('/campaigns/new')
def new_campaign():
    """Dedicated page for creating a new campaign"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()

    # Get email lists and SMTP configs for dropdowns
    cursor.execute('SELECT id, name, filename, total_emails FROM email_lists ORDER BY created_at DESC')
    email_lists = cursor.fetchall()

    cursor.execute('SELECT id, username, host, port FROM smtp_configs')
    smtp_configs = cursor.fetchall()

    conn.close()

    return render_template('create_campaign.html',
                           email_lists=email_lists,
                           smtp_configs=smtp_configs)

@app.route('/create_campaign', methods=['POST'])
def create_campaign():
    """Create new campaign"""
    name = request.form.get('name')
    subject = request.form.get('subject')
    content = request.form.get('content')
    email_list_id = request.form.get('email_list_id')
    smtp_config_ids = request.form.getlist('smtp_config_ids')  # Get multiple SMTP IDs
    emails_per_period = safe_int(request.form.get('emails_per_period', 10), default=10, minimum=1)
    time_period = request.form.get('time_period', 'minute')
    # Force single distribution method: per-SMTP burst
    rotation_mode = 'per_smtp'
    delay_between_emails = safe_float(request.form.get('delay_between_emails', 1.0), default=1.0, minimum=0.0)
    use_random_delay = 1 if request.form.get('use_random_delay') else 0
    delay_min = safe_float(request.form.get('delay_min', 0.5), default=0.5, minimum=0.0)
    delay_max = safe_float(request.form.get('delay_max', 2.0), default=2.0, minimum=0.0)
    test_monitor_enabled = 1 if request.form.get('test_monitor_enabled') else 0
    test_monitor_period_seconds = safe_int(request.form.get('test_monitor_period_seconds', 0) or 0, default=0, minimum=0)
    test_monitor_recipients = request.form.get('test_monitor_recipients', '').strip()
    test_monitor_mode = request.form.get('test_monitor_mode', 'single')
    test_monitor_smtp_id = request.form.get('test_monitor_smtp_id')
    max_emails_to_send = request.form.get('max_emails_to_send')
    max_emails_to_send = safe_int(max_emails_to_send, default=None, minimum=1) if max_emails_to_send else None
    start_position = request.form.get('start_position')
    start_position = safe_int(start_position, default=None, minimum=1) if start_position else None
    end_position = request.form.get('end_position')
    end_position = safe_int(end_position, default=None, minimum=1) if end_position else None
    custom_from_name = request.form.get('custom_from_name', '').strip()
    custom_from_address = (request.form.get('custom_from_address', '') or '').strip()
    custom_return_path = (request.form.get('custom_return_path', '') or '').strip()
    if custom_from_address and '@' not in custom_from_address:
        custom_from_address = ''
    if custom_return_path and '@' not in custom_return_path:
        custom_return_path = ''
    include_sent = 1
    
    if time_period not in ['second', 'minute', 'hour']:
        time_period = 'minute'
        flash('Invalid time period. Defaulted to minute.', 'warning')
    emails_per_period = max(1, min(1000, emails_per_period))
    if float(delay_between_emails) < 0:
        delay_between_emails = 0.0
        flash('Negative delay adjusted to 0 seconds.', 'warning')
    if use_random_delay:
        if delay_min <= 0:
            delay_min = 0.1
        if delay_max <= 0:
            delay_max = 0.5
        if delay_min > delay_max:
            delay_min, delay_max = delay_max, delay_min
            flash('Random delay range corrected (min was greater than max).', 'warning')
    if not smtp_config_ids:
        flash('Please select at least one SMTP configuration', 'warning')
        return redirect(url_for('campaigns'))
    
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Create campaign
    cursor.execute('''
        INSERT INTO campaigns (name, subject, content, email_list_id, smtp_config_ids,
                              emails_per_period, time_period, rotation_mode, delay_between_emails,
                              use_random_delay, delay_min, delay_max, test_monitor_enabled, test_monitor_period_seconds, test_monitor_recipients,
                              test_monitor_mode, test_monitor_smtp_id, max_emails_to_send, start_position, end_position,
                              custom_from_name, custom_from_address, custom_return_path, include_sent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ''', (name, subject, content, email_list_id, ','.join(map(str, smtp_config_ids)),
          emails_per_period, time_period, rotation_mode, delay_between_emails,
          use_random_delay, delay_min, delay_max, test_monitor_enabled, test_monitor_period_seconds, test_monitor_recipients,
          test_monitor_mode, test_monitor_smtp_id, max_emails_to_send, start_position, end_position,
          custom_from_name, custom_from_address, custom_return_path, include_sent))
    
    campaign_id = cursor.lastrowid
    
    # Create campaign-SMTP associations
    for smtp_id in smtp_config_ids:
        cursor.execute('''
            INSERT INTO campaign_smtp (campaign_id, smtp_config_id)
            VALUES (?, ?)
        ''', (campaign_id, smtp_id))
    
    conn.commit()
    conn.close()
    
    flash(f'Campaign "{name}" created successfully with {len(smtp_config_ids)} SMTP configuration(s)')
    return redirect(url_for('campaigns'))

@app.route('/edit_campaign/<int:campaign_id>')
def edit_campaign(campaign_id):
    """Edit campaign page"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Get campaign details
    cursor.execute('''
        SELECT id, name, subject, content, email_list_id, smtp_config_ids, 
               emails_per_period, time_period, rotation_mode, delay_between_emails,
               use_random_delay, delay_min, delay_max, test_monitor_enabled, test_monitor_period_seconds, test_monitor_recipients,
               test_monitor_mode, test_monitor_smtp_id, max_emails_to_send, start_position, end_position, 
               custom_from_name, custom_from_address, custom_return_path, status
        FROM campaigns WHERE id = ?
    ''', (campaign_id,))
    campaign = cursor.fetchone()
    
    if not campaign:
        flash('Campaign not found', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    # Check if campaign can be edited (draft, paused, stopped, and completed campaigns)
    status_idx = 24  # status is the last field in the SELECT query
    if campaign[status_idx] not in ['draft', 'paused', 'stopped', 'completed']:
        flash('Only draft, paused, stopped, and completed campaigns can be edited', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    # Get email lists and SMTP configs for dropdowns
    cursor.execute('SELECT id, name, filename, total_emails FROM email_lists ORDER BY created_at DESC')
    email_lists = cursor.fetchall()
    
    cursor.execute('SELECT id, username, host, port FROM smtp_configs')
    smtp_configs = cursor.fetchall()
    
    conn.close()
    
    return render_template('edit_campaign.html', 
                         campaign=campaign,
                         email_lists=email_lists,
                         smtp_configs=smtp_configs)

@app.route('/update_campaign/<int:campaign_id>', methods=['POST'])
def update_campaign(campaign_id):
    """Update campaign"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if campaign exists and is editable
    cursor.execute('SELECT status FROM campaigns WHERE id = ?', (campaign_id,))
    result = cursor.fetchone()
    if not result or result[0] not in ['draft', 'paused', 'stopped', 'completed']:
        flash('Campaign not found or not editable', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    # Get form data
    name = request.form.get('name')
    subject = request.form.get('subject')
    content = request.form.get('content')
    email_list_id = request.form.get('email_list_id')
    smtp_config_ids = request.form.getlist('smtp_config_ids')
    emails_per_period = safe_int(request.form.get('emails_per_period', 10), default=10, minimum=1)
    time_period = request.form.get('time_period', 'minute')
    # Force single distribution method: per-SMTP burst
    rotation_mode = 'per_smtp'
    delay_between_emails = safe_float(request.form.get('delay_between_emails', 1.0), default=1.0, minimum=0.0)
    use_random_delay = 1 if request.form.get('use_random_delay') else 0
    delay_min = safe_float(request.form.get('delay_min', 0.5), default=0.5, minimum=0.0)
    delay_max = safe_float(request.form.get('delay_max', 2.0), default=2.0, minimum=0.0)
    test_monitor_enabled = 1 if request.form.get('test_monitor_enabled') else 0
    test_monitor_period_seconds = safe_int(request.form.get('test_monitor_period_seconds', 0) or 0, default=0, minimum=0)
    test_monitor_recipients = request.form.get('test_monitor_recipients', '').strip()
    test_monitor_mode = request.form.get('test_monitor_mode', 'single')
    test_monitor_smtp_id = request.form.get('test_monitor_smtp_id')
    max_emails_to_send = request.form.get('max_emails_to_send')
    max_emails_to_send = safe_int(max_emails_to_send, default=None, minimum=1) if max_emails_to_send else None
    start_position = request.form.get('start_position')
    start_position = safe_int(start_position, default=None, minimum=1) if start_position else None
    end_position = request.form.get('end_position')
    end_position = safe_int(end_position, default=None, minimum=1) if end_position else None
    custom_from_name = request.form.get('custom_from_name', '').strip()
    custom_from_address = (request.form.get('custom_from_address', '') or '').strip()
    custom_return_path = (request.form.get('custom_return_path', '') or '').strip()
    if custom_from_address and '@' not in custom_from_address:
        custom_from_address = ''
    if custom_return_path and '@' not in custom_return_path:
        custom_return_path = ''
    include_sent = 1
    
    if time_period not in ['second', 'minute', 'hour']:
        time_period = 'minute'
        flash('Invalid time period. Defaulted to minute.', 'warning')
    emails_per_period = max(1, min(1000, emails_per_period))
    if float(delay_between_emails) < 0:
        delay_between_emails = 0.0
        flash('Negative delay adjusted to 0 seconds.', 'warning')
    if use_random_delay:
        if delay_min <= 0:
            delay_min = 0.1
        if delay_max <= 0:
            delay_max = 0.5
        if delay_min > delay_max:
            delay_min, delay_max = delay_max, delay_min
            flash('Random delay range corrected (min was greater than max).', 'warning')
    # Allow updating list/settings without forcing SMTP reselection.
    if smtp_config_ids:
        final_smtp_ids = [str(sid).strip() for sid in smtp_config_ids if str(sid).strip()]
    else:
        cursor.execute('SELECT smtp_config_ids FROM campaigns WHERE id = ?', (campaign_id,))
        prev = (cursor.fetchone() or [''])[0] or ''
        final_smtp_ids = [sid.strip() for sid in prev.split(',') if sid.strip()]
    
    # Update campaign
    cursor.execute('''
        UPDATE campaigns SET 
            name = ?, subject = ?, content = ?, email_list_id = ?, smtp_config_ids = ?,
            emails_per_period = ?, time_period = ?, rotation_mode = ?, delay_between_emails = ?,
            use_random_delay = ?, delay_min = ?, delay_max = ?, test_monitor_enabled = ?, test_monitor_period_seconds = ?, test_monitor_recipients = ?,
            test_monitor_mode = ?, test_monitor_smtp_id = ?, max_emails_to_send = ?, start_position = ?, end_position = ?,
            custom_from_name = ?, custom_from_address = ?, custom_return_path = ?, include_sent = ?
        WHERE id = ?
    ''', (name, subject, content, email_list_id, ','.join(final_smtp_ids),
          emails_per_period, time_period, rotation_mode, delay_between_emails,
          use_random_delay, delay_min, delay_max, test_monitor_enabled, test_monitor_period_seconds, test_monitor_recipients,
          test_monitor_mode, test_monitor_smtp_id, max_emails_to_send, start_position, end_position,
          custom_from_name, custom_from_address, custom_return_path, include_sent, campaign_id))
    
    # Update campaign-SMTP associations
    cursor.execute('DELETE FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
    for smtp_id in final_smtp_ids:
        cursor.execute('''
            INSERT INTO campaign_smtp (campaign_id, smtp_config_id)
            VALUES (?, ?)
        ''', (campaign_id, smtp_id))
    
    conn.commit()
    conn.close()
    
    flash(f'Campaign "{name}" updated successfully')
    return redirect(url_for('campaigns'))

def send_email_smtp(smtp_config, to_email, subject, content, sender_name="Email Campaign", email_list_id=None, custom_from_name=None, custom_from_address=None, custom_return_path=None):
    # log at debug level to help diagnose sending/rotation issues
    logger.debug(f"send_email_smtp called for {to_email} via {smtp_config.get('name', smtp_config.get('username'))}@{smtp_config.get('host')}:{smtp_config.get('port')}")
    personalized_subject = replace_custom_tags(subject, to_email, email_list_id)
    personalized_content = replace_custom_tags(content, to_email, email_list_id)
    msg = MIMEMultipart('alternative')
    from email.header import Header
    from email.utils import formatdate, make_msgid
    if custom_from_name:
        personalized_from_name = replace_custom_tags(custom_from_name, to_email, email_list_id)
        encoded_name = Header(personalized_from_name, 'utf-8')
        if custom_from_address:
            msg['From'] = f"{encoded_name} <{custom_from_address}>"
        else:
            msg['From'] = f"{encoded_name} <{smtp_config['username']}>"
    else:
        if custom_from_address:
            msg['From'] = f"{sender_name} <{custom_from_address}>"
        else:
            msg['From'] = f"{sender_name} <{smtp_config['username']}>"
    msg['To'] = to_email
    msg['Subject'] = personalized_subject
    msg['Date'] = formatdate(localtime=True)
    msg['Message-ID'] = make_msgid()
    from html import escape as html_escape
    import re
    is_html = ('<' in personalized_content and '>' in personalized_content)
    if is_html:
        txt = re.sub(r'<script[\s\S]*?</script>', '', personalized_content, flags=re.I)
        txt = re.sub(r'<style[\s\S]*?</style>', '', txt, flags=re.I)
        txt = re.sub(r'<br\s*/?>', '\n', txt, flags=re.I)
        txt = re.sub(r'</p\s*>', '\n', txt, flags=re.I)
        txt = re.sub(r'<[^>]+>', ' ', txt)
        txt = re.sub(r'\s+', ' ', txt).strip()
        msg.attach(MIMEText(txt, 'plain', 'utf-8'))
        msg.attach(MIMEText(personalized_content, 'html', 'utf-8'))
    else:
        msg.attach(MIMEText(personalized_content, 'plain', 'utf-8'))
        html_body = f"<html><body><pre style='white-space:pre-wrap'>{html_escape(personalized_content)}</pre></body></html>"
        msg.attach(MIMEText(html_body, 'html', 'utf-8'))
    attempts = 3
    for i in range(attempts):
        key = _smtp_key_from_config(smtp_config)
        smtp_lock = _get_smtp_lock(key)
        try:
            GLOBAL_SMTP_SEMAPHORE.acquire()
            with smtp_lock:
                server = get_smtp_connection(smtp_config)
                envelope_from = custom_return_path or custom_from_address or smtp_config['username']
                result = server.send_message(msg, from_addr=envelope_from, to_addrs=[to_email])
            if isinstance(result, dict) and len(result) > 0:
                logger.debug(f"send_email_smtp recipient refused: {result}")
                return False, f"Recipients refused: {result}"
            logger.debug("send_email_smtp email sent successfully")
            return True, "Email sent successfully"
        except smtplib.SMTPAuthenticationError as e:
            _drop_pooled_connection(key)
            return False, f"SMTP Authentication failed: {str(e)}"
        except smtplib.SMTPRecipientsRefused as e:
            return False, f"SMTP Recipients refused: {str(e)}"
        except (smtplib.SMTPConnectError, smtplib.SMTPServerDisconnected) as e:
            _drop_pooled_connection(key)
            if i < attempts - 1:
                time.sleep(1.0)
                continue
            return False, f"SMTP connection issue: {str(e)}"
        except Exception as e:
            _drop_pooled_connection(key)
            if i < attempts - 1:
                time.sleep(0.5)
                continue
            return False, f"Unexpected error: {str(e)}"
        finally:
            try:
                GLOBAL_SMTP_SEMAPHORE.release()
            except Exception:
                pass

@app.route('/start_campaign/<int:campaign_id>', methods=['POST'])
def start_campaign(campaign_id):
    """Start email campaign"""
    if campaign_id in active_campaigns:
        flash('Campaign is already running')
        return redirect(url_for('campaigns'))
    
    # Start campaign in background thread
    thread = threading.Thread(target=run_campaign, args=(campaign_id,))
    thread.daemon = True
    thread.start()
    
    flash('Campaign started successfully')
    return redirect(url_for('campaigns'))

def run_campaign(campaign_id):
    """Run email campaign in background with multiple SMTP servers"""
    conn = sqlite3.connect(DATABASE, check_same_thread=False)
    try:
        conn.execute('PRAGMA busy_timeout=5000')
    except Exception:
        pass
    cursor = conn.cursor()
    
    # Get campaign details
    cursor.execute('''
        SELECT c.id, c.name, c.subject, c.content, c.email_list_id, c.max_emails_to_send, c.start_position, c.end_position, c.custom_from_name, c.custom_from_address, c.custom_return_path
        FROM campaigns c
        WHERE c.id = ?
    ''', (campaign_id,))
    
    campaign = cursor.fetchone()
    if not campaign:
        conn.close()
        return
    
    # Get campaign speed and rotation settings
    cursor.execute('''
        SELECT emails_per_period, time_period, rotation_mode, delay_between_emails,
               COALESCE(use_random_delay, 0), COALESCE(delay_min, 0.5), COALESCE(delay_max, 2.0),
               COALESCE(test_monitor_enabled, 0), COALESCE(test_monitor_period_seconds, 0),
               COALESCE(test_monitor_recipients, ''), COALESCE(test_monitor_mode, 'single'),
               test_monitor_smtp_id
        FROM campaigns WHERE id = ?
    ''', (campaign_id,))
    campaign_settings = cursor.fetchone()
    
    if not campaign_settings:
        conn.close()
        return
    
    # pull settings from the row and coerce/correct values
    emails_per_period = campaign_settings[0] or 1
    try:
        emails_per_period = max(1, int(emails_per_period))
    except Exception:
        emails_per_period = 1
    time_period = campaign_settings[1] or 'minute'
    # Enforce single distribution method regardless of stored value
    rotation_mode = 'per_smtp'
    campaign_delay = campaign_settings[3] or 0.0
    use_random_delay = campaign_settings[4]
    delay_min = campaign_settings[5]
    delay_max = campaign_settings[6]
    test_monitor_enabled = bool(campaign_settings[7])
    test_monitor_period_seconds = int(campaign_settings[8] or 0)
    test_monitor_recipients = (campaign_settings[9] or '').strip()
    test_monitor_mode = campaign_settings[10] or 'single'
    test_monitor_smtp_id = campaign_settings[11]
    # diagnostic logging
    logger.info(f"Campaign {campaign_id} settings: emails_per_period={emails_per_period}, time_period={time_period}, rotation_mode={rotation_mode}, delay={campaign_delay}, random_delay={use_random_delay}")
    
    # Convert time period to seconds
    period_seconds = {
        'second': 1,
        'minute': 60,
        'hour': 3600
    }.get(time_period, 60)
    if period_seconds <= 0:
        period_seconds = 60
        logger.warning(f"Invalid time_period '{time_period}' for campaign {campaign_id}; defaulting to 60s")
    
    # Get SMTP configurations for this campaign
    cursor.execute('SELECT smtp_config_ids FROM campaigns WHERE id = ?', (campaign_id,))
    result = cursor.fetchone()
    
    if not result or not result[0]:
        conn.close()
        return
    
    smtp_config_ids = result[0].split(',')
    smtp_configs = []
    
    for smtp_id in smtp_config_ids:
        cursor.execute('''
            SELECT id, host, port, username, password, use_tls, use_ssl, daily_limit, name, rotation_weight
            FROM smtp_configs WHERE id = ?
        ''', (smtp_id.strip(),))
        smtp_config = cursor.fetchone()
        if smtp_config:
            # normalize numeric fields (SQLite may return None)
            sid, host, port, user, pwd_enc, tls, ssl, daily, name, weight = smtp_config
            try:
                daily = int(daily or 0)
            except Exception:
                daily = 0
            try:
                weight = int(weight or 1)
            except Exception:
                weight = 1
            pwd = decrypt_password(pwd_enc)
            smtp_configs.append((sid, host, port, user, pwd, tls, ssl, daily, name, weight))
    
    if not smtp_configs:
        conn.close()
        return
    
    # Update campaign status
    cursor.execute('UPDATE campaigns SET status = ?, started_at = ?, total_sent = 0, total_failed = 0 WHERE id = ?', 
                  ('running', datetime.now(), campaign_id))
    conn.commit()
    
    # Log campaign configuration
    print(f"\n{'#'*80}")
    print(f"🚀 STARTING CAMPAIGN: {campaign[1]}")
    print(f"   Campaign ID: {campaign_id}")
    print(f"   Emails per period: {emails_per_period}")
    print(f"   Time period: {time_period} ({period_seconds}s)")
    print(f"   Rotation mode: {rotation_mode}")
    print(f"   Delay: {campaign_delay}s{' (random: ' + str(delay_min) + '-' + str(delay_max) + 's)' if use_random_delay else ''}")
    print(f"   SMTPs: {len(smtp_configs)}")
    print(f"{'#'*80}\n")
    
    # Get all emails in the list (always include all addresses)
    cursor.execute('SELECT email FROM email_addresses WHERE list_id = ? ORDER BY id', (campaign[4],))
    all_emails = [row[0] for row in cursor.fetchall()]
    # if there are no recipients at all, bail out early
    if not all_emails:
        logger.info(f"Campaign {campaign_id} has no recipients after applying filters; marking completed")
        cursor.execute('UPDATE campaigns SET status = ?, completed_at = ?, total_sent = 0, total_failed = 0 WHERE id = ?',( 'completed', datetime.now(), campaign_id))
        conn.commit()
        conn.close()
        active_campaigns.pop(campaign_id, None)
        return
    
    # Apply email selection logic (range takes priority over max_emails_to_send)
    start_pos = campaign[6]  # start_position
    end_pos = campaign[7]    # end_position
    max_emails = campaign[5] # max_emails_to_send
    
    def _interleave_by_domain(seq):
        from collections import defaultdict, deque
        buckets = defaultdict(deque)
        for e in seq:
            d = e.split('@')[-1].lower() if '@' in e else ''
            buckets[d].append(e)
        order = sorted(buckets.items(), key=lambda kv: len(kv[1]), reverse=True)
        res = []
        while any(len(q) > 0 for _, q in order):
            for _, q in order:
                if q:
                    res.append(q.popleft())
        return res
    if start_pos is not None and end_pos is not None:
        # Use range selection (start and end position)
        start_pos = max(1, start_pos) - 1  # Convert to 0-based index, ensure >= 1
        end_pos = min(len(all_emails), end_pos)  # Ensure doesn't exceed list length
        emails = all_emails[start_pos:end_pos]
    elif max_emails and max_emails > 0:
        # Use max emails limit (first N emails)
        emails = all_emails[:max_emails]
    else:
        # Send all emails
        emails = all_emails
    emails = _interleave_by_domain(emails)
    logger.info(f"Campaign {campaign_id} will send {len(emails)} messages to {len(set(emails))} unique addresses")
    
    active_campaigns[campaign_id] = {
        'status': 'running',
        'sent': 0,
        'failed': 0,
        'total': len(emails),
        'smtp_stats': {},
        'started_at': time.time(),
        'name': campaign[1]
    }
    
    print(f"📊 Total emails to send: {len(emails)}\n")
    
    # Initialize SMTP statistics and tracking
    smtp_tracking = {}
    for smtp_config in smtp_configs:
        smtp_id = smtp_config[0]
        active_campaigns[campaign_id]['smtp_stats'][smtp_id] = {
            'sent': 0,
            'failed': 0,
            'name': smtp_config[8]
        }
        smtp_tracking[smtp_id] = {
            'emails_sent_this_period': 0,
            'last_period_reset': time.time(),
            'daily_sent': 0,
            'daily_limit': int(smtp_config[7] or 0),
            'last_daily_reset': time.localtime().tm_yday,
            'emails_sent_from_this_smtp': 0,
            'consecutive_errors': 0,  # Track consecutive errors
            'is_disabled': False,  # Flag to skip SMTP after 3 consecutive errors
            'disabled_until': None,  # When to re-enable this SMTP
            'config': smtp_config
        }
    
    # Campaign-level tracking
    campaign_tracking = {
        'emails_sent_this_period': 0,
        'last_period_reset': time.time(),
        'current_smtp_index': 0,
        'last_runtime_reload': 0.0
    }
    
    # Main sending loop - Continuous Round-Robin with ThreadPool scaling
    email_index = 0
    last_test_sent_at = time.time() if test_monitor_enabled else None
    db_lock = threading.Lock()
    
    # Use a ThreadPoolExecutor for concurrent network operations
    max_workers = getattr(config, 'SMTP_WORKERS_CAP', 256)
    
    with ThreadPoolExecutor(max_workers=max_workers) as executor:
        while email_index < len(emails):
            current_time = time.time()
            
            # 1. Status Check
            cursor.execute('SELECT status FROM campaigns WHERE id = ?', (campaign_id,))
            status_row = cursor.fetchone()
            if not status_row or status_row[0] == 'stopped':
                break
            if status_row[0] == 'paused':
                time.sleep(5)
                continue

            if current_time - (campaign_tracking.get('last_runtime_reload') or 0) >= 5.0:
                try:
                    cursor.execute('''
                        SELECT smtp_config_ids, emails_per_period, time_period, delay_between_emails,
                               COALESCE(use_random_delay, 0), COALESCE(delay_min, 0.5), COALESCE(delay_max, 2.0)
                        FROM campaigns WHERE id = ?
                    ''', (campaign_id,))
                    row = cursor.fetchone()
                    if row:
                        smtp_ids_str, epp, tp, dbe, urd, dmin, dmax = row
                        try:
                            epp = max(1, min(1000, int(epp or emails_per_period)))
                        except Exception:
                            epp = emails_per_period
                        emails_per_period = epp
                        tp = (tp or time_period)
                        if tp in ('second', 'minute', 'hour') and tp != time_period:
                            time_period = tp
                            period_seconds = {'second': 1, 'minute': 60, 'hour': 3600}.get(time_period, period_seconds)
                            campaign_tracking['emails_sent_this_period'] = 0
                            campaign_tracking['last_period_reset'] = current_time
                            for t in smtp_tracking.values():
                                t['emails_sent_this_period'] = 0
                                t['last_period_reset'] = current_time
                        campaign_delay = safe_float(dbe, default=campaign_delay, minimum=0.0)
                        use_random_delay = bool(urd)
                        delay_min = safe_float(dmin, default=delay_min, minimum=0.0)
                        delay_max = safe_float(dmax, default=delay_max, minimum=0.0)
                        if delay_min > delay_max:
                            delay_min, delay_max = delay_max, delay_min

                        desired_ids = [sid.strip() for sid in (smtp_ids_str or '').split(',') if sid.strip()]
                        desired_ids_int = []
                        for sid in desired_ids:
                            try:
                                desired_ids_int.append(int(sid))
                            except Exception:
                                pass
                        desired_set = set(desired_ids_int)
                        current_set = set(int(x) for x in smtp_tracking.keys())

                        removed = current_set - desired_set
                        added = desired_set - current_set

                        for sid in list(removed):
                            smtp_tracking.pop(sid, None)
                            try:
                                active_campaigns.get(campaign_id, {}).get('smtp_stats', {}).pop(sid, None)
                            except Exception:
                                pass

                        for sid in list(added):
                            cursor.execute('''
                                SELECT id, host, port, username, password, use_tls, use_ssl, daily_limit, name, rotation_weight
                                FROM smtp_configs WHERE id = ?
                            ''', (sid,))
                            smtp_row = cursor.fetchone()
                            if not smtp_row:
                                continue
                            sid_db, host, port, user, pwd_enc, tls, ssl, daily, name, weight = smtp_row
                            try:
                                daily = int(daily or 0)
                            except Exception:
                                daily = 0
                            try:
                                weight = int(weight or 1)
                            except Exception:
                                weight = 1
                            pwd = decrypt_password(pwd_enc)
                            smtp_tuple = (sid_db, host, port, user, pwd, tls, ssl, daily, name, weight)
                            smtp_configs.append(smtp_tuple)
                            active_campaigns[campaign_id]['smtp_stats'][sid_db] = {'sent': 0, 'failed': 0, 'name': name}
                            smtp_tracking[sid_db] = {
                                'emails_sent_this_period': 0,
                                'last_period_reset': current_time,
                                'daily_sent': 0,
                                'daily_limit': daily,
                                'last_daily_reset': time.localtime().tm_yday,
                                'emails_sent_from_this_smtp': 0,
                                'consecutive_errors': 0,
                                'is_disabled': False,
                                'disabled_until': None,
                                'config': smtp_tuple
                            }
                        if desired_set:
                            smtp_configs = [sc for sc in smtp_configs if sc and sc[0] in desired_set]
                except Exception:
                    pass
                campaign_tracking['last_runtime_reload'] = current_time

            # 2. Reset period counters
            if current_time - campaign_tracking['last_period_reset'] >= period_seconds:
                campaign_tracking['emails_sent_this_period'] = 0
                campaign_tracking['last_period_reset'] = current_time
                for tracking in smtp_tracking.values():
                    tracking['emails_sent_this_period'] = 0
                    tracking['last_period_reset'] = current_time

            # 3. Find available SMTPs
            available_smtps = []
            for sid, tracking in smtp_tracking.items():
                today = time.localtime().tm_yday
                if tracking.get('last_daily_reset') != today:
                    tracking['daily_sent'] = 0
                    tracking['last_daily_reset'] = today

                if tracking['is_disabled'] and tracking.get('disabled_until') and current_time >= tracking['disabled_until']:
                    tracking['is_disabled'] = False
                    tracking['disabled_until'] = None
                    tracking['consecutive_errors'] = 0

                period_full = tracking['emails_sent_this_period'] >= emails_per_period
                daily_full = (tracking.get('daily_limit', 0) > 0 and tracking['daily_sent'] >= tracking['daily_limit'])
                
                if not tracking['is_disabled'] and not period_full and not daily_full:
                    available_smtps.append(sid)

            # 4. If none available, wait
            if not available_smtps:
                time_since_reset = current_time - campaign_tracking['last_period_reset']
                wait_time = max(0.5, period_seconds - time_since_reset)
                time.sleep(min(wait_time, 5.0))
                continue

            # 5. Pick next SMTP (Round-Robin)
            smtp_list = list(smtp_tracking.keys())
            chosen_smtp_id = None
            for i in range(len(smtp_list)):
                idx = (campaign_tracking['current_smtp_index'] + i) % len(smtp_list)
                sid = smtp_list[idx]
                if sid in available_smtps:
                    chosen_smtp_id = sid
                    campaign_tracking['current_smtp_index'] = (idx + 1) % len(smtp_list)
                    break
            
            if chosen_smtp_id is None:
                time.sleep(1)
                continue

            # 6. Calculate pacing delay
            total_period_capacity = len(available_smtps) * emails_per_period
            base_delay = period_seconds / max(1, total_period_capacity)
            if use_random_delay:
                import random
                actual_delay = random.uniform(delay_min, delay_max)
            elif campaign_delay > 0:
                actual_delay = campaign_delay
            else:
                actual_delay = base_delay

            # 7. Prepare task parameters
            tracking = smtp_tracking[chosen_smtp_id]
            config_val = tracking['config']
            smtp_config = {
                'host': config_val[1], 'port': config_val[2],
                'username': config_val[3], 'password': config_val[4],
                'use_tls': bool(config_val[5]), 'use_ssl': bool(config_val[6])
            }
            email_str = emails[email_index]
            custom_from_name = campaign[8] if len(campaign) > 8 else None
            custom_from_address = campaign[9] if len(campaign) > 9 else None
            custom_return_path = campaign[10] if len(campaign) > 10 else None
            
            # Mark period progress immediately in scheduler thread
            tracking['emails_sent_this_period'] += 1
            campaign_tracking['emails_sent_this_period'] += 1

            # 8. Define the task worker
            def send_email_task(cfg, target_email, smtp_id_ref, tracking_ref):
                try:
                    success, message = send_email_smtp(cfg, target_email, campaign[2], campaign[3], 
                                                     email_list_id=campaign[4], custom_from_name=custom_from_name,
                                                     custom_from_address=custom_from_address, custom_return_path=custom_return_path)
                except Exception as e:
                    success, message = False, str(e)
                
                # Protect DB and shared stats with a lock
                with db_lock:
                    conn_task = sqlite3.connect(DATABASE)
                    cur_task = conn_task.cursor()
                    try:
                        campaign_state = active_campaigns.get(campaign_id)
                        if success:
                            if campaign_state:
                                campaign_state['sent'] = campaign_state.get('sent', 0) + 1
                                smtp_stats = campaign_state.get('smtp_stats', {})
                                if smtp_id_ref in smtp_stats:
                                    smtp_stats[smtp_id_ref]['sent'] = smtp_stats[smtp_id_ref].get('sent', 0) + 1
                            tracking_ref['daily_sent'] += 1
                            tracking_ref['consecutive_errors'] = 0
                            
                            cur_task.execute('UPDATE campaign_smtp SET emails_sent = emails_sent + 1 WHERE campaign_id = ? AND smtp_config_id = ?', (campaign_id, smtp_id_ref))
                            cur_task.execute('UPDATE email_addresses SET status = "sent", last_sent = ? WHERE email = ? AND list_id = ?', (datetime.now(), target_email, campaign[4]))
                            msg = (message or '')[:1000]
                            cur_task.execute('INSERT INTO campaign_recipients (campaign_id, email, status, last_sent, smtp_config_id, message) VALUES (?, ?, "sent", ?, ?, ?) ON CONFLICT(campaign_id, email) DO UPDATE SET status="sent", last_sent=excluded.last_sent, smtp_config_id=excluded.smtp_config_id, message=excluded.message', (campaign_id, target_email, datetime.now(), smtp_id_ref, msg))
                            cur_task.execute('INSERT INTO campaign_events (campaign_id, smtp_config_id, email, status, message) VALUES (?, ?, ?, "sent", ?)', (campaign_id, smtp_id_ref, target_email, msg))
                        else:
                            status_label = 'failed'
                            if message and isinstance(message, str) and message.startswith('5'):
                                status_label = 'bounced'
                                try:
                                    cur_task.execute('UPDATE email_addresses SET bounce_count = COALESCE(bounce_count,0) + 1 WHERE email = ? AND list_id = ?', (target_email, campaign[4]))
                                except Exception: pass
                            
                            if campaign_state:
                                campaign_state['failed'] = campaign_state.get('failed', 0) + 1
                                smtp_stats = campaign_state.get('smtp_stats', {})
                                if smtp_id_ref in smtp_stats:
                                    smtp_stats[smtp_id_ref]['failed'] = smtp_stats[smtp_id_ref].get('failed', 0) + 1
                            tracking_ref['consecutive_errors'] += 1
                            
                            cur_task.execute('UPDATE campaign_smtp SET emails_failed = emails_failed + 1 WHERE campaign_id = ? AND smtp_config_id = ?', (campaign_id, smtp_id_ref))
                            cur_task.execute('UPDATE email_addresses SET status = ?, last_sent = ? WHERE email = ? AND list_id = ?', (status_label, datetime.now(), target_email, campaign[4]))
                            msg = (message or '')[:1000]
                            cur_task.execute('INSERT INTO campaign_recipients (campaign_id, email, status, last_sent, smtp_config_id, message) VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT(campaign_id, email) DO UPDATE SET status=excluded.status, last_sent=excluded.last_sent, smtp_config_id=excluded.smtp_config_id, message=excluded.message', (campaign_id, target_email, status_label, datetime.now(), smtp_id_ref, msg))
                            cur_task.execute('INSERT INTO campaign_events (campaign_id, smtp_config_id, email, status, message) VALUES (?, ?, ?, ?, ?)', (campaign_id, smtp_id_ref, target_email, status_label, msg))

                            if tracking_ref['consecutive_errors'] >= 3 and not tracking_ref['is_disabled']:
                                tracking_ref['is_disabled'] = True
                                tracking_ref['disabled_until'] = time.time() + 300
                        
                        # Sync totals to DB using in-memory counters when available.
                        if campaign_state:
                            total_sent = campaign_state.get('sent', 0)
                            total_failed = campaign_state.get('failed', 0)
                        else:
                            cur_task.execute('SELECT COALESCE(SUM(emails_sent), 0), COALESCE(SUM(emails_failed), 0) FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
                            sums = cur_task.fetchone() or (0, 0)
                            total_sent = sums[0] or 0
                            total_failed = sums[1] or 0
                        cur_task.execute('UPDATE campaigns SET total_sent = ?, total_failed = ? WHERE id = ?', 
                                       (total_sent, total_failed, campaign_id))
                        conn_task.commit()
                    finally:
                        conn_task.close()

            # 9. Submit to ThreadPool
            executor.submit(send_email_task, smtp_config, email_str, chosen_smtp_id, tracking)

            # 10. Periodic test emails (in scheduler thread)
            if test_monitor_enabled and test_monitor_period_seconds > 0 and (time.time() - last_test_sent_at) >= test_monitor_period_seconds:
                recipients = [e.strip() for e in test_monitor_recipients.replace('\n', ',').split(',') if e.strip()]
                smtp_ids_to_test = []
                if test_monitor_mode == 'all':
                    smtp_ids_to_test = [sc[0] for sc in smtp_configs]
                else:
                    preferred = str(test_monitor_smtp_id) if test_monitor_smtp_id else None
                    available = [sc[0] for sc in smtp_configs]
                    chosen = preferred if preferred and preferred.isdigit() and int(preferred) in available else available[0]
                    smtp_ids_to_test = [int(chosen)]
                
                for t_sid in smtp_ids_to_test:
                    for sc in smtp_configs:
                        if sc[0] == t_sid:
                            t_cfg = {'host': sc[1], 'port': sc[2], 'username': sc[3], 'password': sc[4], 'use_tls': bool(sc[5]), 'use_ssl': bool(sc[6])}
                            for r in recipients:
                                try: executor.submit(send_email_smtp, t_cfg, r, f"[TEST] {campaign[2]}", campaign[3], email_list_id=campaign[4], custom_from_name=custom_from_name, custom_from_address=custom_from_address, custom_return_path=custom_return_path)
                                except Exception: pass
                            break
                last_test_sent_at = time.time()

            # 11. Advance and Pacing
            email_index += 1
            if actual_delay > 0:
                time.sleep(actual_delay)
        
        # 12. WAIT for all background tasks to finish before completing campaign
        logger.info(f"Campaign {campaign_id} loop finished. Waiting for {max_workers} threads to complete...")
        executor.shutdown(wait=True)
    
    # Finalize status without clobbering explicit stop/pause transitions.
    tracking = active_campaigns.get(campaign_id)
    if tracking:
        final_sent = tracking.get('sent', 0)
        final_failed = tracking.get('failed', 0)
    else:
        cursor.execute('SELECT COALESCE(SUM(emails_sent), 0), COALESCE(SUM(emails_failed), 0) FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
        sums = cursor.fetchone() or (0, 0)
        final_sent, final_failed = sums[0] or 0, sums[1] or 0

    cursor.execute('SELECT status FROM campaigns WHERE id = ?', (campaign_id,))
    status_row = cursor.fetchone()
    current_status = status_row[0] if status_row else None
    if current_status == 'running':
        cursor.execute('''
            UPDATE campaigns 
            SET status = 'completed', completed_at = ?, total_sent = ?, total_failed = ?
            WHERE id = ?
        ''', (datetime.now(), final_sent, final_failed, campaign_id))
    else:
        cursor.execute('''
            UPDATE campaigns
            SET total_sent = ?, total_failed = ?
            WHERE id = ?
        ''', (final_sent, final_failed, campaign_id))
    
    conn.commit()
    conn.close()
    
    # Remove from active campaigns
    active_campaigns.pop(campaign_id, None)

@app.route('/campaign_status/<int:campaign_id>')
def campaign_status_api(campaign_id):
    """Get campaign status via API"""
    if campaign_id in active_campaigns:
        return jsonify(active_campaigns[campaign_id])
    else:
        # Get from database
        conn = sqlite3.connect(DATABASE)
        cursor = conn.cursor()
        cursor.execute('''
            SELECT c.status, c.total_sent, c.total_failed, c.email_list_id, el.total_emails
            FROM campaigns c
            LEFT JOIN email_lists el ON c.email_list_id = el.id
            WHERE c.id = ?
        ''', (campaign_id,))
        result = cursor.fetchone()
        conn.close()
        
        if result:
            selected_total = compute_selected_total(campaign_id)
            return jsonify({
                'status': result[0],
                'sent': result[1] or 0,
                'failed': result[2] or 0,
                'total': selected_total
            })
        else:
            return jsonify({'error': 'Campaign not found'})

@app.route('/campaign_status_fragment/<int:campaign_id>')
def campaign_status_fragment(campaign_id):
    notice = request.args.get('notice')
    status = None
    sent = 0
    failed = 0
    total = 0
    email_list_id = None
    selected_smtp_ids = []
    all_smtp_options = []
    emails_per_period_cfg = None
    time_period_cfg = None
    delay_between_emails_cfg = None

    conn_meta = sqlite3.connect(DATABASE)
    cur_meta = conn_meta.cursor()
    cur_meta.execute('''
        SELECT email_list_id, smtp_config_ids,
               COALESCE(emails_per_period, 10), COALESCE(time_period, 'minute'), COALESCE(delay_between_emails, 0.0)
        FROM campaigns WHERE id = ?
    ''', (campaign_id,))
    meta = cur_meta.fetchone()
    if not meta:
        conn_meta.close()
        return render_template('_campaign_status_fragment.html', error='Campaign not found'), 404
    email_list_id = meta[0]
    smtp_ids_str = meta[1] or ''
    selected_smtp_ids = [sid.strip() for sid in smtp_ids_str.split(',') if sid.strip()]
    emails_per_period_cfg = int(meta[2] or 10)
    time_period_cfg = meta[3] or 'minute'
    delay_between_emails_cfg = float(meta[4] or 0.0)
    cur_meta.execute('SELECT id, name, username FROM smtp_configs ORDER BY created_at DESC')
    all_smtp_options = cur_meta.fetchall()
    conn_meta.close()

    if campaign_id in active_campaigns:
        data = active_campaigns.get(campaign_id) or {}
        status = data.get('status') or 'running'
        sent = int(data.get('sent', 0) or 0)
        failed = int(data.get('failed', 0) or 0)
        total = int(data.get('total', 0) or 0)
    else:
        conn = sqlite3.connect(DATABASE)
        cursor = conn.cursor()
        cursor.execute('SELECT status, total_sent, total_failed FROM campaigns WHERE id = ?', (campaign_id,))
        row = cursor.fetchone()
        conn.close()
        status = row[0] if row else None
        sent = int((row[1] if row else 0) or 0)
        failed = int((row[2] if row else 0) or 0)
        total = int(compute_selected_total(campaign_id) or 0)

    progress_percent = int(round((sent / total) * 100)) if total > 0 else 0
    success_rate = int(round((sent / max(1, (sent + failed))) * 100)) if (sent + failed) > 0 else 0
    color_map = {
        'draft': 'secondary',
        'running': 'primary',
        'paused': 'warning',
        'completed': 'success',
        'stopped': 'danger',
        'failed': 'danger'
    }
    status_color = color_map.get(status, 'secondary')
    status_label = (status or 'unknown').capitalize()
    return render_template(
        '_campaign_status_fragment.html',
        notice=notice,
        campaign_id=campaign_id,
        status=status,
        status_label=status_label,
        status_color=status_color,
        sent=sent,
        failed=failed,
        total=total,
        progress_percent=progress_percent,
        success_rate=success_rate,
        email_list_id=email_list_id,
        selected_smtp_ids=selected_smtp_ids,
        all_smtp_options=all_smtp_options,
        emails_per_period_cfg=emails_per_period_cfg,
        time_period_cfg=time_period_cfg,
        delay_between_emails_cfg=delay_between_emails_cfg
    )

@app.route('/campaigns/<int:campaign_id>/events_fragment')
def campaign_events_fragment(campaign_id):
    limit = safe_int(request.args.get('limit'), default=50, minimum=1, maximum=500)
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('''
        SELECT e.created_at, e.smtp_config_id, COALESCE(s.name, s.username, ''), e.email, e.status, e.message
        FROM campaign_events e
        LEFT JOIN smtp_configs s ON s.id = e.smtp_config_id
        WHERE e.campaign_id = ?
        ORDER BY e.id DESC
        LIMIT ?
    ''', (campaign_id, limit))
    rows = cursor.fetchall()
    conn.close()
    return render_template('_campaign_events_fragment.html', events=rows, campaign_id=campaign_id)

@app.route('/campaigns/<int:campaign_id>/live_update', methods=['POST'])
def campaign_live_update(campaign_id):
    smtp_ids = request.form.getlist('smtp_config_ids')
    smtp_ids = [str(s).strip() for s in smtp_ids if str(s).strip()]
    epp = safe_int(request.form.get('emails_per_period'), default=None, minimum=1, maximum=1000)
    tp = request.form.get('time_period') or 'minute'
    if tp not in ('second', 'minute', 'hour'):
        tp = 'minute'
    dbe = safe_float(request.form.get('delay_between_emails'), default=0.0, minimum=0.0)

    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT smtp_config_ids FROM campaigns WHERE id = ?', (campaign_id,))
    prev_ids_str = (cursor.fetchone() or [''])[0] or ''
    prev_ids = [s.strip() for s in prev_ids_str.split(',') if s.strip()]
    final_ids = smtp_ids if smtp_ids else prev_ids

    cursor.execute('''
        UPDATE campaigns
        SET smtp_config_ids = ?, emails_per_period = ?, time_period = ?, delay_between_emails = ?
        WHERE id = ?
    ''', (','.join(final_ids), epp or 10, tp, dbe, campaign_id))

    cursor.execute('SELECT smtp_config_id, emails_sent, emails_failed FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
    old = {str(r[0]): (int(r[1] or 0), int(r[2] or 0)) for r in cursor.fetchall()}
    cursor.execute('DELETE FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
    for sid in final_ids:
        sent, failed = old.get(str(sid), (0, 0))
        cursor.execute('''
            INSERT INTO campaign_smtp (campaign_id, smtp_config_id, emails_sent, emails_failed)
            VALUES (?, ?, ?, ?)
        ''', (campaign_id, sid, sent, failed))

    conn.commit()
    conn.close()

    if (request.headers.get('HX-Request') or '').lower() == 'true':
        return redirect(url_for('campaign_status_fragment', campaign_id=campaign_id, notice='Live settings updated'))
    flash('Live settings updated', 'success')
    return redirect(url_for('campaigns'))

@app.route('/campaigns/<int:campaign_id>/remove_failed_recipients', methods=['POST'])
def campaign_remove_failed_recipients(campaign_id):
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT email_list_id FROM campaigns WHERE id = ?', (campaign_id,))
    row = cursor.fetchone()
    if not row:
        conn.close()
        if (request.headers.get('HX-Request') or '').lower() == 'true':
            return render_template('_campaign_status_fragment.html', error='Campaign not found'), 404
        flash('Campaign not found', 'warning')
        return redirect(url_for('campaigns'))
    list_id = row[0]
    cursor.execute('''
        SELECT email FROM campaign_recipients
        WHERE campaign_id = ? AND status IN ('failed', 'bounced')
    ''', (campaign_id,))
    emails = [r[0] for r in cursor.fetchall() if r and r[0]]
    removed = 0
    if emails and list_id:
        for e in emails:
            cursor.execute('DELETE FROM email_addresses WHERE list_id = ? AND email = ?', (list_id, e))
            removed += cursor.rowcount or 0
    conn.commit()
    conn.close()

    if (request.headers.get('HX-Request') or '').lower() == 'true':
        return redirect(url_for('campaign_status_fragment', campaign_id=campaign_id, notice=f'Removed {removed} address(es) from list'))
    flash(f'Removed {removed} address(es) from list', 'success')
    return redirect(url_for('campaigns'))

@app.route('/realtime_stats')
def realtime_stats():
    """Aggregate real-time stats for active campaigns (rate and ETA)."""
    stats = []
    now = time.time()
    for cid, data in active_campaigns.items():
        sent = int(data.get('sent', 0))
        failed = int(data.get('failed', 0))
        total = int(data.get('total', 0))
        started_at = data.get('started_at') or now
        elapsed = max(1.0, now - started_at)
        rate_eps = sent / elapsed  # emails per second
        remaining = max(0, total - (sent + failed))
        eta_seconds = int(remaining / rate_eps) if rate_eps > 0 else None
        stats.append({
            'campaign_id': cid,
            'name': data.get('name'),
            'status': data.get('status'),
            'sent': sent,
            'failed': failed,
            'total': total,
            'rate_emails_per_sec': round(rate_eps, 3),
            'eta_seconds': eta_seconds
        })
    return jsonify({'active': stats})

@app.route('/delete_campaign/<int:campaign_id>', methods=['POST'])
def delete_campaign(campaign_id):
    """Delete campaign"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if campaign exists
    cursor.execute('SELECT name, status FROM campaigns WHERE id = ?', (campaign_id,))
    result = cursor.fetchone()
    
    if not result:
        flash('Campaign not found', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    if result[1] in ('running', 'paused'):
        flash(f'Cannot delete campaign "{result[0]}" while it is {result[1]}', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))

    # Delete campaign associations and recipient history first
    cursor.execute('DELETE FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
    cursor.execute('DELETE FROM campaign_recipients WHERE campaign_id = ?', (campaign_id,))
    
    # Delete campaign
    cursor.execute('DELETE FROM campaigns WHERE id = ?', (campaign_id,))
    conn.commit()
    conn.close()
    active_campaigns.pop(campaign_id, None)
    
    flash(f'Campaign "{result[0]}" deleted successfully')
    return redirect(url_for('campaigns'))

@app.route('/favicon.ico')
def favicon():
    svg = """
<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'>
  <rect width='32' height='32' rx='6' fill='#6366f1'/>
  <path d='M6 10l10 6 10-6v12H6z' fill='#ffffff'/>
</svg>
"""
    buf = io.BytesIO(svg.encode('utf-8'))
    return send_file(buf, mimetype='image/svg+xml')

@app.route('/clone_campaign/<int:campaign_id>', methods=['POST'])
def clone_campaign(campaign_id):
    """Clone an existing campaign into a new draft and redirect to edit."""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()

    # Fetch original campaign
    cursor.execute('''
        SELECT id, name, subject, content, email_list_id, smtp_config_ids,
               emails_per_period, time_period, rotation_mode, delay_between_emails,
               use_random_delay, delay_min, delay_max, test_monitor_enabled, test_monitor_period_seconds, test_monitor_recipients,
               test_monitor_mode, test_monitor_smtp_id, max_emails_to_send, start_position, end_position,
               custom_from_name, custom_from_address, custom_return_path
        FROM campaigns WHERE id = ?
    ''', (campaign_id,))
    original = cursor.fetchone()

    if not original:
        conn.close()
        flash('Campaign not found', 'warning')
        return redirect(url_for('campaigns'))

    # Prepare cloned name
    base_name = original[1]
    new_name = f"{base_name} (Copy)"

    # Insert cloned campaign as draft
    cursor.execute('''
        INSERT INTO campaigns (name, subject, content, email_list_id, smtp_config_ids,
                              emails_per_period, time_period, rotation_mode, delay_between_emails,
                              use_random_delay, delay_min, delay_max, test_monitor_enabled, test_monitor_period_seconds, test_monitor_recipients,
                              test_monitor_mode, test_monitor_smtp_id, max_emails_to_send, start_position, end_position,
                              custom_from_name, custom_from_address, custom_return_path, status, total_sent, total_failed, started_at, completed_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', 0, 0, NULL, NULL)
    ''', (
        new_name, original[2], original[3], original[4], original[5],
        original[6], original[7], original[8], original[9],
        original[10], original[11], original[12], original[13], original[14], original[15],
        original[16], original[17], original[18], original[19], original[20],
        original[21], original[22], original[23]
    ))

    new_campaign_id = cursor.lastrowid

    # Clone SMTP assignments
    cursor.execute('SELECT smtp_config_id FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
    smtp_rows = cursor.fetchall()
    for (smtp_id,) in smtp_rows:
        cursor.execute('''
            INSERT INTO campaign_smtp (campaign_id, smtp_config_id, emails_sent, emails_failed)
            VALUES (?, ?, 0, 0)
        ''', (new_campaign_id, smtp_id))

    conn.commit()
    conn.close()

    flash(f'Campaign "{base_name}" cloned. You can edit the new draft now.')
    return redirect(url_for('edit_campaign', campaign_id=new_campaign_id))

@app.route('/delete_multiple_campaigns', methods=['POST'])
def delete_multiple_campaigns():
    """Delete multiple campaigns"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    campaign_ids = request.form.getlist('campaign_ids')
    if not campaign_ids:
        flash('No campaigns selected for deletion', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    deleted_count = 0
    errors = []
    
    for campaign_id in campaign_ids:
        try:
            campaign_id = int(campaign_id)
            
            # Get campaign name before deletion
            cursor.execute('SELECT name, status FROM campaigns WHERE id = ?', (campaign_id,))
            result = cursor.fetchone()
            
            if result:
                if result[1] in ('running', 'paused'):
                    errors.append(f'Campaign "{result[0]}" is currently {result[1]} and cannot be deleted')
                    continue
                # Delete campaign_smtp associations first
                cursor.execute('DELETE FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
                cursor.execute('DELETE FROM campaign_recipients WHERE campaign_id = ?', (campaign_id,))
                
                # Delete campaign
                cursor.execute('DELETE FROM campaigns WHERE id = ?', (campaign_id,))
                deleted_count += 1
                active_campaigns.pop(campaign_id, None)
            else:
                errors.append(f'Campaign with ID {campaign_id} not found')
                
        except ValueError:
            errors.append(f'Invalid campaign ID: {campaign_id}')
        except Exception as e:
            errors.append(f'Error deleting campaign ID {campaign_id}: {str(e)}')
    
    conn.commit()
    conn.close()
    
    # Show results
    if deleted_count > 0:
        flash(f'Successfully deleted {deleted_count} campaign(s)', 'success')
    
    if errors:
        for error in errors[:5]:  # Show first 5 errors
            flash(error, 'warning')
        if len(errors) > 5:
            flash(f'... and {len(errors) - 5} more errors', 'warning')
    
    return redirect(url_for('campaigns'))

@app.route('/pause_campaign/<int:campaign_id>', methods=['POST'])
def pause_campaign(campaign_id):
    """Pause a running campaign"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if campaign exists and is running
    cursor.execute('SELECT name, status FROM campaigns WHERE id = ?', (campaign_id,))
    result = cursor.fetchone()
    
    if not result:
        flash('Campaign not found', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    if result[1] != 'running':
        flash(f'Campaign "{result[0]}" is not running', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    # Update totals from campaign_smtp table
    cursor.execute('SELECT SUM(emails_sent), SUM(emails_failed) FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
    totals = cursor.fetchone()
    total_sent = totals[0] if totals[0] else 0
    total_failed = totals[1] if totals[1] else 0
    
    # Update campaign status to paused with current totals
    cursor.execute('''
        UPDATE campaigns 
        SET status = ?, total_sent = ?, total_failed = ?
        WHERE id = ?
    ''', ('paused', total_sent, total_failed, campaign_id))
    conn.commit()
    conn.close()
    
    # Remove from active campaigns if it exists
    active_campaigns.pop(campaign_id, None)
    
    flash(f'Campaign "{result[0]}" paused successfully')
    return redirect(url_for('campaigns'))

@app.route('/resume_campaign/<int:campaign_id>', methods=['POST'])
def resume_campaign(campaign_id):
    """Resume a paused campaign"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if campaign exists and is paused
    cursor.execute('SELECT name, status FROM campaigns WHERE id = ?', (campaign_id,))
    result = cursor.fetchone()
    
    if not result:
        flash('Campaign not found', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    if result[1] != 'paused':
        flash(f'Campaign "{result[0]}" is not paused', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    conn.close()
    # Start campaign in background
    thread = threading.Thread(target=run_campaign, args=(campaign_id,))
    thread.daemon = True
    thread.start()
    
    flash(f'Campaign "{result[0]}" resumed successfully')
    return redirect(url_for('campaigns'))

@app.route('/stop_campaign/<int:campaign_id>', methods=['POST'])
def stop_campaign(campaign_id):
    """Stop a running or paused campaign"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if campaign exists
    cursor.execute('SELECT name, status FROM campaigns WHERE id = ?', (campaign_id,))
    result = cursor.fetchone()
    
    if not result:
        flash('Campaign not found', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    if result[1] not in ['running', 'paused']:
        flash(f'Campaign "{result[0]}" is not running or paused', 'warning')
        conn.close()
        return redirect(url_for('campaigns'))
    
    # Update totals from campaign_smtp table
    cursor.execute('SELECT SUM(emails_sent), SUM(emails_failed) FROM campaign_smtp WHERE campaign_id = ?', (campaign_id,))
    totals = cursor.fetchone()
    total_sent = totals[0] if totals[0] else 0
    total_failed = totals[1] if totals[1] else 0
    
    # Update campaign status to stopped with final totals
    cursor.execute('''
        UPDATE campaigns 
        SET status = ?, completed_at = ?, total_sent = ?, total_failed = ?
        WHERE id = ?
    ''', ('stopped', datetime.now(), total_sent, total_failed, campaign_id))
    conn.commit()
    conn.close()
    
    # Remove from active campaigns if it exists
    active_campaigns.pop(campaign_id, None)
    
    flash(f'Campaign "{result[0]}" stopped successfully')
    return redirect(url_for('campaigns'))

# Geo Locations Management
@app.route('/geo_locations')
def geo_locations():
    """Geo locations management page"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT * FROM geo_locations ORDER BY created_at DESC')
    locations = cursor.fetchall()
    conn.close()
    return render_template('geo_locations.html', locations=locations)

@app.route('/add_geo', methods=['POST'])
def add_geo():
    """Add new geo location"""
    name = request.form.get('name')
    country = request.form.get('country')
    region = request.form.get('region')
    city = request.form.get('city')
    
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    cursor.execute('''
        INSERT INTO geo_locations (name, country, region, city)
        VALUES (?, ?, ?, ?)
    ''', (name, country, region, city))
    
    conn.commit()
    conn.close()
    
    flash(f'Geo location "{name}" added successfully')
    return redirect(url_for('geo_locations'))

@app.route('/delete_geo/<int:geo_id>', methods=['POST'])
def delete_geo(geo_id):
    """Delete geo location"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if any emails are using this geo
    cursor.execute('SELECT COUNT(*) FROM email_addresses WHERE geo_id = ?', (geo_id,))
    email_count = cursor.fetchone()[0]
    
    if email_count > 0:
        flash(f'Cannot delete geo location: {email_count} emails are using it', 'warning')
        conn.close()
        return redirect(url_for('geo_locations'))
    
    cursor.execute('SELECT name FROM geo_locations WHERE id = ?', (geo_id,))
    result = cursor.fetchone()
    
    if result:
        cursor.execute('DELETE FROM geo_locations WHERE id = ?', (geo_id,))
        conn.commit()
        flash(f'Geo location "{result[0]}" deleted successfully')
    else:
        flash('Geo location not found', 'warning')
    
    conn.close()
    return redirect(url_for('geo_locations'))

# ISP Providers Management
@app.route('/isp_providers')
def isp_providers():
    """ISP providers management page"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT * FROM isp_providers ORDER BY created_at DESC')
    providers = cursor.fetchall()
    conn.close()
    return render_template('isp_providers.html', providers=providers)

@app.route('/add_isp', methods=['POST'])
def add_isp():
    """Add new ISP provider"""
    name = request.form.get('name')
    allowed_domains = request.form.get('allowed_domains', '').strip()
    
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    cursor.execute('''
        INSERT INTO isp_providers (name, allowed_domains)
        VALUES (?, ?)
    ''', (name, allowed_domains))
    
    conn.commit()
    conn.close()
    
    flash(f'ISP provider "{name}" added successfully')
    return redirect(url_for('isp_providers'))

@app.route('/delete_isp/<int:isp_id>', methods=['POST'])
def delete_isp(isp_id):
    """Delete ISP provider"""
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    
    # Check if any emails are using this ISP
    cursor.execute('SELECT COUNT(*) FROM email_addresses WHERE isp_id = ?', (isp_id,))
    email_count = cursor.fetchone()[0]
    
    if email_count > 0:
        flash(f'Cannot delete ISP provider: {email_count} emails are using it', 'warning')
        conn.close()
        return redirect(url_for('isp_providers'))
    
    cursor.execute('SELECT name FROM isp_providers WHERE id = ?', (isp_id,))
    result = cursor.fetchone()
    
    if result:
        cursor.execute('DELETE FROM isp_providers WHERE id = ?', (isp_id,))
        conn.commit()
        flash(f'ISP provider "{result[0]}" deleted successfully')
    else:
        flash('ISP provider not found', 'warning')
    
    conn.close()
    return redirect(url_for('isp_providers'))

def validate_email_domain(email, isp_id):
    """Validate email domain against ISP allowed domains"""
    if not isp_id:
        return True
    
    domain = email.split('@')[1].lower()
    
    conn = sqlite3.connect(DATABASE)
    cursor = conn.cursor()
    cursor.execute('SELECT allowed_domains FROM isp_providers WHERE id = ?', (isp_id,))
    result = cursor.fetchone()
    conn.close()
    
    if not result or not result[0]:
        return True  # No restrictions
    
    allowed_domains = [d.strip().lower() for d in result[0].split(',')]
    return domain in allowed_domains

def replace_custom_tags(content, email_address, email_list_id=None):
    """Replace custom tags in campaign content with dynamic values"""
    import random
    import string
    import datetime
    import re
    
    # Extract username and domain from email
    if '@' in email_address:
        username, domain = email_address.split('@', 1)
        isp_domain = domain.split('.')[0] if '.' in domain else domain
    else:
        username = email_address
        domain = 'unknown.com'
        isp_domain = 'unknown'
    
    # Get geo and ISP info if email_list_id provided
    geo_name = 'Unknown'
    isp_name = 'Unknown'
    if email_list_id:
        conn = sqlite3.connect(DATABASE)
        cursor = conn.cursor()
        cursor.execute('''
            SELECT el.geo_id, el.isp_id, gl.name as geo_name, ip.name as isp_name
            FROM email_lists el
            LEFT JOIN geo_locations gl ON el.geo_id = gl.id
            LEFT JOIN isp_providers ip ON el.isp_id = ip.id
            WHERE el.id = ?
        ''', (email_list_id,))
        result = cursor.fetchone()
        conn.close()
        
        if result and result[2]:
            geo_name = result[2]
        if result and result[3]:
            isp_name = result[3]
    
    # Current date and time
    now = datetime.datetime.now()
    
    # Tag replacements
    replacements = {
        # Date and time tags
        '{date}': now.strftime('%Y-%m-%d'),
        '{date_dd_mm_yyyy}': now.strftime('%d-%m-%Y'),
        '{date_mm_dd_yyyy}': now.strftime('%m-%d-%Y'),
        '{date_dd_mm_yy}': now.strftime('%d-%m-%y'),
        '{date_mm_dd_yy}': now.strftime('%m-%d-%y'),
        '{time}': now.strftime('%H:%M:%S'),
        '{time_12h}': now.strftime('%I:%M:%S %p'),
        '{datetime}': now.strftime('%Y-%m-%d %H:%M:%S'),
        '{datetime_dd_mm_yyyy}': now.strftime('%d-%m-%Y %H:%M:%S'),
        '{year}': now.strftime('%Y'),
        '{month}': now.strftime('%m'),
        '{day}': now.strftime('%d'),
        '{hour}': now.strftime('%H'),
        '{minute}': now.strftime('%M'),
        '{second}': now.strftime('%S'),
        
        # Email-related tags
        '{email}': email_address,
        '{username}': username,
        '{domain}': domain,
        '{isp}': isp_domain,
        '{username@isp}': f'{username}@{isp_domain}.tld',
        '{username@domain}': email_address,
        
        # Geo and ISP tags
        '{geo}': geo_name,
        '{geo_name}': geo_name,
        '{isp_name}': isp_name,
        '{isp_provider}': isp_name,
        
        # Random number tags
        '{random_number}': str(random.randint(1, 999999)),
        '{random_number_1_100}': str(random.randint(1, 100)),
        '{random_number_1_1000}': str(random.randint(1, 1000)),
        '{random_number_1_10000}': str(random.randint(1, 10000)),
        '{random_number_100_999}': str(random.randint(100, 999)),
        '{random_number_1000_9999}': str(random.randint(1000, 9999)),
        
        # Random letter tags
        '{random_letter}': random.choice(string.ascii_letters),
        '{random_letter_lower}': random.choice(string.ascii_lowercase),
        '{random_letter_upper}': random.choice(string.ascii_uppercase),
        
        # Random string tags
        '{random_string_5}': ''.join(random.choices(string.ascii_letters, k=5)),
        '{random_string_10}': ''.join(random.choices(string.ascii_letters, k=10)),
        '{random_string_15}': ''.join(random.choices(string.ascii_letters, k=15)),
        '{random_string_lower_5}': ''.join(random.choices(string.ascii_lowercase, k=5)),
        '{random_string_lower_10}': ''.join(random.choices(string.ascii_lowercase, k=10)),
        '{random_string_upper_5}': ''.join(random.choices(string.ascii_uppercase, k=5)),
        '{random_string_upper_10}': ''.join(random.choices(string.ascii_uppercase, k=10)),
        '{random_string_mixed_5}': ''.join(random.choices(string.ascii_letters, k=5)),
        '{random_string_mixed_10}': ''.join(random.choices(string.ascii_letters, k=10)),
        
        # Random alphanumeric tags
        '{random_alphanumeric_5}': ''.join(random.choices(string.ascii_letters + string.digits, k=5)),
        '{random_alphanumeric_10}': ''.join(random.choices(string.ascii_letters + string.digits, k=10)),
        '{random_alphanumeric_15}': ''.join(random.choices(string.ascii_letters + string.digits, k=15)),
        
        # Random hex tags
        '{random_hex_4}': ''.join(random.choices('0123456789abcdef', k=4)),
        '{random_hex_8}': ''.join(random.choices('0123456789abcdef', k=8)),
        '{random_hex_16}': ''.join(random.choices('0123456789abcdef', k=16)),
        '{random_hex_upper_4}': ''.join(random.choices('0123456789ABCDEF', k=4)),
        '{random_hex_upper_8}': ''.join(random.choices('0123456789ABCDEF', k=8)),
        '{random_hex_upper_16}': ''.join(random.choices('0123456789ABCDEF', k=16)),
        
        # Random whitespace tags
        '{random_space}': random.choice([' ', '  ', '   ', '\t', '\n']),
        '{random_spaces_1_5}': ' ' * random.randint(1, 5),
        '{random_tabs_1_3}': '\t' * random.randint(1, 3),
        '{random_newlines_1_3}': '\n' * random.randint(1, 3),
        
        # Fixed random tags (same seed for consistency)
        '{fixed_random_number}': str(random.Random(email_address).randint(1, 999999)),
        '{fixed_random_letter}': random.Random(email_address).choice(string.ascii_letters),
        '{fixed_random_string_5}': ''.join(random.Random(email_address).choices(string.ascii_letters, k=5)),
        '{fixed_random_hex_8}': ''.join(random.Random(email_address).choices('0123456789abcdef', k=8)),
    }
    
    # Replace all tags
    for tag, replacement in replacements.items():
        content = content.replace(tag, replacement)
    
    # Handle custom random number ranges {random_number_X_Y}
    def replace_random_range(match):
        start = int(match.group(1))
        end = int(match.group(2))
        return str(random.randint(start, end))
    
    content = re.sub(r'\{random_number_(\d+)_(\d+)\}', replace_random_range, content)
    
    # Handle custom random string lengths {random_string_X}
    def replace_random_string_length(match):
        length = int(match.group(1))
        return ''.join(random.choices(string.ascii_letters, k=length))
    
    content = re.sub(r'\{random_string_(\d+)\}', replace_random_string_length, content)
    
    # Handle custom random hex lengths {random_hex_X}
    def replace_random_hex_length(match):
        length = int(match.group(1))
        return ''.join(random.choices('0123456789abcdef', k=length))
    
    content = re.sub(r'\{random_hex_(\d+)\}', replace_random_hex_length, content)
    
    return content

@app.after_request
def add_no_cache_headers(response):
    try:
        response.headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0'
        response.headers['Pragma'] = 'no-cache'
        response.headers['Expires'] = '0'
    except Exception:
        pass
    return response

if __name__ == '__main__':
    security_errors = get_security_config_errors()
    if security_errors:
        raise RuntimeError(
            "Security configuration is incomplete: " + "; ".join(security_errors)
        )

    init_database()
    # clear any campaigns left in 'running' state (previous crash)
    try:
        conn = sqlite3.connect(DATABASE)
        c = conn.cursor()
        c.execute("UPDATE campaigns SET status = 'stopped' WHERE status = 'running'")
        conn.commit()
        conn.close()
    except Exception as e:
        logger.warning(f"Failed to reset running campaigns on startup: {e}")
    print("Starting Email Campaign Manager...")
    print(f"Access the application at: http://{config.HOST}:{config.PORT}")
    app.run(debug=config.DEBUG, host=config.HOST, port=config.PORT)
