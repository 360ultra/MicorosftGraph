# Sending Speed and Rotation Analysis

## Current Implementation Issues

### 1. **Sequential Mode Problem: Only 1 Email Per SMTP Per Batch**

**Current Behavior:**
- `get_all_available_smtps_sequential()` finds all SMTPs where `emails_sent_this_period < emails_per_period`
- Main loop sends **ONLY 1 email from each available SMTP** per iteration
- Example: 10 SMTPs, 10 emails/minute each
  - Batch 1: All 10 SMTPs send 1 email → 10 emails total
  - Batch 2: All 10 SMTPs send 1 email → 10 emails total
  - ... (repeats until each SMTP has sent 10 emails)
  - Then waits for period reset

**Problem:**
- The speed depends on how fast each batch completes
- If each email takes 0.5 seconds: 10 emails concurrently = 0.5s per batch
- In 60 seconds: ~120 batches = ~1,200 emails (too fast, ignores rate limit!)
- The `emails_per_period` constraint is NOT properly enforced per period

### 2. **Period Reset Logic Issue** ✅ FIXED

The period resets when `current_time - last_period_reset >= period_seconds`, but:
- ~~There's no mechanism to WAIT if we've already sent the allowed amount in the current period~~
- **FIXED:** Now calculates time until reset and waits appropriately
- ~~The code just loops continuously, sending as fast as possible until SMTPs hit their limit~~
- **FIXED:** Now adds calculated delay between batches

### 3. **Expected vs Actual Behavior**

**User Expectation (10 emails/minute, 10 SMTPs):**
- Each SMTP sends 10 emails per minute
- Total: 10 SMTPs × 10 emails = 100 emails per minute
- Rate: ~1.67 emails/second

**Actual Behavior Before Fix:**
- Sends as fast as possible in batches until limit reached
- No proper rate limiting per period
- Speed depends on SMTP connection speed, not configured rate

**Actual Behavior After Fix:**
- Calculates `batch_delay = period_seconds / emails_per_period`
- Example: 10 emails/min, period=60s → delay = 60/10 = 6 seconds between batches
- With 10 SMTPs: Sends 10 emails, waits 6s, sends 10 more, waits 6s...
- In 60 seconds: 10 batches × 10 emails = 100 emails ✓

## The Fix Implemented

### Sequential Mode Now:
1. **Calculates proper delay:** `batch_delay = period_seconds / emails_per_period`
2. **Sends 1 email from each available SMTP concurrently per batch**
3. **Waits `batch_delay` seconds after each batch** to maintain rate
4. **Waits for period reset** when all SMTPs hit their limit

### Example Calculation:
- **Config:** 10 emails/minute, 10 SMTPs, period = 60 seconds
- **Batch delay:** 60 / 10 = 6 seconds
- **Batch size:** 10 emails (1 from each SMTP)
- **Batches per period:** 10 batches
- **Total emails per period:** 10 batches × 10 emails = 100 emails
- **Rate:** 100 emails / 60 seconds = 1.67 emails/second ✓

### Example with 656 SMTPs:
- **Config:** 20 emails/minute, 656 SMTPs, period = 60 seconds  
- **Batch delay:** 60 / 20 = 3 seconds
- **Batch size:** Up to 656 emails (1 from each SMTP)
- **Batches per period:** 20 batches
- **Total emails per period:** 20 batches × 656 emails = 13,120 emails
- **Rate:** 13,120 emails / 60 seconds = ~218 emails/second ✓

## Current Code Flow (After Fix)

1. Loop starts → `email_index = 0`
2. Calculate `batch_delay = period_seconds / emails_per_period`
3. Get all available SMTPs (those with `emails_sent_this_period < emails_per_period`)
4. If no SMTPs available: Wait for period reset, then continue
5. Send 1 email from each SMTP concurrently (ThreadPoolExecutor)
6. Update `emails_sent_this_period` for each SMTP
7. Commit database
8. **Wait `batch_delay` seconds** (rate limiting)
9. Continue loop
10. Repeat until all emails sent

## Potential Improvements

1. **Time-based scheduling:** Instead of fixed delay, calculate exact time for next batch
2. **Adjust for send time:** Account for actual time taken to send emails in delay calculation
3. **Better period reset handling:** More accurate tracking of period boundaries
