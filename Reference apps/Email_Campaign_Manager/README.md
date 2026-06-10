# Email Campaign Manager

A comprehensive email marketing application built with Flask that allows you to manage email lists, SMTP configurations, and run email campaigns with advanced features.

## Features

### 📧 Email Management
- Upload and manage email lists with CSV import
- View email list statistics and details
- Support for large email lists with efficient database storage

### 🚀 Campaign Management
- Create, edit, and manage email campaigns
- Draft campaigns for testing before sending
- Real-time campaign progress tracking
- Campaign status monitoring (draft, running, completed, paused, stopped)

### 📊 SMTP Configuration
- Multiple SMTP server configurations
- Support for TLS/SSL connections
- SMTP server testing and validation
- Rotation between multiple SMTP servers

### 🎯 Advanced Features
- Custom tag replacement system:
  - `{username}` - Extract username from email
  - `{date}` - Current date in various formats
- Bounce handling: addresses rejected by SMTP (5xx codes) are marked as "bounced" and a per-address bounce count is tracked
  - `{random_number}` - Random numbers (1-1000)
  - `{random_letter}` - Random letters
  - `{geo}` - Geographic information
  - `{isp}` - ISP provider information
- Partial email sending (specify ranges like "send emails 2000 to 5000")
- Custom "From" name support
- Test email functionality with detailed logging

### 🌍 Geographic & ISP Management
- Manage geographic locations for targeting
- ISP provider management
- Location-based email filtering

## Installation

1. **Install Python Dependencies:**
   ```bash
   pip install -r requirements.txt
   ```

2. **Run the Application:**
   ```bash
   python app.py
   ```
   
   Or use the batch file:
```bash
   run_app.bat
```

3. **Access the Application:**
   Open your browser and go to `http://localhost:5000`

## Quick Start

1. **Upload Email Lists:**
- Go to "Email Lists" section
   - Upload CSV files with email addresses
   - View statistics and manage your lists

2. **Configure SMTP Servers:**
- Go to "SMTP Configs" section
   - Add your SMTP server details
   - Test the configuration

3. **Create a Campaign:**
- Go to "Campaigns" section
   - Fill in campaign details
   - Use custom tags in your content
   - Test your campaign before sending
   - Deploy when ready

## File Structure

```
Email_Campaign_Manager/
├── app.py                 # Main Flask application
├── requirements.txt       # Python dependencies
├── README.md             # This file
├── run_app.bat           # Windows batch file to run the app
├── sample_smtp_configs.txt # Sample SMTP configuration format
├── templates/            # HTML templates
│   ├── base.html
│   ├── index.html
│   ├── campaigns.html
│   ├── edit_campaign.html
│   ├── smtp_configs.html
│   ├── edit_smtp.html
│   ├── email_lists.html
│   ├── geo_locations.html
│   ├── isp_providers.html
│   └── view_emails.html
└── static/               # Static assets
    ├── css/
    │   └── style.css
    └── js/
        └── app.js
```

## Custom Tags

Use these tags in your email content and campaigns:

- `{username}` - Username part of email address
- `{date}` - Current date (YYYY-MM-DD format)
- `{random_number}` - Random number between 1-1000
- `{random_letter}` - Random letter (a-z)
- `{random_letter_upper}` - Random uppercase letter (A-Z)
- `{random_mixed}` - Random mix of letters and numbers
- `{random_hex}` - Random hexadecimal string
- `{geo}` - Geographic information
- `{isp}` - ISP provider information

## Database

The application uses SQLite database (`email_campaigns.db`) which will be created automatically on first run.

## Requirements

- Python 3.7+
- Flask
- SQLite3
- See `requirements.txt` for complete dependency list

## Security

- Admin login protected by username/password stored as a bcrypt hash.
  You must configure `ADMIN_USERNAME` and `ADMIN_PASSWORD_HASH` (bcrypt)
  via environment variables.
- `SECRET_KEY` is required and must be configured via environment variable.
- CSRF protection enabled on all forms (can be disabled via `app.config['WTF_CSRF_ENABLED']` in tests).
- SMTP passwords are encrypted in the database using a Fernet key held in the
  `ENCRYPTION_KEY` environment variable. If the key is not set existing passwords
  are stored in plain text (a warning is logged on startup).

## Testing & Continuous Integration

A lightweight test suite (pytest) covers core utility functions and authentication
behaviour. Run the tests with:

```bash
python -m pytest
```

A GitHub Actions workflow (`.github/workflows/ci.yml`) is included and will
install dependencies and run the test suite on every push or pull request.

## License

This project is for educational and personal use.

## Support

For issues or questions, please check the application logs and ensure all dependencies are properly installed.
