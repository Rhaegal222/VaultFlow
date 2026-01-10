import { Plus } from "lucide-react";
import { useTranslation } from "react-i18next";
import AssetsList from "../features/assets/presentation/components/AssetsList";
import AssetCreateModal from "../features/assets/presentation/components/AssetCreateModal";
import { useAssets } from "../features/assets/application/useAssets";

const Assets = () => {
  return <AssetsList />;
};

export default Assets;
