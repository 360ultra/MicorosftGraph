import 'dotenv/config';
import { startServer } from './app/server';

async function main() {
  console.log('🚀 Starting Control API...');

  // Start the web dashboard API server
  await startServer();
  
  // Keep process alive
  setInterval(() => {}, 1000 * 60 * 60);
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
