import type { CSSProperties } from 'react';

export interface ArbitrageAssessment {
  strategy: string;
  status: 'passes_model_checks' | 'requires_review';
  incremental_npv_cents: number;
  nominal_end_difference_cents: number;
  cash_purchase_min_liquidity_cents: number;
  financed_min_liquidity_cents: number;
  cash_purchase_first_breach_month: number | null;
  financed_first_breach_month: number | null;
  flags: string[];
  timeline: Array<{
    month: number;
    cash_purchase_liquidity_cents: number;
    financed_invested_liquidity_cents: number;
    incremental_cash_flow_cents: number;
  }>;
}

const currency = new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' });
const euros = (cents: number) => currency.format(cents / 100);

const cell: CSSProperties = { padding: '0.65rem', borderBottom: '1px solid #d5d5d5', textAlign: 'right' };

/**
 * Read-only, provider-agnostic comparison UI. No recommendations, uploads,
 * server actions or embedded real financial data.
 */
export function ArbitrageAnalysisPanel({ result }: { result: ArbitrageAssessment }) {
  const valid = result.status === 'passes_model_checks';
  return (
    <section aria-labelledby="arbitrage-title">
      <h2 id="arbitrage-title">Confronto finanziamento vs capitale proprio</h2>
      <p role="status">
        {valid ? 'Controlli del modello superati (non è una raccomandazione)' : 'Analisi da verificare'}
      </p>
      <dl>
        <dt>VAN incrementale stimato</dt><dd>{euros(result.incremental_npv_cents)}</dd>
        <dt>Differenza nominale a fine periodo</dt><dd>{euros(result.nominal_end_difference_cents)}</dd>
        <dt>Liquidità minima con pagamento immediato</dt><dd>{euros(result.cash_purchase_min_liquidity_cents)}</dd>
        <dt>Liquidità minima con finanziamento e investimento</dt><dd>{euros(result.financed_min_liquidity_cents)}</dd>
      </dl>
      {result.flags.length > 0 && (
        <div aria-label="Verifiche necessarie">
          <h3>Condizioni da verificare</h3>
          <ul>{result.flags.map(flag => <li key={flag}>{flag.replaceAll('_', ' ')}</li>)}</ul>
        </div>
      )}
      <div style={{ overflowX: 'auto' }}>
        <table style={{ borderCollapse: 'collapse', width: '100%' }}>
          <caption>Evoluzione mensile della liquidità nei due scenari</caption>
          <thead><tr>
            <th scope="col">Mese</th>
            <th scope="col">Capitale proprio</th>
            <th scope="col">Finanziamento</th>
            <th scope="col">Flusso differenziale</th>
          </tr></thead>
          <tbody>
            {result.timeline.map(point => (
              <tr key={point.month}>
                <th scope="row">{point.month}</th>
                <td style={cell}>{euros(point.cash_purchase_liquidity_cents)}</td>
                <td style={cell}>{euros(point.financed_invested_liquidity_cents)}</td>
                <td style={cell}>{euros(point.incremental_cash_flow_cents)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p>
        Il risultato dipende da ipotesi e flussi forniti. Non rappresenta arbitraggio privo
        di rischio né una conferma di ammissibilità al finanziamento.
      </p>
    </section>
  );
}
