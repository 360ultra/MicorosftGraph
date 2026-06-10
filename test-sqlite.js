
const SQLite = require('better-sqlite3');
const path = require('path');

const sqlite = new SQLite(path.join(process.cwd(), 'database.db'));

async function test() {
  const text = 'SELECT * FROM offers WHERE (LOWER(name) LIKE $1 OR LOWER(network_offer_id) LIKE $1) LIMIT $2 OFFSET $3';
  const params = ['%27939%', 300, 0];

  let sqliteQuery = text;
  const sqliteParams = [];
  const paramMatches = [...text.matchAll(/\$(\d+)/g)];
  
  sqliteQuery = text.replace(/\$\d+/g, '?');
  for (const match of paramMatches) {
    const paramIndex = parseInt(match[1]) - 1;
    sqliteParams.push(params[paramIndex]);
  }

  console.log('Query:', sqliteQuery);
  console.log('Params:', sqliteParams);

  try {
    const stmt = sqlite.prepare(sqliteQuery);
    const rows = stmt.all(...sqliteParams);
    console.log('Success, rows found:', rows.length);
  } catch (err) {
    console.error('Error:', err.message);
  }
}

test();
