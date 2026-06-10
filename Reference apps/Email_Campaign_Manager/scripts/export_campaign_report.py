import os
import sys
import json
import sqlite3

# allow importing config from parent workspace
sys.path.append(os.path.abspath(os.path.join(os.path.dirname(__file__), '..')))
import config

def main():
    camp_id = int(sys.argv[1]) if len(sys.argv) > 1 else 0
    dbpath = getattr(config, 'DATABASE_PATH', 'email_campaigns.db')
    conn = sqlite3.connect(dbpath)
    c = conn.cursor()
    try:
        c.execute('SELECT id,name,subject,email_list_id,smtp_config_ids,status,total_sent,total_failed FROM campaigns WHERE id=?', (camp_id,))
        row = c.fetchone()
    except sqlite3.OperationalError as e:
        print(json.dumps({'error': 'database error', 'message': str(e)}))
        return
    if not row:
        print(json.dumps({'error': 'campaign not found', 'id': camp_id}))
        return
    out_dir = os.path.join('reports')
    os.makedirs(out_dir, exist_ok=True)
    summary = {
        'campaign': {
            'id': row[0],
            'name': row[1],
            'subject': row[2],
            'email_list_id': row[3],
            'status': row[5],
            'sent': row[6] or 0,
            'failed': row[7] or 0,
            'total': (row[6] or 0) + (row[7] or 0)
        }
    }
    c.execute('SELECT s.id,s.username,COALESCE(cs.emails_sent,0),COALESCE(cs.emails_failed,0) FROM smtp_configs s LEFT JOIN campaign_smtp cs ON cs.smtp_config_id=s.id AND cs.campaign_id=? WHERE cs.campaign_id=?', (camp_id, camp_id))
    smtp_rows = c.fetchall()
    smtp_path = os.path.join(out_dir, f'campaign_{camp_id}_smtp.csv')
    with open(smtp_path, 'w', encoding='utf-8') as f:
        f.write('smtp_id,username,sent,failed\n')
        for sid, user, es, ef in smtp_rows:
            f.write(f'{sid},{str(user).replace("\n", " ")},{int(es)},{int(ef)}\n')
    c.execute('SELECT email,status FROM campaign_recipients WHERE campaign_id=?', (camp_id,))
    doms = {}
    for email, status in c.fetchall():
        email = email or ''
        at = email.rfind('@')
        dom = email[at+1:].lower() if at != -1 else ''
        if not dom:
            continue
        if dom not in doms:
            doms[dom] = {'sent': 0, 'failed': 0}
        if status == 'sent':
            doms[dom]['sent'] += 1
        elif status == 'failed':
            doms[dom]['failed'] += 1
    dom_path = os.path.join(out_dir, f'campaign_{camp_id}_domains.csv')
    with open(dom_path, 'w', encoding='utf-8') as f:
        f.write('domain,sent,failed,total\n')
        for d, v in sorted(doms.items(), key=lambda x: (x[1]['sent'] + x[1]['failed']), reverse=True):
            total = (v['sent'] + v['failed'])
            f.write(f'{d},{v['sent']},{v['failed']},{total}\n')
    summary_path = os.path.join(out_dir, f'campaign_{camp_id}_summary.json')
    with open(summary_path, 'w', encoding='utf-8') as f:
        json.dump(summary, f, ensure_ascii=False, indent=2)
    print(json.dumps({'ok': True, 'campaign_id': camp_id, 'files': [smtp_path, dom_path, summary_path]}))

if __name__ == '__main__':
    main()
