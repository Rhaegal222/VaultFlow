"use client";

import { useState, useCallback } from "react";
import { ValidationResult, FeatureState, ValidationIssue } from "./types";

export const useFeatureValidation = (featureId: string) => {
  const [state, setState] = useState<FeatureState>({
    id: featureId,
    isDirty: false,
    isValid: true,
    validationIssues: [],
    lastUpdated: Date.now(),
  });

  const setDirty = useCallback((isDirty: boolean) => {
    setState((prev) => ({ ...prev, isDirty, lastUpdated: Date.now() }));
  }, []);

  const setValidationResult = useCallback((result: ValidationResult) => {
    setState((prev) => ({
      ...prev,
      isValid: result.isValid,
      validationIssues: result.issues,
      lastUpdated: Date.now(),
    }));
  }, []);

  const addIssue = useCallback((issue: ValidationIssue) => {
    setState((prev) => {
      const newIssues = [...prev.validationIssues, issue];
      return {
        ...prev,
        isValid: !newIssues.some((i) => i.severity === "error"),
        validationIssues: newIssues,
        lastUpdated: Date.now(),
      };
    });
  }, []);

  const clearIssues = useCallback(() => {
    setState((prev) => ({
      ...prev,
      isValid: true,
      validationIssues: [],
      lastUpdated: Date.now(),
    }));
  }, []);

  return {
    featureState: state,
    setDirty,
    setValidationResult,
    addIssue,
    clearIssues,
  };
};
