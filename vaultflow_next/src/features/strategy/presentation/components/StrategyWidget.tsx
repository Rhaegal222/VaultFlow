"use client";

import React from "react";
import StrategyCard from "./StrategyCard";

/**
 * StrategyWidget
 * Wrapper around StrategyCard to maintain naming consistency for Dashboard.
 * In the future, this could be a simplified version if StrategyCard becomes too complex.
 */
const StrategyWidget = () => {
  return <StrategyCard />;
};

export default StrategyWidget;
