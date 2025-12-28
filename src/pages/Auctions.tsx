import React, { useState } from "react";
import { useFinance } from "../context/FinanceContext";
import {
  calculateAuctionBreakdown,
  formatCurrency,
  formatDate,
  isUrgentDeadline,
} from "../services/financeService";
import { AuctionItem, AuctionPlatform } from "../types";
import {
  Trash2,
  Calendar,
  Clock,
  ExternalLink,
  Search,
  ChevronDown,
} from "lucide-react";
import { useTranslation } from "react-i18next";

const Auctions = () => {
  const { auctions, addAuction, removeAuction } = useFinance();
  const [isFormOpen, setIsFormOpen] = useState(false);
  const { t, i18n } = useTranslation();

  // New Item State
  const [newItem, setNewItem] = useState<Partial<AuctionItem>>({
    name: "",
    platform: AuctionPlatform.IVG,
    basePrice: 0,
    estimatedHammerPrice: 0,
    bidEndTime: "",
    status: "WATCHING",
    ibanType: "CAPARRA",
    notes: "",
  });

  const handleAdd = (e: React.FormEvent) => {
    e.preventDefault();
    if (!newItem.name || !newItem.bidEndTime) return;

    addAuction({
      id: crypto.randomUUID(),
      name: newItem.name,
      platform: newItem.platform || AuctionPlatform.IVG,
      basePrice: Number(newItem.basePrice),
      estimatedHammerPrice: Number(newItem.estimatedHammerPrice),
      bidEndTime: newItem.bidEndTime!,
      status: "WATCHING",
      ibanType: "CAPARRA",
      notes: newItem.notes || "",
    });
    setIsFormOpen(false);
    setNewItem({
      name: "",
      platform: AuctionPlatform.IVG,
      basePrice: 0,
      estimatedHammerPrice: 0,
      bidEndTime: "",
      ibanType: "CAPARRA",
      notes: "",
    });
  };

  return (
    <div className="space-y-6">
      {/* Header Actions */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <h2 className="text-2xl font-bold text-white">
            {t("auctions.title")}
          </h2>
          <p className="text-slate-400 text-sm">{t("auctions.subtitle")}</p>
        </div>
        <button
          onClick={() => setIsFormOpen(!isFormOpen)}
          className="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg font-medium shadow-lg shadow-emerald-500/20 transition-all flex items-center gap-2"
        >
          {isFormOpen ? t("auctions.cancel") : `+ ${t("auctions.new_lot")}`}
        </button>
      </div>

      {/* Add Form */}
      {isFormOpen && (
        <div className="bg-slate-900 border border-slate-700 p-6 rounded-2xl shadow-xl animate-in slide-in-from-top-4">
          <h3 className="text-lg font-semibold mb-4 text-white">
            {t("auctions.new_lot")}
          </h3>
          <form
            onSubmit={handleAdd}
            className="grid grid-cols-1 md:grid-cols-2 gap-4"
          >
            <div className="col-span-full">
              <label className="text-xs text-slate-400 block mb-1">
                {t("auctions.form.desc")}
              </label>
              <input
                required
                className="input-field w-full"
                value={newItem.name}
                onChange={(e) =>
                  setNewItem({ ...newItem, name: e.target.value })
                }
                placeholder="Es. BMW 118d Sport"
              />
            </div>

            <div>
              <label className="text-xs text-slate-400 block mb-1">
                {t("auctions.form.platform")}
              </label>
              <div className="relative">
                <select
                  className="appearance-none w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2.5 pr-8 text-sm text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30 hover:border-slate-600 transition-all cursor-pointer outline-none"
                  value={newItem.platform}
                  onChange={(e) =>
                    setNewItem({
                      ...newItem,
                      platform: e.target.value as AuctionPlatform,
                    })
                  }
                >
                  <option value={AuctionPlatform.IVG}>IVG</option>
                  <option value={AuctionPlatform.GOBID}>Gobid</option>
                </select>
                <ChevronDown
                  className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
                  size={16}
                />
              </div>
            </div>

            <div>
              <label className="text-xs text-slate-400 block mb-1">
                {t("auctions.form.deadline")}
              </label>
              <input
                required
                type="datetime-local"
                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30 hover:border-slate-600 transition-all cursor-pointer outline-none"
                value={newItem.bidEndTime}
                onChange={(e) =>
                  setNewItem({ ...newItem, bidEndTime: e.target.value })
                }
              />
            </div>

            <div>
              <label className="text-xs text-slate-400 block mb-1">
                {t("auctions.form.base_price")}
              </label>
              <input
                type="number"
                className="input-field w-full"
                onChange={(e) =>
                  setNewItem({ ...newItem, basePrice: Number(e.target.value) })
                }
              />
            </div>

            <div>
              <label className="text-xs text-slate-400 block mb-1">
                {t("auctions.form.est_hammer")}
              </label>
              <input
                type="number"
                className="input-field w-full"
                onChange={(e) =>
                  setNewItem({
                    ...newItem,
                    estimatedHammerPrice: Number(e.target.value),
                  })
                }
              />
            </div>

            <div className="col-span-full pt-4">
              <button className="w-full bg-emerald-600 hover:bg-emerald-500 text-white py-3 rounded-lg font-bold">
                {t("auctions.add_watchlist")}
              </button>
            </div>
          </form>
        </div>
      )}

      {/* List Grid */}
      <div className="grid grid-cols-1 gap-4">
        {auctions.map((auction) => {
          const breakdown = calculateAuctionBreakdown(
            auction.estimatedHammerPrice
          );
          const isUrgent = isUrgentDeadline(auction.bidEndTime);

          return (
            <div
              key={auction.id}
              className={`bg-slate-900 border rounded-2xl p-5 flex flex-col md:flex-row gap-6 hover:border-slate-600 transition-all group ${
                isUrgent
                  ? "border-orange-500/50 shadow-[0_0_15px_-3px_rgba(249,115,22,0.2)]"
                  : "border-slate-800"
              }`}
            >
              {/* Left Info */}
              <div className="flex-1 space-y-3">
                <div className="flex items-center gap-3">
                  <span
                    className={`px-2 py-1 rounded text-[10px] font-bold border ${
                      auction.platform === "IVG"
                        ? "bg-purple-500/10 text-purple-400 border-purple-500/20"
                        : "bg-blue-500/10 text-blue-400 border-blue-500/20"
                    }`}
                  >
                    {auction.platform}
                  </span>
                  <h3 className="font-bold text-lg text-white">
                    {auction.name}
                  </h3>
                  {isUrgent && (
                    <span className="flex items-center gap-1 text-[10px] font-bold bg-orange-500 text-slate-950 px-2 py-0.5 rounded-full animate-pulse">
                      <Clock size={12} /> {t("auctions.card.urgent")}
                    </span>
                  )}
                </div>

                <div className="flex flex-wrap gap-4 text-sm text-slate-400">
                  <div className="flex items-center gap-1.5">
                    <Calendar
                      size={14}
                      className={
                        isUrgent ? "text-orange-500" : "text-slate-500"
                      }
                    />
                    <span
                      className={isUrgent ? "text-orange-400 font-medium" : ""}
                    >
                      {formatDate(auction.bidEndTime)}
                    </span>
                  </div>
                  <div className="flex items-center gap-1.5">
                    <Search size={14} /> Base:{" "}
                    {formatCurrency(auction.basePrice, i18n.language)}
                  </div>
                </div>

                {/* IBAN / Payment Status Badge */}
                <div className="flex items-center gap-2 mt-2">
                  <span className="text-xs text-slate-500">
                    {t("auctions.card.payment_status")}:
                  </span>
                  <span className="text-xs font-mono bg-slate-950 px-2 py-1 rounded border border-slate-800 text-slate-300">
                    {auction.ibanType}
                  </span>
                </div>
              </div>

              {/* Middle Stats (Breakdown) */}
              <div className="bg-slate-950/50 rounded-xl p-4 min-w-[220px] border border-slate-800/50 text-sm space-y-2">
                <div className="flex justify-between text-slate-400 text-xs">
                  <span>{t("auctions.card.est_hammer")}</span>
                  <span>
                    {formatCurrency(
                      auction.estimatedHammerPrice,
                      i18n.language
                    )}
                  </span>
                </div>
                <div className="flex justify-between text-slate-500 text-xs">
                  <span>{t("auctions.card.fees")}</span>
                  <span>
                    {formatCurrency(
                      breakdown.buyersPremium + breakdown.fixedFee,
                      i18n.language
                    )}
                  </span>
                </div>
                <div className="h-px bg-slate-800 my-1"></div>
                <div className="flex justify-between font-bold text-emerald-400">
                  <span>{t("auctions.card.total")}</span>
                  <span>
                    {formatCurrency(breakdown.totalCost, i18n.language)}
                  </span>
                </div>
                <div className="flex justify-between text-xs pt-1 text-slate-500">
                  <span>{t("auctions.card.balance")}</span>
                  <span>
                    {formatCurrency(breakdown.balanceToPay, i18n.language)}
                  </span>
                </div>
              </div>

              {/* Actions */}
              <div className="flex md:flex-col justify-end gap-2">
                <button
                  onClick={() => removeAuction(auction.id)}
                  className="p-2 hover:bg-rose-500/10 text-slate-600 hover:text-rose-500 rounded-lg transition-colors border border-transparent hover:border-rose-500/20"
                >
                  <Trash2 size={18} />
                </button>
                <button className="p-2 hover:bg-slate-800 text-slate-600 hover:text-white rounded-lg transition-colors">
                  <ExternalLink size={18} />
                </button>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
};

export default Auctions;
