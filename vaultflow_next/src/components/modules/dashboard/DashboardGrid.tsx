"use client";

import React, { useState, useEffect, useCallback, useRef } from "react";
import { Responsive } from "react-grid-layout";
import "react-grid-layout/css/styles.css";
import "react-resizable/css/styles.css";
import { useTranslation } from "react-i18next";
import { RotateCcw } from "lucide-react";
import { useFinance } from "@context/FinanceContext";

// Custom WidthProvider implementation since it's missing from RGL v2 ESM exports
const WidthProvider = (ComposedComponent: any) => {
  return function WithMeasuredWidth(props: any) {
    const [width, setWidth] = useState(1200);
    const elementRef = useRef<HTMLDivElement>(null);
    const mountedRef = useRef(false);

    useEffect(() => {
      mountedRef.current = true;
      const element = elementRef.current;

      if (!element) return;

      const resizeObserver = new ResizeObserver((entries) => {
        if (!mountedRef.current) return;
        for (const entry of entries) {
          setWidth(entry.contentRect.width);
        }
      });

      resizeObserver.observe(element);

      // Initial measurement
      setWidth(element.offsetWidth);

      return () => {
        mountedRef.current = false;
        resizeObserver.disconnect();
      };
    }, []);

    return (
      <div ref={elementRef} className={props.className} style={props.style}>
        <ComposedComponent
          {...props}
          width={width}
          onWidthChange={props.onWidthChange}
        />
      </div>
    );
  };
};

// Wrap ResponsiveGridLayout with our custom WidthProvider
const ResponsiveGridLayout = WidthProvider(Responsive);

// Default layout configuration
const defaultLayouts = {
  // sm (Phone) - single column
  sm: [
    { i: "assets", x: 0, y: 0, w: 1, h: 2, minW: 1, minH: 2, maxH: 2 },
    { i: "strategy", x: 0, y: 2, w: 1, h: 4, minW: 1, minH: 2 },
    { i: "funds", x: 0, y: 6, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "budget", x: 0, y: 8, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "garage", x: 0, y: 10, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "debt", x: 0, y: 12, w: 1, h: 2, minW: 1, minH: 2 },
  ],
  // md (Tablet) - 2 columns
  md: [
    { i: "assets", x: 0, y: 0, w: 2, h: 2, minW: 2, minH: 2, maxH: 2 },
    { i: "strategy", x: 0, y: 2, w: 1, h: 4, minW: 1, minH: 2 },
    { i: "funds", x: 1, y: 2, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "budget", x: 1, y: 4, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "garage", x: 0, y: 6, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "debt", x: 1, y: 6, w: 1, h: 2, minW: 1, minH: 2 },
  ],
  // lg (Desktop) - 3 columns
  lg: [
    { i: "assets", x: 0, y: 0, w: 3, h: 2, minW: 2, minH: 2, maxH: 2 },
    { i: "strategy", x: 0, y: 2, w: 1, h: 4, minW: 1, minH: 2 },
    { i: "funds", x: 1, y: 2, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "budget", x: 2, y: 2, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "garage", x: 1, y: 4, w: 1, h: 2, minW: 1, minH: 2 },
    { i: "debt", x: 2, y: 4, w: 1, h: 2, minW: 1, minH: 2 },
  ],
};

interface DashboardGridProps {
  children: React.ReactNode[];
}

const DashboardGrid: React.FC<DashboardGridProps> = ({ children }) => {
  const { t } = useTranslation();
  const { setDirty } = useFinance();
  const [layouts, setLayouts] = useState(defaultLayouts);
  const [isDraggable, setIsDraggable] = useState(true);

  // Load saved layout on mount
  useEffect(() => {
    const savedLayout = localStorage.getItem("dashboard_layout");
    if (savedLayout) {
      try {
        const parsed = JSON.parse(savedLayout);
        if (parsed) setLayouts(parsed);
      } catch (e) {
        console.error("Failed to parse saved layout", e);
      }
    }
  }, []);

  // Save layout on change
  const onLayoutChange = useCallback(
    (currentLayout: any, allLayouts: any) => {
      setLayouts(allLayouts);
      localStorage.setItem("dashboard_layout", JSON.stringify(allLayouts));
      setDirty(true); // Mark session as dirty to trigger save
    },
    [setDirty]
  );

  const handleResetLayout = () => {
    setLayouts(defaultLayouts);
    localStorage.removeItem("dashboard_layout");
    // No reload to avoid session loss in memory-only mode
  };

  // Create a map of children by key for easy access
  const childrenMap = React.useMemo(() => {
    const map: Record<string, React.ReactNode> = {};
    React.Children.forEach(children, (child) => {
      if (React.isValidElement(child) && child.key) {
        map[child.key as string] = child;
      }
    });
    return map;
  }, [children]);

  return (
    <div className="relative mb-12">
      <div className="flex justify-end mb-2">
        <button
          onClick={handleResetLayout}
          className="text-xs flex items-center gap-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors"
          title={t("dashboard.reset_layout", "Ripristina Layout")}
        >
          <RotateCcw size={12} /> {t("dashboard.reset", "Reset")}
        </button>
      </div>

      <ResponsiveGridLayout
        className="layout"
        layouts={layouts}
        breakpoints={{ lg: 1200, md: 996, sm: 768, xs: 480, xxs: 0 }}
        cols={{ lg: 3, md: 2, sm: 1, xs: 1, xxs: 1 }}
        rowHeight={50}
        onLayoutChange={onLayoutChange}
        isDraggable={isDraggable}
        isResizable={true}
        draggableHandle=".grid-drag-handle"
        margin={[16, 16]}
        containerPadding={[0, 0]}
      >
        {/* 
            We map over the keys of our DEFAULT layout (lg) to ensure we render all expected items.
            The Grid expects children to have a matching 'key' prop to the layout 'i'.
         */}
        {defaultLayouts.lg.map((item) => (
          <div key={item.i} className="relative group">
            {/* Drag Handle */}
            <div className="grid-drag-handle absolute top-2 right-2 z-20 p-2 cursor-grab active:cursor-grabbing text-slate-300 hover:text-slate-500 dark:text-slate-600 dark:hover:text-slate-400 opacity-0 group-hover:opacity-100 transition-opacity">
              <svg
                width="10"
                height="10"
                viewBox="0 0 20 20"
                fill="currentColor"
              >
                <circle cx="5" cy="5" r="2" />
                <circle cx="15" cy="5" r="2" />
                <circle cx="5" cy="15" r="2" />
                <circle cx="15" cy="15" r="2" />
              </svg>
            </div>
            {/* Content */}
            <div className="h-full w-full">
              {childrenMap[item.i] || (
                <div className="p-4 text-red-500">Missing Widget: {item.i}</div>
              )}
            </div>
          </div>
        ))}
      </ResponsiveGridLayout>
    </div>
  );
};

export default DashboardGrid;
