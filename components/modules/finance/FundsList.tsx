import React from 'react';
import { useFinance } from '../../../context/FinanceContext';
import { useTranslation } from 'react-i18next';
import FundCard from './FundCard';

const FundsList = () => {
  const { configuration, financials } = useFinance();
  const { t, i18n } = useTranslation();

  const funds = configuration.sinkingFunds || [];

  return (
    <div className="space-y-4">
      {funds.map((fund) => (
        <FundCard 
            key={fund.id}
            fund={fund}
            currentBalance={financials.fundBalances?.[fund.id] || fund.currentBalance || 0}
            readOnly={true}
        />
      ))}
    </div>
  );
};

export default FundsList;