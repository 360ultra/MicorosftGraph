import crypto from 'crypto';

const ALGORITHM = 'aes-256-cbc';
const SECRET_KEY = (process.env.SERVICE_ACCOUNT_ENCRYPTION_KEY || 'default-secret-key-32-chars-long-!!!').slice(0, 32).padEnd(32, '0'); // Must be 32 chars

export interface EncryptedData {
  encryptedData: string;
  iv: string;
}

export const EncryptionUtils = {
  encrypt: (text: string): EncryptedData => {
    const iv = crypto.randomBytes(16);
    const cipher = crypto.createCipheriv(ALGORITHM, Buffer.from(SECRET_KEY), iv);
    let encrypted = cipher.update(text);
    encrypted = Buffer.concat([encrypted, cipher.final()]);
    return {
      encryptedData: encrypted.toString('hex'),
      iv: iv.toString('hex')
    };
  },

  decrypt: (encryptedData: string, iv: string): string => {
    const decipher = crypto.createDecipheriv(ALGORITHM, Buffer.from(SECRET_KEY), Buffer.from(iv, 'hex'));
    let decrypted = decipher.update(Buffer.from(encryptedData, 'hex'));
    decrypted = Buffer.concat([decrypted, decipher.final()]);
    return decrypted.toString();
  }
};
