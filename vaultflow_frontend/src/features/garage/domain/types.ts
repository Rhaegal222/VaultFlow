export type { Frequency } from "../../../shared/types";

import { Frequency } from "../../../shared/types";

export interface VehicleCost {
  tax: number; // Bollo
  insurance: number; // Assicurazione
  insuranceFreq?: Frequency; // Frequenza pagamento assicurazione
  inspection: number; // Revisione (Biennale solitamente)
  maintenance: number; // Tagliando/Imprevisti
  maintenanceFreq?: Frequency; // Frequenza manutenzione
}

export interface Vehicle {
  id: string;
  name: string; // e.g. Mercedes W168
  plate?: string;
  value?: number; // Valore stimato
  costs: VehicleCost;
}
