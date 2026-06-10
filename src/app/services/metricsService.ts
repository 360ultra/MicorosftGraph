import { Registry, Counter, Gauge, Histogram } from 'prom-client';

const register = new Registry();

// 1. Emails Sent Counter
export const emailsSentTotal = new Counter({
  name: 'graph_emails_sent_total',
  help: 'Total number of emails sent',
  labelNames: ['status'],
  registers: [register]
});

// 2. Account Status Gauge
export const accountHealthStatus = new Gauge({
  name: 'graph_account_health_status',
  help: 'Account health status (1=active, 0=cooldown, -1=disabled, -2=error)',
  labelNames: ['account_id'],
  registers: [register]
});

// 3. Queue Length Gauge
export const queueLength = new Gauge({
  name: 'graph_queue_length',
  help: 'Current number of jobs in the queue',
  labelNames: ['queue_name'],
  registers: [register]
});

// 4. Emails Per Minute
export const emailsPerMinute = new Gauge({
  name: 'graph_emails_per_minute',
  help: 'Number of emails sent per minute',
  registers: [register]
});

// 5. Account Usage Distribution
export const accountUsageDistribution = new Gauge({
  name: 'graph_account_usage_distribution',
  help: 'Usage count per account',
  labelNames: ['account_id'],
  registers: [register]
});

// 6. Error Rate Counter
export const accountErrorsTotal = new Counter({
  name: 'graph_account_errors_total',
  help: 'Total number of account errors',
  labelNames: ['account_id', 'error_type'],
  registers: [register]
});

// 7. Send Duration Histogram
export const sendDuration = new Histogram({
  name: 'graph_send_duration_seconds',
  help: 'Duration of email sends in seconds',
  labelNames: ['type'],
  registers: [register]
});

// 8. Campaign Metrics
export const campaignResults = new Counter({
  name: 'graph_campaign_results_total',
  help: 'Results of campaign operations',
  labelNames: ['campaign_id', 'status'],
  registers: [register]
});

// 9. Mode Throughput
export const modeThroughput = new Counter({
  name: 'graph_mode_throughput_total',
  help: 'Number of operations processed per execution mode',
  labelNames: ['mode'],
  registers: [register]
});

export const MetricsService = {
  getMetrics: async () => {
    return register.metrics();
  },
  getContentType: () => register.contentType
};
