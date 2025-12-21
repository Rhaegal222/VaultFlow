import React, { useState } from 'react';
import { useFinance } from '../context/FinanceContext';
import { formatCurrency } from '../services/financeService';
import { Building2, Wallet, TrendingUp, Landmark, Percent } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import Card from '../components/ui/Card';
import AssetTransactionModal from '../components/modals/AssetTransactionModal';
import { AssetAccount } from '../types';

const Assets = () => {
  const { configuration, financials, transactions, recordAssetTransaction, updateAssetRate } = useFinance();
  const { t, i18n } = useTranslation();
  const [selectedAsset, setSelectedAsset] = useState<AssetAccount | null>(null);
  const [showModal, setShowModal] = useState(false);

  const handleAssetClick = (asset: AssetAccount) => {
    setSelectedAsset(asset);
    setShowModal(true);
  };

  const handleCloseModal = () => {
    setShowModal(false);
    setSelectedAsset(null);
  };

  const handleTransaction = (assetId: string, amount: number, type: 'DEPOSIT' | 'WITHDRAW' | 'SET', description: string) => {
    recordAssetTransaction(assetId, amount, type, description);
  };

  const handleRateChange = (assetId: string, newRate: number) => {
    updateAssetRate(assetId, newRate);
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500">
      
      <div className="flex items-center gap-3">
          <div className="p-3 bg-emerald-500/10 rounded-xl">
              <Building2 className="text-emerald-500" size={24}/>
          </div>
          <div>
              <h2 className="text-xl font-bold text-slate-800 dark:text-white">{t('assets.title')}</h2>
              <p className="text-slate-500 dark:text-slate-400 text-sm">{t('assets.subtitle')}</p>
          </div>
      </div>

      <div className="grid grid-cols-1 gap-4">
          {configuration.assets.map(asset => {
              const balance = financials.assetBalances[asset.id] || 0;
              let icon = <Landmark size={20} />;
              let typeLabel = t('assets.liquidity');
              let typeColor = "text-blue-500 bg-blue-100 dark:bg-blue-900/30";

              if (asset.type === 'INVESTMENT') {
                  icon = <TrendingUp size={20} />;
                  typeLabel = t('assets.investments');
                  typeColor = "text-emerald-500 bg-emerald-100 dark:bg-emerald-900/30";
              } else if (asset.type === 'PHYSICAL') {
                  icon = <Wallet size={20} />;
                  typeLabel = t('assets.physical');
                  typeColor = "text-amber-500 bg-amber-100 dark:bg-amber-900/30";
              }

              // Smart Asset Logic V3.1
              const interestRate = asset.interestConfig?.annualRate || 0;
              const monthlyRate = interestRate / 12 / 100;
              const monthlyYield = balance * monthlyRate;
              const projectedYear = balance * (1 + interestRate / 100);

              return (
                  <Card 
                    key={asset.id} 
                    className="flex flex-col md:flex-row items-center gap-6 relative overflow-hidden cursor-pointer hover:border-emerald-500/50 hover:shadow-lg transition-all"
                    onClick={() => handleAssetClick(asset)}
                  >
                      {/* Decoration for interest bearing assets */}
                      {interestRate > 0 && (
                          <div className="absolute top-0 right-0 p-12 bg-gradient-to-bl from-emerald-500/5 to-transparent rounded-bl-full pointer-events-none"></div>
                      )}

                      <div className={`p-4 rounded-2xl ${typeColor} shrink-0`}>
                          {icon}
                      </div>
                      
                      <div className="flex-1 text-center md:text-left">
                          <h3 className="font-bold text-lg text-slate-800 dark:text-white">{asset.name}</h3>
                          <span className="text-xs font-bold uppercase tracking-wider text-slate-400">{typeLabel}</span>
                      </div>

                      {/* Smart Flows Stats */}
                      {interestRate > 0 ? (
                          <div className="flex gap-6 border-l border-slate-200 dark:border-slate-800 pl-6">
                              <div className="text-center md:text-right">
                                  <p className="text-[10px] text-slate-500 uppercase font-bold flex items-center gap-1 justify-end">
                                      <Percent size={10} /> {t('assets.rate')}
                                  </p>
                                  <p className="text-emerald-500 font-mono font-bold">{interestRate}%</p>
                              </div>
                              <div className="text-center md:text-right">
                                  <p className="text-[10px] text-slate-500 uppercase font-bold">{t('assets.monthly_yield')}</p>
                                  <p className="text-emerald-500 font-mono font-bold">+{formatCurrency(monthlyYield, i18n.language)}</p>
                              </div>
                          </div>
                      ) : asset.type === 'PHYSICAL' && (
                          <div className="text-center md:text-right px-4 border-l border-slate-200 dark:border-slate-800">
                              <p className="text-[10px] text-slate-500 uppercase font-bold">{t('assets.weekly_target')}</p>
                              <p className="text-amber-500 font-mono font-bold">100,00 €</p>
                          </div>
                      )}

                      <div className="text-center md:text-right min-w-[150px] pl-4 border-l border-slate-200 dark:border-slate-800">
                          <p className="text-xs text-slate-500 uppercase font-bold mb-1">{t('assets.balance')}</p>
                          <p className="text-2xl font-mono font-bold text-slate-900 dark:text-white tracking-tight">
                              {formatCurrency(balance, i18n.language)}
                          </p>
                          {interestRate > 0 && (
                              <p className="text-[10px] text-slate-400 mt-1">
                                  {t('assets.projected')}: {formatCurrency(projectedYear, i18n.language)}
                              </p>
                          )}
                      </div>
                  </Card>
              );
          })}
      </div>

      {/* Asset Transaction Modal */}
      <AssetTransactionModal
        isOpen={showModal}
        onClose={handleCloseModal}
        asset={selectedAsset}
        currentBalance={selectedAsset ? (financials.assetBalances[selectedAsset.id] || 0) : 0}
        onTransaction={handleTransaction}
        onRateChange={handleRateChange}
        transactions={transactions}
      />
    </div>
  );
};

export default Assets;