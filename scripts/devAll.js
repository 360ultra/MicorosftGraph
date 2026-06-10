const { spawn } = require('child_process');

function run(command, args, name) {
  const child = spawn(command, args, { stdio: 'inherit', shell: true });
  child.on('exit', (code) => {
    if (code && code !== 0) {
      process.exitCode = code;
    }
  });
  child.on('error', (err) => {
    console.error(`[${name}]`, err);
    process.exitCode = 1;
  });
  return child;
}

const api = run('npm', ['run', 'dev'], 'api');
const ui = run('npm', ['run', 'dev:ui'], 'ui');

function shutdown() {
  if (api && !api.killed) api.kill();
  if (ui && !ui.killed) ui.kill();
}

process.on('SIGINT', () => {
  shutdown();
  process.exit(0);
});
process.on('SIGTERM', () => {
  shutdown();
  process.exit(0);
});

