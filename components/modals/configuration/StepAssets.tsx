import React from 'react';
import { Plus, Trash2 } from 'lucide-react';
import { AssetAccount, AssetType } from '../../../types';
import { InfoBox } from './UIComponents';
import { useTranslation } from 'react-i18next';

interface StepAssetsProps {
  assets: AssetAccount[];
  balances: Record<string, number>;
  onUpdateAssets: (assets: AssetAccount[]) => void;
  onUpdateBalances: (balances: Record<string, number>) => void;
}

export const StepAssets: React.FC<StepAssetsProps> = ({ assets, balances, onUpdateAssets, onUpdateBalances }) => {
  const { t } = useTranslation();
  
  const addAsset = () => {
      const newAsset: AssetAccount = {
          id: crypto.randomUUID(),
          name: t('defaults.new_asset'),
          type: AssetType.LIQUIDITY,
          trackingEnabled: true,
          interestConfig: { enabled: false, annualRate: 0, isCompound: false },
          balance: 0
      };
      onUpdateAssets([...assets, newAsset]);
      onUpdateBalances({...balances, [newAsset.id]: 0});
  };

  const removeAsset = (id: string) => {
      onUpdateAssets(assets.filter(a => a.id !== id));
      const newBals = { ...balances };
      delete newBals[id];
      onUpdateBalances(newBals);
  };

  const updateAsset = (id: string, field: keyof AssetAccount, value: any) => {
      onUpdateAssets(assets.map(a => a.id === id ? { ...a, [field]: value } : a));
  };

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
       <div className="flex justify-between items-center">
           <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200">{t('config.assets.title')}</h3>
           <button onClick={addAsset} className="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg flex items-center gap-1">
               <Plus size={14}/> {t('config.assets.add')}
           </button>
       </div>
       
       <InfoBox>
          {t('config.assets.info')}
       </InfoBox>

       {assets.length === 0 && (
           <div className="text-center py-8 text-slate-400 italic bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-800">
               {t('config.assets.empty')}
           </div>
       )}

       <div className="grid grid-cols-1 gap-4">
          {assets.map(asset => (
              <div key={asset.id} className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row gap-4 items-start md:items-center shadow-sm">
                  <div className="flex-1 w-full">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">{t('config.assets.name_label')}</label>
                      <input 
                        value={asset.name} 
                        onChange={e => updateAsset(asset.id, 'name', e.target.value)}
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm font-medium"
                        placeholder="es. Banca Intesa"
                      />
                  </div>
                  
                  <div className="w-full md:w-32">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">{t('config.assets.type_label')}</label>
                      <select 
                        value={asset.type} 
                        onChange={e => updateAsset(asset.id, 'type', e.target.value)}
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm"
                      >
                          <option value={AssetType.LIQUIDITY}>Liquidità</option>
                          <option value={AssetType.INVESTMENT}>Investimento</option>
                          <option value={AssetType.PHYSICAL}>Fisico</option>
                          <option value={AssetType.CRYPTO}>Crypto</option>
                      </select>
                  </div>

                  <div className="w-full md:w-32">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">{t('config.assets.balance_label')}</label>
                      <input 
                        type="number"
                        value={balances[asset.id] || 0} 
                        onChange={e => onUpdateBalances({...balances, [asset.id]: Number(e.target.value)})}
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm font-mono text-right"
                      />
                  </div>

                  <div className="flex items-center pt-6">
                        <button onClick={() => removeAsset(asset.id)} className="text-slate-400 hover:text-rose-500 transition-colors">
                            <Trash2 size={18} />
                        </button>
                  </div>
              </div>
          ))}
       </div>
    </div>
  );
};