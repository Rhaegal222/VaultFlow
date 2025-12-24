import React, { useState, useEffect } from "react";
import { X, Lock, Eye, EyeOff, ShieldCheck, AlertTriangle } from "lucide-react";
import { useTranslation } from "react-i18next";
import { Button } from "../ui";
import ModalFooter from "../ui/ModalFooter";
import ModalLayout from "../ui/ModalLayout";

interface PasswordModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: (password: string) => void;
  mode: "ENCRYPT" | "DECRYPT";
  error?: string | null;
  isLoading?: boolean;
}

const PasswordModal: React.FC<PasswordModalProps> = ({
  isOpen,
  onClose,
  onConfirm,
  mode,
  error,
  isLoading = false,
}) => {
  const { t } = useTranslation();
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [localError, setLocalError] = useState<string | null>(null);

  // Reset state when modal opens/closes
  useEffect(() => {
    if (isOpen) {
      setPassword("");
      setConfirmPassword("");
      setShowPassword(false);
      setLocalError(null);
    }
  }, [isOpen]);

  // Sync external error
  useEffect(() => {
    if (error) setLocalError(error);
  }, [error]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setLocalError(null);

    if (mode === "ENCRYPT") {
      if (password.length < 4) {
        setLocalError(t("crypto.error_too_short"));
        return;
      }
      if (password !== confirmPassword) {
        setLocalError(t("crypto.error_mismatch"));
        return;
      }
    }

    onConfirm(password);
  };

  const getPasswordStrength = (): {
    label: string;
    color: string;
    width: string;
  } => {
    if (password.length === 0)
      return { label: "", color: "bg-slate-200", width: "0%" };
    if (password.length < 6)
      return {
        label: t("crypto.strength_weak"),
        color: "bg-rose-500",
        width: "33%",
      };
    if (password.length < 10)
      return {
        label: t("crypto.strength_medium"),
        color: "bg-amber-500",
        width: "66%",
      };
    return {
      label: t("crypto.strength_strong"),
      color: "bg-emerald-500",
      width: "100%",
    };
  };

  const strength = getPasswordStrength();

  if (!isOpen) return null;

  return (
    <ModalLayout
      isOpen={isOpen}
      onClose={onClose}
      title={
        mode === "ENCRYPT"
          ? t("crypto.modal_title_encrypt")
          : t("crypto.modal_title_decrypt")
      }
      icon={<Lock size={20} />}
      size="md"
      footer={
        <ModalFooter
          onSave={() =>
            handleSubmit({ preventDefault: () => {} } as React.FormEvent)
          }
          onCancel={onClose}
          saveLabel={
            isLoading
              ? "⏳"
              : mode === "ENCRYPT"
              ? t("crypto.btn_encrypt")
              : t("crypto.btn_decrypt")
          }
          isSaveDisabled={isLoading || password.length === 0}
          themeColor="emerald"
          isEditing={true}
        />
      }
    >
      <form onSubmit={handleSubmit} className="space-y-4">
        {/* Password Field */}
        <div className="space-y-2">
          <label className="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
            {t("crypto.password_label")}
          </label>
          <div className="relative">
            <input
              type={showPassword ? "text" : "password"}
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all pr-12"
              placeholder={
                mode === "DECRYPT"
                  ? t("crypto.placeholder_decrypt")
                  : t("crypto.placeholder_encrypt")
              }
              autoFocus
              disabled={isLoading}
            />
            <Button
              type="button"
              onClick={() => setShowPassword(!showPassword)}
              variant="ghost"
              icon={showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 p-1 h-auto w-auto"
            />
          </div>
        </div>

        {/* Password Strength (Encrypt mode only) */}
        {mode === "ENCRYPT" && password.length > 0 && (
          <div className="space-y-1">
            <div className="h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
              <div
                className={`h-full ${strength.color} transition-all duration-300`}
                style={{ width: strength.width }}
              />
            </div>
            <p className="text-[10px] text-slate-400 uppercase tracking-wider">
              {strength.label}
            </p>
          </div>
        )}

        {/* Confirm Password (Encrypt mode only) */}
        {mode === "ENCRYPT" && (
          <div className="space-y-2">
            <label className="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
              {t("crypto.confirm_label")}
            </label>
            <input
              type={showPassword ? "text" : "password"}
              value={confirmPassword}
              onChange={(e) => setConfirmPassword(e.target.value)}
              className="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all"
              placeholder={t("crypto.placeholder_confirm")}
              disabled={isLoading}
            />
          </div>
        )}

        {/* Error Message */}
        {localError && (
          <div className="p-3 bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 rounded-lg flex items-center gap-2">
            <AlertTriangle className="text-rose-500 shrink-0" size={16} />
            <p className="text-xs text-rose-600 dark:text-rose-400">
              {localError}
            </p>
          </div>
        )}

        {/* Hidden submit button to allow form submission on Enter key */}
        <button type="submit" className="hidden" />
      </form>
    </ModalLayout>
  );
};

export default PasswordModal;
