"use client";

import React from "react";
import {
  Wifi,
  Tv,
  Music,
  Phone,
  Cloud,
  Gamepad2,
  Newspaper,
  Headphones,
  MonitorPlay,
  FileText,
  Zap,
  Globe,
} from "lucide-react";
import {
  SiSpotify,
  SiNetflix,
  SiApple,
  SiGoogledrive,
  SiYoutube,
  SiDropbox,
  SiNotion,
  SiFigma,
  SiPlaystation,
  SiSteam,
  SiTwitch,
} from "react-icons/si";
// SiAmazonprime / SiAdobe / SiNintendoswitch were removed from react-icons 5.x
// (they were undefined at runtime in the Vite build): replaced with equivalents.
import { FaAmazon } from "react-icons/fa";
import { FaGamepad } from "react-icons/fa6";
import { Palette } from "lucide-react";

/**
 * Get brand icon based on subscription name
 * Returns React element for known brands, null otherwise
 */
export const getBrandIcon = (
  name: string,
  size: number = 16
): React.ReactNode | null => {
  const lowerName = name.toLowerCase();

  // === BRAND ICONS (react-icons/si) ===

  // Spotify
  if (lowerName.includes("spotify"))
    return <SiSpotify size={size} color="#1DB954" />;

  // Netflix
  if (lowerName.includes("netflix"))
    return <SiNetflix size={size} color="#E50914" />;

  // Amazon Prime
  if (lowerName.includes("prime") || lowerName.includes("amazon"))
    return <FaAmazon size={size} color="#00A8E1" />;

  // Disney+ (use generic icon since SiDisneyplus doesn't exist)
  if (lowerName.includes("disney"))
    return <MonitorPlay size={size} className="text-blue-600" />;

  // YouTube
  if (lowerName.includes("youtube"))
    return <SiYoutube size={size} color="#FF0000" />;

  // Apple
  if (lowerName.includes("apple") || lowerName.includes("icloud"))
    return <SiApple size={size} color="#A2AAAD" />;

  // Google Drive
  if (lowerName.includes("google") || lowerName.includes("drive"))
    return <SiGoogledrive size={size} color="#4285F4" />;

  // Microsoft / Office 365 (use generic icon)
  if (
    lowerName.includes("microsoft") ||
    lowerName.includes("office") ||
    lowerName.includes("365")
  )
    return <FileText size={size} className="text-blue-500" />;

  // Dropbox
  if (lowerName.includes("dropbox"))
    return <SiDropbox size={size} color="#0061FF" />;

  // Adobe
  if (lowerName.includes("adobe") || lowerName.includes("creative"))
    return <Palette size={size} color="#FF0000" />;

  // Notion
  if (lowerName.includes("notion"))
    return <SiNotion size={size} color="#000000" />;

  // Figma
  if (lowerName.includes("figma"))
    return <SiFigma size={size} color="#F24E1E" />;

  // Gaming
  if (
    lowerName.includes("playstation") ||
    lowerName.includes("ps5") ||
    lowerName.includes("ps4")
  )
    return <SiPlaystation size={size} color="#003791" />;
  if (lowerName.includes("xbox"))
    return <Gamepad2 size={size} className="text-green-600" />;
  if (lowerName.includes("nintendo") || lowerName.includes("switch"))
    return <FaGamepad size={size} color="#E60012" />;
  if (lowerName.includes("steam"))
    return <SiSteam size={size} color="#171A21" />;
  if (lowerName.includes("twitch"))
    return <SiTwitch size={size} color="#9146FF" />;

  // === CATEGORY ICONS (Lucide) ===

  // Music streaming (generic)
  if (
    lowerName.includes("tidal") ||
    lowerName.includes("deezer") ||
    lowerName.includes("audible") ||
    lowerName.includes("music")
  )
    return <Headphones size={size} className="text-green-500" />;

  // Video streaming (generic)
  if (
    lowerName.includes("hbo") ||
    lowerName.includes("paramount") ||
    lowerName.includes("now tv") ||
    lowerName.includes("sky") ||
    lowerName.includes("dazn") ||
    lowerName.includes("crunchyroll")
  )
    return <MonitorPlay size={size} className="text-red-500" />;

  // Telecom / Mobile
  if (
    lowerName.includes("fastweb") ||
    lowerName.includes("tim") ||
    lowerName.includes("vodafone") ||
    lowerName.includes("iliad") ||
    lowerName.includes("wind") ||
    lowerName.includes("tre") ||
    lowerName.includes("mobile") ||
    lowerName.includes("telefon") ||
    lowerName.includes("ho.") ||
    lowerName.includes("kena") ||
    lowerName.includes("very") ||
    lowerName.includes("postemobile")
  )
    return <Phone size={size} className="text-emerald-500" />;

  // Internet / Fiber
  if (
    lowerName.includes("fibra") ||
    lowerName.includes("internet") ||
    lowerName.includes("wifi") ||
    lowerName.includes("adsl")
  )
    return <Wifi size={size} className="text-cyan-500" />;

  // Generic TV
  if (lowerName.includes("tv"))
    return <Tv size={size} className="text-purple-500" />;

  // Music generic
  if (lowerName.includes("music"))
    return <Music size={size} className="text-pink-500" />;

  // Gaming
  if (
    lowerName.includes("game") ||
    lowerName.includes("playstation") ||
    lowerName.includes("xbox") ||
    lowerName.includes("nintendo") ||
    lowerName.includes("steam") ||
    lowerName.includes("twitch")
  )
    return <Gamepad2 size={size} className="text-indigo-500" />;

  // News / Reading
  if (
    lowerName.includes("news") ||
    lowerName.includes("giornale") ||
    lowerName.includes("repubblica") ||
    lowerName.includes("corriere") ||
    lowerName.includes("kindle") ||
    lowerName.includes("medium")
  )
    return <Newspaper size={size} className="text-amber-500" />;

  // Utilities / Bills
  if (
    lowerName.includes("luce") ||
    lowerName.includes("gas") ||
    lowerName.includes("energia") ||
    lowerName.includes("enel") ||
    lowerName.includes("eni") ||
    lowerName.includes("a2a") ||
    lowerName.includes("edison")
  )
    return <Zap size={size} className="text-yellow-500" />;

  // Default: return null (will use first letter fallback)
  return null;
};

/**
 * Get brand icon with fallback to first letter
 */
export const getBrandIconWithFallback = (
  name: string,
  size: number = 16
): React.ReactNode => {
  const icon = getBrandIcon(name, size);
  if (icon) return icon;

  // Fallback: Globe icon
  return <Globe size={size} className="text-slate-400" />;
};
