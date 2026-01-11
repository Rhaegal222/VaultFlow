import { RouteObject } from 'react-router-dom';
import AnalyticsPage from './presentation/pages/AnalyticsPage';

export const analyticsRoutes: RouteObject[] = [
    {
        path: 'analytics',
        element: <AnalyticsPage />
    }
];
