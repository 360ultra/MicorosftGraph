
import { initDb, query } from '../services/database';

async function main() {
  await initDb();
  console.log('--- Checking DB Content ---');
  
  const accounts = await query('SELECT * FROM google_accounts');
  console.log(`Found ${accounts.rowCount} accounts:`);
  console.table(accounts.rows);

  const projects = await query('SELECT * FROM projects');
  console.log(`Found ${projects.rowCount} projects:`);
  console.table(projects.rows);
}

main().catch(console.error);
