import { API_BASE_URL } from "./api/config";
import { ITALIAN_BANKS } from "../features/transactions/application/bankProfiles";
import { BankProfile } from "../features/transactions/domain/types";
import { ITALIAN_TAX_BRACKETS } from "../features/tax/domain/types";

/**
 * Enriches the app's bundled reference data (bank CSV profiles, tax brackets)
 * with fresher copies from the backend, when one is reachable.
 *
 * VaultFlow works fully offline by design: the arrays below always start
 * populated with sensible defaults, and this module only ever extends or
 * overwrites entries in place — it never blocks rendering and silently
 * no-ops if there's no backend configured or no network.
 *
 * Backed by App\Http\Controllers\Api\V1\ReferenceDataController on
 * vaultflow_backend (routes/api/v1/reference.php).
 */
export async function syncBankProfiles(): Promise<void> {
  try {
    const res = await fetch(`${API_BASE_URL}/reference/bank-profiles`);
    if (!res.ok) return;

    const body = await res.json();
    const profiles: BankProfile[] = body?.data ?? body;
    if (!Array.isArray(profiles)) return;

    profiles.forEach((profile) => {
      const index = ITALIAN_BANKS.findIndex((b) => b.id === profile.id);
      if (index >= 0) {
        ITALIAN_BANKS[index] = profile;
      } else {
        ITALIAN_BANKS.push(profile);
      }
    });
  } catch {
    // Offline or backend unreachable: keep the bundled defaults.
  }
}

export async function syncTaxBrackets(): Promise<void> {
  try {
    const res = await fetch(`${API_BASE_URL}/reference/tax-brackets?country=IT`);
    if (!res.ok) return;

    const body = await res.json();
    const brackets = body?.data ?? body;
    if (Array.isArray(brackets) && brackets.length > 0) {
      ITALIAN_TAX_BRACKETS.splice(0, ITALIAN_TAX_BRACKETS.length, ...brackets);
    }
  } catch {
    // Offline or backend unreachable: keep the bundled defaults.
  }
}

export function syncReferenceData(): void {
  void syncBankProfiles();
  void syncTaxBrackets();
}
