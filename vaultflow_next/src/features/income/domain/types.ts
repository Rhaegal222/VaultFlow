import { Frequency } from "../../../core/domain/base";

export interface IncomeSource {
    id: string;
    label: string;
    expectedAmount: number;
    arrivalConfig?: {
        type: "fixed_date" | "date_range";
        dayStart: number;
        dayEnd?: number;
    };
    isReceived: boolean; // Legacy
    isStandard: boolean;
    frequency: Frequency;
    depositAssetId?: string;
    monthlyReceipts?: Record<string, string>;
    keywords?: string[];
    startDate?: string;
    endDate?: string;
    monthlyAmounts?: Record<string, number>;
    hasThirteenthMonth?: boolean;
    hasFourteenthMonth?: boolean;
}
