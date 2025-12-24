import React from "react";
import { useTranslation } from "react-i18next";
import GarageList from "../features/garage/presentation/components/GarageList";
import VehicleModal from "../features/garage/presentation/components/VehicleModal";
import { useGarage } from "../features/garage/application/useGarage";

const Garage = () => {
  return <GarageList />;
};

export default Garage;
