import 'dotenv/config';
import { initDb } from './app/services/database';
import { startPasswordCampaignWorker } from './app/services/passwordCampaignQueue';

async function main() {
  console.log('🚀 Starting Email Campaign Worker...');
  
  await initDb();

  if (process.env.REDIS_URL) {
    startPasswordCampaignWorker();
  }
}

main().catch((err) => {
  console.error('Failed to start worker:', err);
  process.exit(1);
});
