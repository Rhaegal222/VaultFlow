// Core i18n module
// Clean Architecture: Internationalization layer

import i18n from "i18next";
import { initReactI18next } from "react-i18next";
import LanguageDetector from "i18next-browser-languagedetector";
import { resources } from "./translations";

i18n
  .use(LanguageDetector)
  .use(initReactI18next)
  .init({
    resources,
    fallbackLng: "it",
    interpolation: {
      escapeValue: false,
    },
  });

export default i18n;
