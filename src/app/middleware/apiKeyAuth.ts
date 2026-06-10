import { Request, Response, NextFunction } from 'express';

const API_KEY = process.env.API_KEY || 'default-dev-key';

export const getApiKey = () => API_KEY;

export const apiKeyAuth = (req: Request, res: Response, next: NextFunction) => {
  console.log(`[API AUTH] ${req.method} ${req.url}`);
  // Allow preflight OPTIONS requests
  if (req.method === 'OPTIONS') {
    return next();
  }

  const headerKey = req.headers['x-api-key'];
  const queryKey = typeof (req.query as any)?.key === 'string' ? (req.query as any).key : '';
  const providedKey = String(Array.isArray(headerKey) ? headerKey[0] : headerKey || queryKey || '').trim();

  if (!providedKey || providedKey !== API_KEY) {
    return res.status(401).json({ error: 'Unauthorized: Invalid API Key' });
  }

  next();
};
