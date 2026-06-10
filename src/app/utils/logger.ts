import winston from 'winston';
import path from 'path';

const maskEmail = (email?: string) => {
  if (!email) return email;
  const [user, domain] = email.split('@');
  if (!domain) return email;
  const maskedUser = user.length > 4 ? user.substring(0, 4) + '****' : user + '****';
  return `${maskedUser}@${domain}`;
};

const logFormat = winston.format.printf(({ level, message, timestamp, ...metadata }) => {
  // Mask sensitive data in metadata
  if (metadata.email && typeof metadata.email === 'string') {
    metadata.email = maskEmail(metadata.email);
  }

  let msg = `${timestamp} [${level}] ${message}`;
  if (Object.keys(metadata).length > 0) {
    msg += ` ${JSON.stringify(metadata)}`;
  }
  return msg;
});

export const logger = winston.createLogger({
  level: 'info',
  format: winston.format.combine(
    winston.format.timestamp({ format: 'YYYY-MM-DD HH:mm:ss' }),
    winston.format.metadata({ fillExcept: ['message', 'level', 'timestamp'] }),
    logFormat
  ),
  transports: [
    new winston.transports.Console({
      format: winston.format.combine(
        winston.format.colorize(),
        logFormat
      )
    }),
    new winston.transports.File({ 
      filename: path.join(process.cwd(), 'logs', 'error.log'), 
      level: 'error',
      maxsize: 10 * 1024 * 1024, // 10MB
      maxFiles: 5
    }),
    new winston.transports.File({ 
      filename: path.join(process.cwd(), 'logs', 'combined.log'),
      maxsize: 10 * 1024 * 1024, // 10MB
      maxFiles: 5
    })
  ]
});

// Create a child logger for specific operations
export const createOperationLogger = (operation: string, projectId?: string, email?: string) => {
  return logger.child({ operation, projectId, email: email ? maskEmail(email) : undefined });
};
