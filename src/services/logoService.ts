// Logo Service - Auto-detect bank/institution logos based on asset name
// Uses public CDN logos where available, falls back to null for icon-based fallback

export interface LogoMatch {
  url: string;
  name: string;
}

// Bank/Institution logo mappings
// Using clearbit logo API for public company logos
const LOGO_MAPPINGS: { keywords: string[]; domain: string; name: string }[] = [
  // Italian Banks
  { keywords: ["unicredit"], domain: "unicredit.it", name: "UniCredit" },
  {
    keywords: ["intesa", "sanpaolo"],
    domain: "intesasanpaolo.com",
    name: "Intesa Sanpaolo",
  },
  { keywords: ["bper"], domain: "bper.it", name: "BPER Banca" },
  { keywords: ["bnl", "paribas"], domain: "bnl.it", name: "BNL" },
  {
    keywords: ["mediolanum"],
    domain: "bancamediolanum.it",
    name: "Banca Mediolanum",
  },
  { keywords: ["fineco"], domain: "finecobank.com", name: "Fineco" },
  { keywords: ["credem"], domain: "credem.it", name: "Credem" },
  {
    keywords: ["monte paschi", "mps"],
    domain: "mps.it",
    name: "Monte dei Paschi",
  },
  { keywords: ["banco bpm", "bpm"], domain: "bancobpm.it", name: "Banco BPM" },
  {
    keywords: ["poste", "postepay"],
    domain: "poste.it",
    name: "Poste Italiane",
  },

  // Digital Banks
  { keywords: ["n26"], domain: "n26.com", name: "N26" },
  { keywords: ["revolut"], domain: "revolut.com", name: "Revolut" },
  { keywords: ["wise", "transferwise"], domain: "wise.com", name: "Wise" },
  { keywords: ["paypal"], domain: "paypal.com", name: "PayPal" },
  { keywords: ["hype"], domain: "hype.it", name: "HYPE" },
  { keywords: ["buddybank"], domain: "buddybank.com", name: "Buddybank" },
  { keywords: ["illimity"], domain: "illimitybank.com", name: "Illimity" },
  { keywords: ["widiba"], domain: "widiba.it", name: "Widiba" },
  { keywords: ["chebanca"], domain: "chebanca.it", name: "CheBanca!" },

  // International Banks
  { keywords: ["deutsche bank"], domain: "db.com", name: "Deutsche Bank" },
  { keywords: ["hsbc"], domain: "hsbc.com", name: "HSBC" },
  { keywords: ["barclays"], domain: "barclays.co.uk", name: "Barclays" },
  { keywords: ["santander"], domain: "santander.com", name: "Santander" },
  { keywords: ["ubs"], domain: "ubs.com", name: "UBS" },
  {
    keywords: ["credit suisse"],
    domain: "credit-suisse.com",
    name: "Credit Suisse",
  },
  { keywords: ["ing"], domain: "ing.com", name: "ING" },

  // Investment Platforms
  { keywords: ["degiro"], domain: "degiro.com", name: "DEGIRO" },
  {
    keywords: ["trade republic"],
    domain: "traderepublic.com",
    name: "Trade Republic",
  },
  { keywords: ["etoro"], domain: "etoro.com", name: "eToro" },
  {
    keywords: ["scalable"],
    domain: "scalable.capital",
    name: "Scalable Capital",
  },
  { keywords: ["moneyfarm"], domain: "moneyfarm.com", name: "Moneyfarm" },

  // Crypto
  { keywords: ["coinbase"], domain: "coinbase.com", name: "Coinbase" },
  { keywords: ["binance"], domain: "binance.com", name: "Binance" },
  { keywords: ["kraken"], domain: "kraken.com", name: "Kraken" },
  { keywords: ["crypto.com"], domain: "crypto.com", name: "Crypto.com" },

  // Cards
  {
    keywords: ["amex", "american express"],
    domain: "americanexpress.com",
    name: "American Express",
  },
  { keywords: ["visa"], domain: "visa.com", name: "Visa" },
  { keywords: ["mastercard"], domain: "mastercard.com", name: "Mastercard" },
];

/**
 * Get logo URL for an asset name using fuzzy matching
 * Returns null if no match found (component should use fallback icon)
 */
export const getAssetLogo = (assetName: string): LogoMatch | null => {
  if (!assetName) return null;

  const lowerName = assetName.toLowerCase().trim();

  for (const mapping of LOGO_MAPPINGS) {
    for (const keyword of mapping.keywords) {
      if (lowerName.includes(keyword)) {
        return {
          url: `https://logo.clearbit.com/${mapping.domain}`,
          name: mapping.name,
        };
      }
    }
  }

  return null;
};

/**
 * Get all available logo mappings (for UI display/selection)
 */
export const getAllLogos = (): {
  domain: string;
  name: string;
  url: string;
}[] => {
  return LOGO_MAPPINGS.map((m) => ({
    domain: m.domain,
    name: m.name,
    url: `https://logo.clearbit.com/${m.domain}`,
  }));
};
