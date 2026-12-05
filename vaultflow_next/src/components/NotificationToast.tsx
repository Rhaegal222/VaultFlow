"use client";

import React from "react";
import { useFinance } from "../context/FinanceContext";
import { X, AlertCircle, CheckCircle2, Lightbulb } from "lucide-react";
import { Button } from "../core/ui";

const NotificationToast = () => {
  const { notifications, markNotificationRead } = useFinance();

  // Show only unread notifications, limit to 3 recent
  const activeNotifications = notifications
    .filter((n) => !n.isRead)
    .slice(0, 3);

  if (activeNotifications.length === 0) return null;

  return (
    <div className="fixed bottom-4 right-4 z-50 flex flex-col gap-2 w-80">
      {activeNotifications.map((notif) => (
        <div
          key={notif.id}
          className={`
            relative p-4 rounded-xl shadow-lg border backdrop-blur-md animate-in slide-in-from-right-4 fade-in duration-300
            ${
              notif.type === "ALERT"
                ? "bg-rose-50/90 dark:bg-rose-950/90 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-100"
                : ""
            }
            ${
              notif.type === "TIP"
                ? "bg-blue-50/90 dark:bg-blue-950/90 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-100"
                : ""
            }
            ${
              notif.type === "MILESTONE"
                ? "bg-emerald-50/90 dark:bg-emerald-950/90 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-100"
                : ""
            }
          `}
        >
          <Button
            onClick={() => markNotificationRead(notif.id)}
            variant="ghost"
            className="absolute top-2 right-2 text-current opacity-60 hover:opacity-100 h-auto w-auto p-1 hover:bg-transparent"
            icon={<X size={14} />}
          />

          <div className="flex gap-3">
            <div className="shrink-0 mt-0.5">
              {notif.type === "ALERT" && <AlertCircle size={18} />}
              {notif.type === "TIP" && <Lightbulb size={18} />}
              {notif.type === "MILESTONE" && <CheckCircle2 size={18} />}
            </div>
            <div>
              <h4 className="font-bold text-sm mb-1">{notif.title}</h4>
              <p className="text-xs opacity-90 leading-relaxed">
                {notif.message}
              </p>
            </div>
          </div>
        </div>
      ))}
    </div>
  );
};

export default NotificationToast;
