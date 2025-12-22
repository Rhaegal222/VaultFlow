import React from "react";
import { ChevronRight, Home } from "lucide-react";

interface BreadcrumbItem {
  label: string;
  href?: string;
  onClick?: () => void;
}

interface BreadcrumbProps {
  items: BreadcrumbItem[];
  showHomeIcon?: boolean;
}

const Breadcrumb: React.FC<BreadcrumbProps> = ({
  items,
  showHomeIcon = false,
}) => {
  return (
    <nav className="flex items-center gap-1 text-sm">
      {items.map((item, index) => {
        const isLast = index === items.length - 1;
        const isClickable = item.href || item.onClick;

        return (
          <React.Fragment key={index}>
            {index === 0 && showHomeIcon && (
              <Home
                size={14}
                className="text-slate-400 dark:text-slate-500 mr-1"
              />
            )}
            {isClickable ? (
              <button
                onClick={item.onClick}
                className="text-slate-500 dark:text-slate-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors font-medium"
              >
                {item.label}
              </button>
            ) : (
              <span
                className={
                  isLast
                    ? "text-slate-900 dark:text-white font-semibold"
                    : "text-slate-500 dark:text-slate-400"
                }
              >
                {item.label}
              </span>
            )}
            {!isLast && (
              <ChevronRight
                size={14}
                className="text-slate-300 dark:text-slate-600 mx-1"
              />
            )}
          </React.Fragment>
        );
      })}
    </nav>
  );
};

export default Breadcrumb;
