import { RouteObject } from 'react-router-dom';
import DashboardPage from './presentation/pages/DashboardPage';

export const dashboardRoutes: RouteObject[] = [
    {
        index: true, // Default route for /app
        element: <DashboardPage />
    }
];
