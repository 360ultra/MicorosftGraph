const Database = require('better-sqlite3');
const db = new Database('database.db');
const r = db.prepare('SELECT id,name,api_driver,api_url,affiliate_id,api_key FROM networks WHERE id=?').get('net-1773800267326');
console.log(JSON.stringify(r, null, 2));
db.close();
