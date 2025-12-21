import React, { useState } from 'react';
import { useFinance } from '../context/FinanceContext';
import { formatCurrency, normalizeToMonthly } from '../services/financeService';
import { Car, Fuel, Wrench, ShieldCheck, RefreshCw, Plus, Check } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Vehicle, SinkingFund, Frequency } from '../types';
import Card from '../components/ui/Card';
import VehicleModal from '../components/modals/VehicleModal';

// Icon imports for costs
const ReceiptEuro = ({ size, className }: { size: number; className: string }) => (
  <svg xmlns="http://www.w3.org/2000/svg" width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className={className}>
    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
    <path d="M14 8H8"/>
    <path d="M16 12H8"/>
    <path d="M13 16H8"/>
  </svg>
);

const Garage = () => {
  const { configuration, updateConfiguration, financials, updateFinancials } = useFinance();
  const { t, i18n } = useTranslation();
  
  // Modal State
  const [showModal, setShowModal] = useState(false);
  const [selectedVehicle, setSelectedVehicle] = useState<Vehicle | null>(null);

  const vehicles = configuration.profile.vehicles || [];

  const handleOpenAddModal = () => {
    setSelectedVehicle(null);
    setShowModal(true);
  };

  const handleOpenEditModal = (vehicle: Vehicle) => {
    setSelectedVehicle(vehicle);
    setShowModal(true);
  };

  const handleCloseModal = () => {
    setShowModal(false);
    setSelectedVehicle(null);
  };

  const handleSaveVehicle = (vehicle: Vehicle) => {
    const existingIndex = vehicles.findIndex(v => v.id === vehicle.id);
    
    let updatedVehicles: Vehicle[];
    if (existingIndex >= 0) {
      // Update existing
      updatedVehicles = vehicles.map(v => v.id === vehicle.id ? vehicle : v);
    } else {
      // Add new
      updatedVehicles = [...vehicles, vehicle];
    }

    updateConfiguration({
      profile: {
        ...configuration.profile,
        vehicles: updatedVehicles
      }
    });
  };

  const handleDeleteVehicle = (vehicleId: string) => {
    // Remove vehicle
    const updatedVehicles = vehicles.filter(v => v.id !== vehicleId);
    
    // Also remove linked fund if exists
    const updatedFunds = configuration.sinkingFunds.filter(f => f.linkedVehicleId !== vehicleId);

    updateConfiguration({
      profile: {
        ...configuration.profile,
        vehicles: updatedVehicles
      },
      sinkingFunds: updatedFunds
    });
  };

  const syncToFund = (vehicle: Vehicle) => {
    // Check if fund already exists
    const existingFund = configuration.sinkingFunds.find(f => f.linkedVehicleId === vehicle.id);
    
    // Calculate Items with frequency support
    const insuranceFreq = vehicle.costs.insuranceFreq || 'ANNUAL';
    const maintenanceFreq = vehicle.costs.maintenanceFreq || 'ANNUAL';

    const items = [
      { id: crypto.randomUUID(), label: t('garage.costs.tax'), nominalAmount: vehicle.costs.tax, frequency: 'ANNUAL' as Frequency, monthlyAllocation: Math.round(normalizeToMonthly(vehicle.costs.tax, 'ANNUAL') * 100) / 100, isEssential: true },
      { id: crypto.randomUUID(), label: t('garage.costs.insurance'), nominalAmount: vehicle.costs.insurance, frequency: insuranceFreq, monthlyAllocation: Math.round(normalizeToMonthly(vehicle.costs.insurance, insuranceFreq) * 100) / 100, isEssential: true },
      { id: crypto.randomUUID(), label: t('garage.costs.inspection'), nominalAmount: vehicle.costs.inspection, frequency: 'BIENNIAL' as Frequency, monthlyAllocation: Math.round(normalizeToMonthly(vehicle.costs.inspection, 'BIENNIAL') * 100) / 100, isEssential: true },
      { id: crypto.randomUUID(), label: t('garage.costs.maintenance'), nominalAmount: vehicle.costs.maintenance, frequency: maintenanceFreq, monthlyAllocation: Math.round(normalizeToMonthly(vehicle.costs.maintenance, maintenanceFreq) * 100) / 100, isEssential: false },
    ];

    // Calculate target as annual cost
    const totalMonthly = items.reduce((sum, item) => sum + item.monthlyAllocation, 0);
    const targetAmount = Math.round(totalMonthly * 12 * 100) / 100;

    if (existingFund) {
      // Update existing
      const updatedFunds = configuration.sinkingFunds.map(f => {
        if (f.id === existingFund.id) {
          return { ...f, items, targetAmount };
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
        targetAmount,
        currentBalance: 0,
        linkedVehicleId: vehicle.id
      };
      updateConfiguration({ sinkingFunds: [...configuration.sinkingFunds, newFund] });
      updateFinancials({ fundBalances: { ...financials.fundBalances, [newFund.id]: 0 } });
    }
    alert(t('garage.sync_completed'));
  };

  const getVehicleTotalAnnual = (v: Vehicle) => {
    const insuranceFreq = v.costs.insuranceFreq || 'ANNUAL';
    const maintenanceFreq = v.costs.maintenanceFreq || 'ANNUAL';
    
    const taxAnnual = v.costs.tax;
    const insuranceAnnual = normalizeToMonthly(v.costs.insurance, insuranceFreq) * 12;
    const inspectionAnnual = normalizeToMonthly(v.costs.inspection, 'BIENNIAL') * 12;
    const maintenanceAnnual = normalizeToMonthly(v.costs.maintenance, maintenanceFreq) * 12;
    
    return taxAnnual + insuranceAnnual + inspectionAnnual + maintenanceAnnual;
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
            onClick={handleOpenAddModal}
            className="bg-slate-900 dark:bg-white text-white dark:text-slate-900 px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:opacity-90 transition-opacity"
          >
              <Plus size={16} /> {t('garage.add_vehicle')}
          </button>
      </div>

      {/* Vehicles Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {vehicles.map(vehicle => {
              const isSynced = configuration.sinkingFunds.some(f => f.linkedVehicleId === vehicle.id);
              const totalAnnual = getVehicleTotalAnnual(vehicle);
              const monthly = getVehicleMonthly(vehicle);

              return (
                  <div 
                    key={vehicle.id} 
                    className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm relative group cursor-pointer hover:border-purple-500/50 transition-colors"
                    onClick={() => handleOpenEditModal(vehicle)}
                  >
                      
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
                                  <RefreshCw size={16} className="text-green-500" />
                                  <span>{t('garage.costs.inspection')}</span>
                                  <span className="ml-auto font-mono font-bold">{vehicle.costs.inspection}€</span>
                              </div>
                              <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
                                  <Wrench size={16} className="text-orange-500" />
                                  <span>{t('garage.costs.maintenance')}</span>
                                  <span className="ml-auto font-mono font-bold">{vehicle.costs.maintenance}€</span>
                              </div>
                          </div>

                          <button 
                            onClick={(e) => {
                              e.stopPropagation();
                              syncToFund(vehicle);
                            }}
                            className={`w-full py-3 rounded-xl font-bold text-sm flex items-center justify-center gap-2 transition-all ${
                              isSynced 
                                ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 border border-emerald-300 dark:border-emerald-700' 
                                : 'bg-slate-100 dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-700 hover:border-purple-500 text-slate-600 dark:text-slate-300'
                            }`}
                          >
                            {isSynced ? (
                              <><Check size={16} /> {t('garage.sync_done')}</>
                            ) : (
                              <><RefreshCw size={16} /> {t('garage.sync_fund')}</>
                            )}
                          </button>
                      </div>
                  </div>
              );
          })}
      </div>

      {/* Empty State */}
      {vehicles.length === 0 && (
          <Card className="text-center py-12 border-dashed">
              <Car className="mx-auto mb-4 text-slate-300 dark:text-slate-700" size={48} />
              <p className="text-slate-400">{t('garage.no_vehicles')}</p>
              <button 
                onClick={handleOpenAddModal}
                className="mt-4 text-purple-500 font-bold text-sm hover:text-purple-400"
              >
                + {t('garage.add_vehicle')}
              </button>
          </Card>
      )}

      {/* Vehicle Modal */}
      <VehicleModal
        isOpen={showModal}
        vehicle={selectedVehicle}
        onClose={handleCloseModal}
        onSave={handleSaveVehicle}
        onDelete={handleDeleteVehicle}
      />
    </div>
  );
};

export default Garage;