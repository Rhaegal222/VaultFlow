"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { useFunds } from "../../application/useFunds";
import FundCard from "./FundCard";

const FundsList = () => {
  const { funds, getFundBalance } = useFunds();
  const { t } = useTranslation();

  return (
    <div className="space-y-4">
      {funds.map((fund) => (
        <FundCard
          key={fund.id}
          fund={fund}
          currentBalance={getFundBalance(fund.id)}
          readOnly={true}
        />
      ))}
    </div>
  );
};

export default FundsList;
