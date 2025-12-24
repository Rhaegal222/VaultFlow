import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Car, Plus } from "lucide-react";
import ActionButton from "@/core/ui/ActionButton";
import Card from "@/core/ui/Card";
import VehicleCard from "./VehicleCard";
import VehicleModal from "./VehicleModal"; // Ensure this is moved/exported
import { useGarage } from "../../application/useGarage";
import { Vehicle } from "../../domain/types";

const GarageList = () => {
  const { vehicles, saveVehicle, deleteVehicle } = useGarage();
  const { t } = useTranslation();

  const [showModal, setShowModal] = useState(false);
  const [selectedVehicle, setSelectedVehicle] = useState<Vehicle | null>(null);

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
    saveVehicle(vehicle);
    handleCloseModal();
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div className="flex items-center gap-3">
          <div className="p-3 bg-purple-500/10 rounded-xl">
            <Car className="text-purple-500" size={24} />
          </div>
          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">
              {t("garage.title")}
            </h2>
            <p className="text-slate-500 dark:text-slate-400 text-sm">
              {t("garage.subtitle")}
            </p>
          </div>
        </div>
        <ActionButton
          onClick={handleOpenAddModal}
          label={t("garage.add_vehicle")}
          icon={<Plus size={16} />}
          color="slate"
          size="sm"
        />
      </div>

      {/* Vehicles Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {vehicles.map((vehicle) => (
          <VehicleCard
            key={vehicle.id}
            vehicle={vehicle}
            onEdit={handleOpenEditModal}
          />
        ))}
      </div>

      {/* Empty State */}
      {vehicles.length === 0 && (
        <Card className="text-center py-12 border-dashed">
          <Car
            className="mx-auto mb-4 text-slate-300 dark:text-slate-700"
            size={48}
          />
          <p className="text-slate-400">{t("garage.no_vehicles")}</p>
          <button
            onClick={handleOpenAddModal}
            className="mt-4 text-purple-500 font-bold text-sm hover:text-purple-400"
          >
            + {t("garage.add_vehicle")}
          </button>
        </Card>
      )}

      {/* Vehicle Modal */}
      <VehicleModal
        isOpen={showModal}
        vehicle={selectedVehicle}
        onClose={handleCloseModal}
        onSave={handleSaveVehicle}
        onDelete={deleteVehicle}
      />
    </div>
  );
};

export default GarageList;
