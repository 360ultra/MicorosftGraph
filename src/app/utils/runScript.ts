import { spawn } from 'child_process';

// Helper to run scripts and stream logs
export const runScript = (scriptPath: string, args: string[] = []) => {
  return new Promise((resolve, reject) => {
    const process = spawn('npx', ['ts-node', scriptPath, ...args]);
    let output = '';

    process.stdout.on('data', (data) => {
      output += data.toString();
    });

    process.stderr.on('data', (data) => {
      output += data.toString();
    });

    process.on('close', (code) => {
      if (code === 0) {
        resolve(output);
      } else {
        reject(new Error(`Script exited with code ${code}\n${output}`));
      }
    });
  });
};
