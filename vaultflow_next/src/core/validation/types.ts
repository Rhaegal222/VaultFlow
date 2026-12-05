export type ValidationSeverity = "error" | "warning" | "info";

export interface ValidationIssue {
  code: string;
  message: string;
  severity: ValidationSeverity;
  field?: string;
}

export interface ValidationResult {
  isValid: boolean;
  issues: ValidationIssue[];
}

export interface FeatureState {
  id: string;
  isDirty: boolean;
  isValid: boolean;
  validationIssues: ValidationIssue[];
  lastUpdated: number;
}

export interface FeatureValidator {
  validate: () => Promise<ValidationResult> | ValidationResult;
}
