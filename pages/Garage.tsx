import React, { useState } from 'react';
import { useFinance } from '../context/FinanceContext';
import { formatCurrency, normalizeToMonthly } from '../services/financeService';
import { Car, Fuel, Wrench, ShieldCheck, RefreshCw, Plus, Check } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Vehicle, SinkingFund, Frequency } from '../types';
import Card from '../components/ui/Card';

const Garage = () => {
  const { configuration, updateConfiguration, financials, updateFinancials } = useFinance();
  const { t, i18n } = useTranslation();
  const [showAddForm, setShowAddForm] = useState(false);

  // New Vehicle State
  const [newVehicle, setNewVehicle] = useState<Partial<Vehicle>>({
      name: 'Mercedes W168',
      costs: { tax: 0, insurance: 0, inspection: 0, maintenance: 0 }
  });

  const vehicles = configuration.profile.vehicles || [];

  const handleAddVehicle = () => {
      if (!newVehicle.name) return;
      const vehicle: Vehicle = {
          id: crypto.randomUUID(),
          name: newVehicle.name,
          costs: newVehicle.costs || { tax: 0, insurance: 0, inspection: 0, maintenance: 0 }
      };
      
      updateConfiguration({
          profile: {
              ...configuration.profile,
              vehicles: [...vehicles, vehicle]
          }
      });
      setShowAddForm(false);
  };

  const syncToFund = (vehicle: Vehicle) => {
      // Check if fund already exists
      const existingFund = configuration.sinkingFunds.find(f => f.linkedVehicleId === vehicle.id);
      
      // Calculate Items with Rounding
      const items = [
          { id: crypto.randomUUID(), label: t('garage.costs.tax'), nominalAmount: vehicle.costs.tax, frequency: 'ANNUAL' as Frequency, monthlyAllocation: Math.round((vehicle.costs.tax / 12) * 100) / 100, isEssential: true },
          { id: crypto.randomUUID(), label: t('garage.costs.insurance'), nominalAmount: vehicle.costs.insurance, frequency: 'ANNUAL' as Frequency, monthlyAllocation: Math.round((vehicle.costs.insurance / 12) * 100) / 100, isEssential: true },
          { id: crypto.randomUUID(), label: t('garage.costs.inspection'), nominalAmount: vehicle.costs.inspection, frequency: 'BIENNIAL' as Frequency, monthlyAllocation: Math.round((vehicle.costs.inspection / 24) * 100) / 100, isEssential: true },
          { id: crypto.randomUUID(), label: t('garage.costs.maintenance'), nominalAmount: vehicle.costs.maintenance, frequency: 'ANNUAL' as Frequency, monthlyAllocation: Math.round((vehicle.costs.maintenance / 12) * 100) / 100, isEssential: false },
      ];

      if (existingFund) {
          // Update existing
          const updatedFunds = configuration.sinkingFunds.map(f => {
              if (f.id === existingFund.id) {
                  return { ...f, items }; // Replace items with latest vehicle config
              }
              return f;
          });
          updateConfiguration({ sinkingFunds: updatedFunds });
      } else {
          // Create new
          const newFund: SinkingFund = {
              id: crypto.randomUUID(),
              name: `Garage: ${vehicle.name}`,
              items,
              currentBalance: 0,
              linkedVehicleId: vehicle.id
          };
          updateConfiguration({ sinkingFunds: [...configuration.sinkingFunds, newFund] });
          updateFinancials({ fundBalances: { ...financials.fundBalances, [newFund.id]: 0 } });
      }
      alert("Sincronizzazione completata! Il fondo è stato aggiornato con i costi del veicolo.");
  };

  const getVehicleTotalAnnual = (v: Vehicle) => {
      return v.costs.tax + v.costs.insurance + (v.costs.inspection / 2) + v.costs.maintenance;
  };

  const getVehicleMonthly = (v: Vehicle) => {
      return getVehicleTotalAnnual(v) / 12;
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500">
      
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
          <div className="flex items-center gap-3">
              <div className="p-3 bg-purple-500/10 rounded-xl">
                  <Car className="text-purple-500" size={24}/>
              </div>
              <div>
                  <h2 className="text-xl font-bold text-slate-800 dark:text-white">{t('garage.title')}</h2>
                  <p className="text-slate-500 dark:text-slate-400 text-sm">{t('garage.subtitle')}</p>
              </div>
          </div>
          <button 
            onClick={() => setShowAddForm(!showAddForm)}
            className="bg-slate-900 dark:bg-white text-white dark:text-slate-900 px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:opacity-90 transition-opacity"
          >
              <Plus size={16} /> {t('garage.add_vehicle')}
          </button>
      </div>

      {/* Add Form */}
      {showAddForm && (
          <Card className="bg-slate-50 dark:bg-slate-900/50 border-dashed animate-in slide-in-from-top-2">
              <h3 className="font-bold mb-4">Nuovo Veicolo</h3>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                  <input 
                    className="input-field" 
                    placeholder="Nome Veicolo (es. Mercedes W168)" 
                    value={newVehicle.name}
                    onChange={e => setNewVehicle({...newVehicle, name: e.target.value})}
                  />
                  <div className="grid grid-cols-2 gap-2">
                      <input type="number" className="input-field" placeholder={t('garage.costs.tax')} onChange={e => setNewVehicle({...newVehicle, costs: {...newVehicle.costs!, tax: Number(e.target.value)}})} />
                      <input type="number" className="input-field" placeholder={t('garage.costs.insurance')} onChange={e => setNewVehicle({...newVehicle, costs: {...newVehicle.costs!, insurance: Number(e.target.value)}})} />
                      <input type="number" className="input-field" placeholder={t('garage.costs.inspection')} onChange={e => setNewVehicle({...newVehicle, costs: {...newVehicle.costs!, inspection: Number(e.target.value)}})} />
                      <input type="number" className="input-field" placeholder={t('garage.costs.maintenance')} onChange={e => setNewVehicle({...newVehicle, costs: {...newVehicle.costs!, maintenance: Number(e.target.value)}})} />
                  </div>
              </div>
              <button onClick={handleAddVehicle} className="bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-bold">Salva Veicolo</button>
          </Card>
      )}

      {/* Vehicles Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {vehicles.map(vehicle => {
              const isSynced = configuration.sinkingFunds.some(f => f.linkedVehicleId === vehicle.id);
              const totalAnnual = getVehicleTotalAnnual(vehicle);
              const monthly = getVehicleMonthly(vehicle);

              return (
                  <div key={vehicle.id} className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm relative group">
                      
                      <div className="p-6">
                          <div className="flex justify-between items-start mb-6">
                              <div>
                                  <h3 className="text-xl font-black text-slate-800 dark:text-white tracking-tight">{vehicle.name}</h3>
                                  <span className="text-[10px] font-mono bg-slate-100 dark:bg-slate-800 px-2 py-1 rounded text-slate-500 mt-1 inline-block">
                                      {t('garage.total_annual')}: {formatCurrency(totalAnnual, i18n.language)}
                                  </span>
                              </div>
                              <div className="text-right">
                                  <p className="text-emerald-500 font-mono font-bold text-lg">{formatCurrency(monthly, i18n.language)}</p>
                                  <p className="text-[10px] text-slate-400 uppercase font-bold">{t('garage.monthly_impact')}</p>
                              </div>
                          </div>

                          <div className="grid grid-cols-2 gap-4 text-sm mb-6">
                              <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
                                  <ShieldCheck size={16} className="text-blue-500" />
                                  <span>{t('garage.costs.insurance')}</span>
                                  <span className="ml-auto font-mono font-bold">{vehicle.costs.insurance}€</span>
                              </div>
                              <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
                                  <ReceiptEuro size={16} className="text-amber-500" />
                                  <span>{t('garage.costs.tax')}</span>
                                  <span className="ml-auto font-mono font-bold">{vehicle.costs.tax}€</span>
                              </div>
                              <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
                                  <RefreshCw size={16} className="text-purple-500" />
                                  <span>{t('garage.costs.inspection')}</span>
                                  <span className="ml-auto font-mono font-bold">{vehicle.costs.inspection}€</span>
                              </div>
                              <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
                                  <Wrench size={16} className="text-slate-500" />
                                  <span>{t('garage.costs.maintenance')}</span>
                                  <span className="ml-auto font-mono font-bold">{vehicle.costs.maintenance}€</span>
                              </div>
                          </div>

                          <button 
                            onClick={() => syncToFund(vehicle)}
                            className={`w-full py-3 rounded-xl font-bold flex items-center justify-center gap-2 transition-all ${isSynced ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-slate-900 dark:bg-white text-white dark:text-slate-900 hover:opacity-90'}`}
                          >
                              {isSynced ? <Check size={18} /> : <RefreshCw size={18} />}
                              {isSynced ? t('garage.sync_done') : t('garage.sync_fund')}
                          </button>
                      </div>
                      
                      {/* Decorative background element */}
                      <div className="absolute top-0 right-0 p-32 bg-gradient-to-br from-purple-500/5 to-transparent rounded-bl-full pointer-events-none"></div>
                  </div>
              );
          })}

          {vehicles.length === 0 && !showAddForm && (
              <div className="col-span-full py-12 text-center text-slate-500 bg-slate-50 dark:bg-slate-900/50 rounded-2xl border border-dashed border-slate-300 dark:border-slate-800">
                  <Car size={48} className="mx-auto mb-4 opacity-50"/>
                  <p>Nessun veicolo nel Garage.</p>
              </div>
          )}
      </div>
    </div>
  );
};

function ReceiptEuro(props: any) {
    return (
      <svg
        {...props}
        xmlns="http://www.w3.org/2000/svg"
        width="24"
        height="24"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
      >
        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" />
        <path d="M8 12h8" />
        <path d="M12 16V8" />
      </svg>
    )
}

export default Garage;