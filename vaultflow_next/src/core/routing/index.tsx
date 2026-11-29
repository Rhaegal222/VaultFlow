"use client";

/**
 * Routing compatibility layer (react-router-dom -> Next.js App Router).
 *
 * The original SPA used react-router-dom with a HashRouter. In the Next.js
 * port the URL structure is owned by the App Router (`src/app/**`), while the
 * feature modules keep using the same small API surface they used before
 * (`Link`, `NavLink`, `useNavigate`, `useLocation`, `useParams`, `Navigate`).
 * This module implements that surface on top of `next/link` and
 * `next/navigation`, so the domain/presentation code stays almost unchanged.
 *
 * `Outlet` has no equivalent: layouts receive `children` instead.
 */

import NextLink from "next/link";
import {
  useParams as useNextParams,
  usePathname,
  useRouter,
} from "next/navigation";
import React, { useCallback, useEffect, useMemo } from "react";

/** Route manifest entry kept by each feature's routes.tsx (protocol V7). */
export interface RouteObject {
  path?: string;
  index?: boolean;
  element?: React.ReactNode;
  children?: RouteObject[];
}

export interface NavigateOptions {
  replace?: boolean;
  /** Accepted for API compatibility; Next.js has no history state. */
  state?: unknown;
}

export type NavigateFunction = {
  (to: string, options?: NavigateOptions): void;
  (delta: number): void;
};

export function useNavigate(): NavigateFunction {
  const router = useRouter();
  return useCallback(
    (to: string | number, options?: NavigateOptions) => {
      if (typeof to === "number") {
        if (to < 0) router.back();
        else router.forward();
        return;
      }
      if (options?.replace) router.replace(to);
      else router.push(to);
    },
    [router]
  ) as NavigateFunction;
}

export interface Location {
  pathname: string;
  search: string;
  hash: string;
  state: unknown;
  key: string;
}

export function useLocation(): Location {
  const pathname = usePathname() ?? "/";
  return useMemo(
    () => ({ pathname, search: "", hash: "", state: null, key: pathname }),
    [pathname]
  );
}

export function useParams<
  T extends Record<string, string | undefined> = Record<string, string | undefined>,
>(): Partial<T> {
  const params = useNextParams() ?? {};
  const out: Record<string, string | undefined> = {};
  for (const [k, v] of Object.entries(params)) {
    out[k] = Array.isArray(v) ? v.join("/") : v;
  }
  return out as Partial<T>;
}

type AnchorProps = Omit<
  React.AnchorHTMLAttributes<HTMLAnchorElement>,
  "href" | "className" | "children"
>;

export interface LinkProps extends AnchorProps {
  to: string;
  replace?: boolean;
  state?: unknown;
  className?: string;
  children?: React.ReactNode;
}

export const Link = React.forwardRef<HTMLAnchorElement, LinkProps>(
  function Link({ to, replace, state: _state, children, ...rest }, ref) {
    void _state;
    return (
      <NextLink ref={ref} href={to} replace={replace} {...rest}>
        {children}
      </NextLink>
    );
  }
);

export interface NavLinkRenderProps {
  isActive: boolean;
  isPending: boolean;
}

export interface NavLinkProps extends AnchorProps {
  to: string;
  end?: boolean;
  replace?: boolean;
  className?: string | ((props: NavLinkRenderProps) => string | undefined);
  children?: React.ReactNode | ((props: NavLinkRenderProps) => React.ReactNode);
}

/** Same matching rule as react-router's NavLink (prefix match unless `end`). */
export function isPathActive(pathname: string, to: string, end = false): boolean {
  const target = to.length > 1 && to.endsWith("/") ? to.slice(0, -1) : to;
  if (pathname === target) return true;
  if (end) return false;
  const slashPos = target === "/" ? 1 : target.length;
  return pathname.startsWith(target) && pathname.charAt(slashPos) === "/";
}

export const NavLink = React.forwardRef<HTMLAnchorElement, NavLinkProps>(
  function NavLink({ to, end, className, children, replace, ...rest }, ref) {
    const pathname = usePathname() ?? "/";
    const isActive = isPathActive(pathname, to, end);
    const renderProps: NavLinkRenderProps = { isActive, isPending: false };
    const cls =
      typeof className === "function" ? className(renderProps) : className;
    return (
      <NextLink
        ref={ref}
        href={to}
        replace={replace}
        className={cls}
        aria-current={isActive ? "page" : undefined}
        {...rest}
      >
        {typeof children === "function" ? children(renderProps) : children}
      </NextLink>
    );
  }
);

/** Declarative redirect, executed on the client after mount. */
export function Navigate({ to, replace = false }: { to: string; replace?: boolean }) {
  const router = useRouter();
  useEffect(() => {
    if (replace) router.replace(to);
    else router.push(to);
  }, [router, to, replace]);
  return null;
}
