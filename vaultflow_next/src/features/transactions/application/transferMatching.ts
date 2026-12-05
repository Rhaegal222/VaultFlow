/**
 * Client-side internal-transfer detection.
 *
 * Mirrors the backend's TransactionTransferMatchingService (see
 * vaultflow_backend/app/Services/Transactions/TransactionTransferMatchingService.php):
 * given a batch of newly-imported transactions and the transactions already
 * present across the user's other accounts, find pairs where one account
 * shows an outflow and another shows an inflow of the same amount within a
 * small date window, so they can be reclassified as TRANSFER instead of
 * INCOME/EXPENSE — this is what keeps money moved between the user's own
 * accounts from being double-counted in income/expense totals (Transactions
 * page stats only sum `type === "INCOME"` / `"EXPENSE"`, so TRANSFER-typed
 * rows are already excluded automatically once tagged).
 *
 * This only reclassifies the newly-imported side of a match. The
 * already-existing counterpart transaction (typically imported earlier from
 * a different account) is left as-is: the app has no transaction-update API
 * today, only append (`dispatchTransactions`), so retroactively flipping an
 * existing row's type is out of scope here.
 */

import { Transaction } from "../domain/types";

export interface TransferMatch {
  /** id of the newly-imported transaction that was matched */
  transactionId: string;
  /** id of the existing transaction it was matched against */
  matchedTransactionId: string;
  /** asset the matched existing transaction belongs to */
  matchedAssetId: string;
  /** how many days apart the two transactions are (0 = same day) */
  daysApart: number;
}

const DEFAULT_WINDOW_DAYS = 3;
const AMOUNT_EPSILON = 0.01;

const dayDiff = (a: string, b: string): number =>
  Math.abs(new Date(a).getTime() - new Date(b).getTime()) / 86_400_000;

/**
 * Find internal-transfer candidates for a freshly-imported batch of
 * transactions against everything already in the system.
 */
export const detectTransferMatches = (
  newTransactions: Transaction[],
  existingTransactions: Transaction[],
  windowDays: number = DEFAULT_WINDOW_DAYS
): TransferMatch[] => {
  const matches: TransferMatch[] = [];
  const usedExistingIds = new Set<string>();

  for (const tx of newTransactions) {
    if (tx.type !== "INCOME" && tx.type !== "EXPENSE") continue;

    const txAssetId = tx.fromAssetId ?? tx.toAssetId;
    if (!txAssetId) continue;

    const oppositeType = tx.type === "INCOME" ? "EXPENSE" : "INCOME";

    let best: Transaction | undefined;
    let bestDiff = Infinity;

    for (const candidate of existingTransactions) {
      if (usedExistingIds.has(candidate.id)) continue;
      if (candidate.type !== oppositeType) continue;

      const candidateAssetId = candidate.fromAssetId ?? candidate.toAssetId;
      // Must be a different account — a transfer only exists between two
      // distinct accounts belonging to the same user.
      if (!candidateAssetId || candidateAssetId === txAssetId) continue;

      if (Math.abs(candidate.amount - tx.amount) > AMOUNT_EPSILON) continue;

      const diff = dayDiff(candidate.date, tx.date);
      if (diff > windowDays) continue;

      if (diff < bestDiff) {
        bestDiff = diff;
        best = candidate;
      }
    }

    if (best) {
      const matchedAssetId = best.fromAssetId ?? best.toAssetId ?? "";
      usedExistingIds.add(best.id);
      matches.push({
        transactionId: tx.id,
        matchedTransactionId: best.id,
        matchedAssetId,
        daysApart: Math.round(bestDiff),
      });
    }
  }

  return matches;
};

/**
 * Apply detected matches to a batch of transactions: reclassifies matched
 * rows as TRANSFER and fills in both legs (fromAssetId/toAssetId) so the
 * pair reads as a single movement between the two accounts, exactly like a
 * manually-entered transfer already does in this app.
 */
export const applyTransferMatches = (
  transactions: Transaction[],
  matches: TransferMatch[]
): Transaction[] => {
  const matchByTxId = new Map(matches.map((m) => [m.transactionId, m]));

  return transactions.map((tx) => {
    const match = matchByTxId.get(tx.id);
    if (!match) return tx;

    const wasExpense = tx.type === "EXPENSE";
    return {
      ...tx,
      type: "TRANSFER" as const,
      fromAssetId: wasExpense ? tx.fromAssetId : match.matchedAssetId,
      toAssetId: wasExpense ? match.matchedAssetId : tx.toAssetId,
    };
  });
};
