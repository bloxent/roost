/** "@pterodactyl/sdk/theme" for the shop. */
import { createElement, lazy, type ReactNode } from 'react';
import { given } from './panel';

export const useThemeSettings = <T>(): T => given().settings as T;
export const defineTheme = <T>(theme: T): T => theme;
export const lazyView = lazy;
export const Main = ({ children, ...more }: { children?: ReactNode }) => createElement('main', more, children);
export const getThemeIcon = () => undefined;
